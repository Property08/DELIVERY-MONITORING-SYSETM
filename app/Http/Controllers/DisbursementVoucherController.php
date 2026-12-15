<?php
namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\DisbursementVoucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DisbursementVoucherController extends Controller
{
    private const PENALTY_RATE = 0.001;

    /**
     * true  = bilang ng late days ay kasama ang mismong deadline day (deadline -> actual + 1)
     * false = bilang ay actual - deadline (ito ang ginagamit ng reference formula: days = actual - due)
     * Naka-false ngayon para 8 araw ang May 28 hanggang Jun 05.
     * I-confirm sa office kung alin ang tama bago i-final.
     */
    private const COUNT_DEADLINE_DAY = false;

    public function create(Delivery $delivery)
    {
        $delivery->load('supplier');

        $supplier = $delivery->supplier;
        $dv = new DisbursementVoucher();

        $formData = [
            'entity_name' => 'PHILIPPINE ATMOSPHERIC, GEOPHYSICAL AND ASTRONOMICAL SERVICES ADMINISTRATION',
            'fund_cluster' => '',
            'form_reference' => '',
            'dv_no' => $delivery->dv_no ?: $this->suggestNextDvNumber(),
            'dv_date' => now()->format('Y-m-d'),

            'mode' => '',
            'mode_others' => '',

            'payee' => $delivery->supplier_name ?: ($supplier?->supplier_name ?? ''),
            'tin_employee_no' => $delivery->supplier_tin ?: ($supplier?->tin ?? ''),
            'address' => $delivery->supplier_address ?: ($supplier?->address ?? ''),
            'ors_burs_no' => $delivery->ors_burs_no ?? '',

            'box_a_printed_name' => '',
            'box_a_position' => '',
            'box_a_date' => '',

            'box_c_cash_available' => false,
            'box_c_authority_to_debit' => false,
            'box_c_supporting_complete' => false,
            'box_c_supporting_proper' => false,
            'box_c_printed_name' => '',
            'box_c_position' => '',
            'box_c_date' => '',

            'box_d_printed_name' => '',
            'box_d_position' => '',
            'box_d_date' => '',
            'box_d_second_printed_name' => '',

            'box_e_check_ada_no' => '',
            'box_e_date' => '',
            'box_e_bank_account' => '',
            'box_e_payee_printed_name' => '',
            'box_e_date_received' => '',
            'box_e_receipt_details' => '',

            'jev_no' => '',
            'jev_date' => '',

            'particulars' => [
                [
                    'particulars' => '',
                    'responsibility_center' => '',
                    'mfo_pap' => '',
                    'amount' => '',
                ],
            ],

            'accounting_entries' => [
                [
                    'account_title' => '',
                    'uacs_code' => '',
                    'debit' => '',
                    'credit' => '',
                ],
            ],
        ];

        // Initialize the DV snapshot from the Delivery Record.
        $formData = $this->applyDeliveryAndPenaltyData(
            $delivery,
            $formData,
            true
        );

        return view('deliveries.dvs.form', compact(
            'delivery',
            'dv',
            'formData'
        ));
    }

    public function store(Request $request, Delivery $delivery)
    {
        $validated = $this->validateDv($request);

        return DB::transaction(function () use ($validated, $delivery) {
            $formData = $this->applyDeliveryAndPenaltyData(
                $delivery,
                $validated['form_data'],
                true
            );

            $dv = $delivery->dvs()->create([
                'document_number' => $formData['dv_no'] ?? null,
                'document_date' => $formData['dv_date'] ?? null,
                'shared_data' => [],
                'form_data' => $formData,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            if (!empty($formData['dv_no'])) {
                $delivery->update([
                    'dv_no' => $formData['dv_no'],
                ]);
            }

            return redirect()
                ->route('deliveries.show', $delivery)
                ->with('success', 'Disbursement Voucher saved successfully.');
        });
    }

    public function edit(Delivery $delivery, DisbursementVoucher $dv)
    {
        $this->checkOwnership($delivery, $dv);

        $formData = is_array($dv->form_data)
            ? $dv->form_data
            : [];

        // Do not refresh historical DV snapshot values from live records.
        $formData = $this->ensureExistingSnapshot($delivery, $formData);

        return view('deliveries.dvs.form', compact(
            'delivery',
            'dv',
            'formData'
        ));
    }

    public function update(
        Request $request,
        Delivery $delivery,
        DisbursementVoucher $dv
    ) {
        $this->checkOwnership($delivery, $dv);

        $validated = $this->validateDv($request);

        return DB::transaction(function () use ($request, $validated, $delivery, $dv) {
            $submitted = $validated['form_data'];

            $existing = is_array($dv->form_data)
                ? $dv->form_data
                : [];

            /*
             * Keep original DV snapshot values when the form does not
             * submit them. Editable form fields still use submitted values.
             */
            foreach ([
                'gross_amount',
                'penalty_rate',
                'penalty_days',
                'penalty_amount',
                'amount_due',
                'delivery_deadline',
                'actual_delivery_date',
                'penalty_start_date',
                'penalty_end_date',
                'invoice_no',
                'invoice_date',
                'po_number',
                'po_date',
                'dv_auto_particulars',
                'payee',
                'tin_employee_no',
                'address',
                'ors_burs_no',
            ] as $key) {
                if (!array_key_exists($key, $submitted)
                    && array_key_exists($key, $existing)
                ) {
                    $submitted[$key] = $existing[$key];
                }
            }

            $formData = $this->ensureExistingSnapshot(
                $delivery,
                $submitted
            );

            /*
             * Optional: i-recompute ang penalty galing sa kasalukuyang Delivery Record.
             * Gamitin kapag na-create ang DV bago pa na-fill ang "Date Delivered"
             * (kaya 0 ang penalty sa snapshot). Para gumana, lagyan ng checkbox
             * name="refresh_penalty" value="1" ang DV form.
             */
            if ($request->boolean('refresh_penalty')) {
                $formData = $this->applyDeliveryAndPenaltyData(
                    $delivery,
                    $formData,
                    true
                );
            }

            $dv->update([
                'document_number' => $formData['dv_no'] ?? null,
                'document_date' => $formData['dv_date'] ?? null,
                'form_data' => $formData,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            if (!empty($formData['dv_no'])) {
                $delivery->update([
                    'dv_no' => $formData['dv_no'],
                ]);
            }

            return redirect()
                ->route('deliveries.show', $delivery)
                ->with('success', 'Disbursement Voucher updated successfully.');
        });
    }

    public function view(Delivery $delivery, DisbursementVoucher $dv)
    {
        $this->checkOwnership($delivery, $dv);

        return view('deliveries.dvs.print', compact('delivery', 'dv'));
    }

    public function print(Delivery $delivery, DisbursementVoucher $dv)
    {
        $this->checkOwnership($delivery, $dv);

        return view('deliveries.dvs.print', compact('delivery', 'dv'));
    }

    public function destroy(Delivery $delivery, DisbursementVoucher $dv)
    {
        $this->checkOwnership($delivery, $dv);

        $dv->delete();

        return redirect()
            ->route('deliveries.show', $delivery)
            ->with('success', 'Disbursement Voucher deleted successfully.');
    }

    /**
     * Create the original snapshot for a new DV.
     *
     * Gross Amount x 0.001 x late days.
     * Naka-save sa snapshot (penalty_days, penalty_amount, amount_due).
     * Ang DV blade ang nagpapakita ng Gross / Less Penalty / Amount Due.
     */
    private function applyDeliveryAndPenaltyData(
        Delivery $delivery,
        array $formData,
        bool $setParticulars
    ): array {
        $delivery->loadMissing('supplier');

        $supplier = $delivery->supplier;

        $grossAmount = is_numeric($delivery->contract_amount)
            ? (float) $delivery->contract_amount
            : 0;

        $invoiceNo = $delivery->invoice_no ?? '';
        $invoiceDate = $this->formatLongDate($delivery->invoice_date);
        $poNumber = $delivery->po_number ?? '';
        $poDate = $this->formatLongDate($delivery->po_date);

        $itemDescription = trim((string) ($delivery->item_description ?? ''));

        if ($itemDescription === '') {
            $itemDescription = 'goods';
        }

        // Supplier snapshot: Delivery first, Supplier master as fallback.
        if (blank($formData['payee'] ?? null)) {
            $formData['payee'] = $delivery->supplier_name
                ?: ($supplier?->supplier_name ?? '');
        }

        if (blank($formData['tin_employee_no'] ?? null)) {
            $formData['tin_employee_no'] = $delivery->supplier_tin
                ?: ($supplier?->tin ?? '');
        }

        if (blank($formData['address'] ?? null)) {
            $formData['address'] = $delivery->supplier_address
                ?: ($supplier?->address ?? '');
        }

        if (blank($formData['ors_burs_no'] ?? null)) {
            $formData['ors_burs_no'] = $delivery->ors_burs_no ?? '';
        }

        $deadlineValue = $delivery->delivery_date;
        $actualValue = $delivery->date_delivered;

        $penaltyDays = 0;
        $penaltyAmount = 0.0;

        if ($deadlineValue && $actualValue) {
            $deadline = Carbon::parse($deadlineValue)->startOfDay();
            $actual = Carbon::parse($actualValue)->startOfDay();

            if ($actual->greaterThan($deadline)) {
                $penaltyDays = (int) $deadline->diffInDays($actual)
                    + (self::COUNT_DEADLINE_DAY ? 1 : 0);

                $penaltyAmount = round(
                    $grossAmount * self::PENALTY_RATE * $penaltyDays,
                    2
                );
            }
        }

        $formData['gross_amount'] = round($grossAmount, 2);
        $formData['invoice_no'] = $invoiceNo;
        $formData['invoice_date'] = $delivery->invoice_date
            ? Carbon::parse($delivery->invoice_date)->format('Y-m-d')
            : '';
        $formData['po_number'] = $poNumber;
        $formData['po_date'] = $delivery->po_date
            ? Carbon::parse($delivery->po_date)->format('Y-m-d')
            : '';
        $formData['delivery_deadline'] = $deadlineValue
            ? Carbon::parse($deadlineValue)->format('Y-m-d')
            : '';
        $formData['actual_delivery_date'] = $actualValue
            ? Carbon::parse($actualValue)->format('Y-m-d')
            : '';

        $formData['penalty_rate'] = self::PENALTY_RATE;
        $formData['penalty_days'] = $penaltyDays;
        $formData['penalty_amount'] = $penaltyAmount;
        $formData['amount_due'] = round(
            max(0, $grossAmount - $penaltyAmount),
            2
        );

        $formData['penalty_start_date'] = $deadlineValue
            ? Carbon::parse($deadlineValue)->format('m-d-y')
            : '';
        $formData['penalty_end_date'] = $actualValue
            ? Carbon::parse($actualValue)->format('m-d-y')
            : '';

        $autoParticulars =
            'To payment of expenses for the purchase of ' . $itemDescription .
            ' under Sales Invoice No. ' . ($invoiceNo ?: 'N/A') .
            ' dated ' . ($invoiceDate ?: 'N/A') .
            ' with approved P.O. No. ' . ($poNumber ?: 'N/A') .
            ' dated ' . ($poDate ?: 'N/A') .
            ' & other supporting documents in the total amount of ' .
            'PHP ' . number_format($grossAmount, 2) . '.';

        $formData['dv_auto_particulars'] = $autoParticulars;

        if ($setParticulars) {
            $rows = is_array($formData['particulars'] ?? null)
                ? $formData['particulars']
                : [];

            $hasDescription = false;

            foreach ($rows as $row) {
                if (is_array($row)
                    && trim((string) ($row['particulars'] ?? '')) !== ''
                ) {
                    $hasDescription = true;
                    break;
                }
            }

            if (!$hasDescription) {
                $formData['particulars'] = [[
                    'particulars' => $autoParticulars,
                    'responsibility_center' => '',
                    'mfo_pap' => '',
                    'amount' => number_format($grossAmount, 2, '.', ''),
                ]];
            }
        }

        return $formData;
    }

    /**
     * For an existing DV, preserve all saved snapshot values.
     * Only fill missing legacy values from the Delivery Record.
     */
    private function ensureExistingSnapshot(
        Delivery $delivery,
        array $formData
    ): array {
        $delivery->loadMissing('supplier');
        $supplier = $delivery->supplier;

        if (!array_key_exists('gross_amount', $formData)
            || $formData['gross_amount'] === null
            || $formData['gross_amount'] === ''
        ) {
            $formData['gross_amount'] = is_numeric($delivery->contract_amount)
                ? round((float) $delivery->contract_amount, 2)
                : 0;
        }

        if (!array_key_exists('penalty_rate', $formData)) {
            $formData['penalty_rate'] = self::PENALTY_RATE;
        }

        if (!array_key_exists('penalty_days', $formData)) {
            $formData['penalty_days'] = 0;
        }

        if (!array_key_exists('penalty_amount', $formData)) {
            $formData['penalty_amount'] = round(
                (float) $formData['gross_amount']
                * (float) $formData['penalty_rate']
                * (int) $formData['penalty_days'],
                2
            );
        }

        if (!array_key_exists('amount_due', $formData)) {
            $formData['amount_due'] = max(
                0,
                (float) $formData['gross_amount']
                - (float) $formData['penalty_amount']
            );
        }

        if (blank($formData['payee'] ?? null)) {
            $formData['payee'] = $delivery->supplier_name
                ?: ($supplier?->supplier_name ?? '');
        }

        if (blank($formData['tin_employee_no'] ?? null)) {
            $formData['tin_employee_no'] = $delivery->supplier_tin
                ?: ($supplier?->tin ?? '');
        }

        if (blank($formData['address'] ?? null)) {
            $formData['address'] = $delivery->supplier_address
                ?: ($supplier?->address ?? '');
        }

        if (blank($formData['ors_burs_no'] ?? null)) {
            $formData['ors_burs_no'] = $delivery->ors_burs_no ?? '';
        }

        return $formData;
    }

    private function formatLongDate($date): string
    {
        if (empty($date)) {
            return '';
        }

        try {
            return Carbon::parse($date)->format('j F Y');
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function validateDv(Request $request): array
    {
        return $request->validate([
            'form_data' => ['required', 'array'],

            'form_data.dv_no' => ['nullable', 'string', 'max:100'],
            'form_data.dv_date' => ['nullable', 'date'],

            'form_data.particulars' => ['nullable', 'array'],
            'form_data.particulars.*.particulars' => ['nullable', 'string'],
            'form_data.particulars.*.responsibility_center' => ['nullable', 'string'],
            'form_data.particulars.*.mfo_pap' => ['nullable', 'string'],
            'form_data.particulars.*.amount' => ['nullable'],

            'form_data.accounting_entries' => ['nullable', 'array'],
            'form_data.accounting_entries.*.account_title' => ['nullable', 'string'],
            'form_data.accounting_entries.*.uacs_code' => ['nullable', 'string'],
            'form_data.accounting_entries.*.debit' => ['nullable'],
            'form_data.accounting_entries.*.credit' => ['nullable'],

            'remarks' => ['nullable', 'string'],
        ]);
    }

    private function checkOwnership(
        Delivery $delivery,
        DisbursementVoucher $dv
    ): void {
        abort_unless(
            (int) $dv->delivery_id === (int) $delivery->id,
            404
        );
    }

    private function suggestNextDvNumber(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');

        $lastNumber = DisbursementVoucher::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->pluck('document_number')
            ->map(function ($number) {
                if (preg_match(
                    '/^(\d{4})-\d{2}-\d{4}$/',
                    (string) $number,
                    $matches
                )) {
                    return (int) $matches[1];
                }

                return 0;
            })
            ->max();

        return str_pad(
            (string) ($lastNumber + 1),
            4,
            '0',
            STR_PAD_LEFT
        ) . '-' . $month . '-' . $year;
    }
}