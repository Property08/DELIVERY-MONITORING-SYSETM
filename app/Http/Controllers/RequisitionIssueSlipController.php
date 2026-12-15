<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\RequisitionIssueSlip;
use Illuminate\Http\Request;

class RequisitionIssueSlipController extends Controller
{
    /**
     * CREATE RIS
     */
    public function create(Delivery $delivery)
    {
        // Get the latest saved IAR for this Delivery Record.
        $latestIar = $delivery->iars()
            ->latest('id')
            ->first();

        $iarItems = data_get($latestIar, 'form_data.items', []);

        $risItems = [];

        // Copy selected fields from the IAR.
        if (is_array($iarItems)) {
            foreach ($iarItems as $iarItem) {
                if (!is_array($iarItem)) {
                    continue;
                }

                $stockNo = trim((string) ($iarItem['stock_property_no'] ?? ''));
                $description = trim((string) ($iarItem['description'] ?? ''));

                // Remove unnecessary decimal zeros from IAR quantity.
                $quantity = $this->formatQuantity($iarItem['quantity'] ?? '');

                // Skip completely empty IAR rows.
                if ($stockNo === '' && $description === '' && $quantity === '') {
                    continue;
                }

                $risItems[] = [
                    'stock_no' => $stockNo,
                    'unit' => $delivery->unit ?? '',
                    'description' => $description,
                    'quantity_stock' => $this->formatQuantity($delivery->quantity ?? ''),
                    'stock_available' => 'yes',
                    'issued_quantity' => $quantity,
                    'remarks' => '',
                ];
            }
        }

        // If no usable IAR items exist, retain the previous default row.
        if (count($risItems) === 0) {
            $risItems = [
                [
                    'stock_no' => '',
                    'unit' => $delivery->unit ?? '',
                    'description' => $delivery->item_description ?? '',
                    'quantity_stock' => '',
                    'stock_available' => 'yes',
                    'issued_quantity' => $this->formatQuantity($delivery->quantity ?? ''),
                    'remarks' => '',
                ],
            ];
        }

        $formData = [
            'entity_name' => 'Philippine Atmospheric, Geophysical and Astronomical Services Administration',
            'fund_cluster' => '',
            'form_reference' => '',
            'ris_no' => '',
            'division' => $delivery->office_division ?? '',
            'office' => '',
            'responsibility_center_code' => '',
            'purpose' => '',
            'requested_by_name' => '',
            'requested_by_designation' => '',
            'requested_by_date' => '',
            'approved_by_name' => '',
            'approved_by_designation' => '',
            'approved_by_date' => '',
            'issued_by_name' => '',
            'issued_by_designation' => '',
            'issued_by_date' => '',
            'received_by_name' => '',
            'received_by_designation' => '',
            'received_by_date' => '',
            'items' => $risItems,
        ];

        return view('deliveries.riss.form', compact('delivery', 'formData'));
    }

    /**
     * STORE RIS
     */
    public function store(Request $request, Delivery $delivery)
    {
        $validated = $this->validateRis($request);

        $formData = $validated['form_data'];

        $ris = $delivery->riss()->create([
            'document_number' => $formData['ris_no'] ?? null,
            'document_date' => !empty($formData['requested_by_date'])
                ? $formData['requested_by_date']
                : now()->toDateString(),
            'shared_data' => [],
            'form_data' => $formData,
        ]);

        // Awtomatikong ilagay ang RIS No. sa Delivery Record
        $delivery->syncDocumentNumbers();

        if ($request->input('action') === 'save_and_print') {
            return redirect()->route('deliveries.riss.print', [
                $delivery->id,
                $ris->id,
            ]);
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Requisition and Issue Slip successfully saved.');
    }

    /**
     * EDIT RIS
     */
    public function edit(Delivery $delivery, RequisitionIssueSlip $ris)
    {
        $this->checkOwnership($delivery, $ris);

        $formData = $ris->form_data ?? [];

        return view('deliveries.riss.form', compact(
            'delivery',
            'ris',
            'formData'
        ));
    }

    /**
     * UPDATE RIS
     */
    public function update(Request $request, Delivery $delivery, RequisitionIssueSlip $ris)
    {
        $this->checkOwnership($delivery, $ris);

        $validated = $this->validateRis($request);

        $formData = $validated['form_data'];

        $ris->update([
            'document_number' => $formData['ris_no'] ?? null,
            'document_date' => !empty($formData['requested_by_date'])
                ? $formData['requested_by_date']
                : now()->toDateString(),
            'form_data' => $formData,
        ]);

        // Sundan ng Delivery Record kung binago ang RIS No.
        $delivery->syncDocumentNumbers();

        if ($request->input('action') === 'save_and_print') {
            return redirect()->route('deliveries.riss.print', [
                $delivery->id,
                $ris->id,
            ]);
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Requisition and Issue Slip successfully updated.');
    }

    /**
     * VIEW RIS
     */
    public function view(Delivery $delivery, RequisitionIssueSlip $ris)
    {
        $this->checkOwnership($delivery, $ris);

        return view('deliveries.riss.print', compact('delivery', 'ris'));
    }

    /**
     * PRINT RIS
     */
    public function print(Delivery $delivery, RequisitionIssueSlip $ris)
    {
        $this->checkOwnership($delivery, $ris);

        return view('deliveries.riss.print', compact('delivery', 'ris'));
    }

    /**
     * DELETE RIS
     */
    public function destroy(Delivery $delivery, RequisitionIssueSlip $ris)
    {
        $this->checkOwnership($delivery, $ris);

        $ris->delete();

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Requisition and Issue Slip successfully deleted.');
    }

    /**
     * FORMAT QUANTITY
     * Remove unnecessary trailing zeros without removing real decimal values.
     */
    private function formatQuantity($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $value = trim(str_replace(',', '', (string) $value));

        if ($value === '' || !is_numeric($value)) {
            return $value;
        }

        // Handle normal decimal values as strings.
        if (stripos($value, 'e') === false && strpos($value, '.') !== false) {
            $value = rtrim($value, '0');
            $value = rtrim($value, '.');

            return $value === '' || $value === '-0' ? '0' : $value;
        }

        // Handle integer and scientific notation values.
        return (string) (float) $value === '-0' ? '0' : (string) (float) $value;
    }

    /**
     * VALIDATE RIS FORM
     */
    private function validateRis(Request $request): array
    {
        return $request->validate([
            'form_data' => ['required', 'array'],

            'form_data.entity_name' => ['nullable', 'string', 'max:255'],
            'form_data.fund_cluster' => ['nullable', 'string', 'max:255'],
            'form_data.form_reference' => ['nullable', 'string', 'max:255'],
            'form_data.ris_no' => ['nullable', 'string', 'max:255'],
            'form_data.division' => ['nullable', 'string', 'max:255'],
            'form_data.office' => ['nullable', 'string', 'max:255'],
            'form_data.responsibility_center_code' => ['nullable', 'string', 'max:255'],
            'form_data.purpose' => ['nullable', 'string'],

            'form_data.requested_by_name' => ['nullable', 'string', 'max:255'],
            'form_data.requested_by_designation' => ['nullable', 'string', 'max:255'],
            'form_data.requested_by_date' => ['nullable', 'date'],

            'form_data.approved_by_name' => ['nullable', 'string', 'max:255'],
            'form_data.approved_by_designation' => ['nullable', 'string', 'max:255'],
            'form_data.approved_by_date' => ['nullable', 'date'],

            'form_data.issued_by_name' => ['nullable', 'string', 'max:255'],
            'form_data.issued_by_designation' => ['nullable', 'string', 'max:255'],
            'form_data.issued_by_date' => ['nullable', 'date'],

            'form_data.received_by_name' => ['nullable', 'string', 'max:255'],
            'form_data.received_by_designation' => ['nullable', 'string', 'max:255'],
            'form_data.received_by_date' => ['nullable', 'date'],

            'form_data.items' => ['nullable', 'array'],
            'form_data.items.*.stock_no' => ['nullable', 'string', 'max:255'],
            'form_data.items.*.unit' => ['nullable', 'string', 'max:255'],
            'form_data.items.*.description' => ['nullable', 'string'],
            'form_data.items.*.quantity_stock' => ['nullable', 'numeric', 'min:0'],
            'form_data.items.*.issued_quantity' => ['nullable', 'numeric', 'min:0'],
            'form_data.items.*.remarks' => ['nullable', 'string'],
        ]);
    }

    /**
     * CHECK RIS OWNERSHIP
     */
    private function checkOwnership(
        Delivery $delivery,
        RequisitionIssueSlip $ris
    ): void {
        abort_unless(
            (int) $ris->delivery_id === (int) $delivery->id,
            404
        );
    }
}