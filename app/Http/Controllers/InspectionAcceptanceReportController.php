<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\InspectionAcceptanceReport;
use App\Support\IarNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InspectionAcceptanceReportController extends Controller
{
    /**
     * Display the IAR creation form.
     */
    public function create(Delivery $delivery)
    {
        $formData = $this->defaultFormData($delivery);

        $iar = null;

        return view('deliveries.iars.form', compact(
            'delivery',
            'formData',
            'iar'
        ));
    }

    /**
     * View-only na IAR kapag wala pang naka-save (blangko ang IAR No.).
     */
    public function preview(Delivery $delivery)
    {
        $formData = $this->defaultFormData($delivery);
        $iar = null;

        return view('deliveries.iars.print', compact(
            'delivery',
            'iar',
            'formData'
        ));
    }

    /**
     * Save a new IAR.
     */
    public function store(Request $request, Delivery $delivery)
    {
        $validated = $this->validateIar($request);

        $formData = $validated['form_data'];

        $suggested = $request->input('iar_no_suggested');

        $iar = DB::transaction(function () use ($delivery, $validated, $formData, $suggested) {
            // I-lock para hindi madoble ang IAR kapag sabay ang pag-save.
            $locked = Delivery::whereKey($delivery->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            IarNumber::lock();

            abort_unless($locked->hasControlNo(), 403, 'This delivery does not have a Control No.');
            abort_if($locked->iars()->exists(), 403, 'This delivery already has an IAR.');

            $number = IarNumber::resolve($formData['iar_no'], $suggested, $locked);
            $date = \Illuminate\Support\Carbon::parse($formData['iar_date']);

            $formData['iar_no'] = $number;
            $formData['iar_date'] = $date->format('Y-m-d');

            $iar = $locked->iars()->create([
                'document_number' => $number,
                'document_date' => $date->format('Y-m-d'),
                'shared_data' => $validated['shared_data'] ?? [],
                'form_data' => $formData,
            ]);

            // Automatically populate the IAR No., IAR Date, and other related details in the Delivery Record.
            $locked->syncDocumentNumbers();

            return $iar;
        });

        if ($request->input('action') === 'save_and_print') {
            return redirect()->route('deliveries.iars.print', [
                'delivery' => $delivery->id,
                'iar' => $iar->id,
            ])->with('success', 'IAR saved successfully.');
        }

        return redirect()
            ->route('deliveries.show', $delivery)
            ->with('success', 'Inspection and Acceptance Report saved successfully.');
    }

    /**
     * Display the IAR editing form.
     */
    public function edit(Delivery $delivery, InspectionAcceptanceReport $iar)
    {
        $this->checkDeliveryOwnership($delivery, $iar);

        $formData = $iar->form_data ?? [];
        $formData = is_array($formData) ? $formData : [];

        return view('deliveries.iars.form', compact(
            'delivery',
            'formData',
            'iar'
        ));
    }

    /**
     * Update an existing IAR.
     */
    public function update(
        Request $request,
        Delivery $delivery,
        InspectionAcceptanceReport $iar
    ) {
        $this->checkDeliveryOwnership($delivery, $iar);

        $validated = $this->validateIar($request);

        $formData = $validated['form_data'];

        abort_unless($delivery->hasControlNo(), 403, 'This delivery does not have a Control No.');

        $suggested = $request->input('iar_no_suggested');

        DB::transaction(function () use ($delivery, $iar, $validated, $formData, $suggested) {
            IarNumber::lock();

            $number = IarNumber::resolve($formData['iar_no'], $suggested, $delivery);
            $date = \Illuminate\Support\Carbon::parse($formData['iar_date']);

            $formData['iar_no'] = $number;
            $formData['iar_date'] = $date->format('Y-m-d');

            $iar->update([
                'document_number' => $number,
                'document_date' => $date->format('Y-m-d'),
                'shared_data' => $validated['shared_data'] ?? [],
                'form_data' => $formData,
            ]);

            // I-update ang Delivery Record
            $delivery->syncDocumentNumbers();
        });

        if ($request->input('action') === 'save_and_print') {
            return redirect()->route('deliveries.iars.print', [
                'delivery' => $delivery->id,
                'iar' => $iar->id,
            ])->with('success', 'IAR updated successfully.');
        }

        return redirect()
            ->route('deliveries.show', $delivery)
            ->with('success', 'Inspection and Acceptance Report updated successfully.');
    }

    /**
     * View a saved IAR.
     */
    public function view(Delivery $delivery, InspectionAcceptanceReport $iar)
    {
        $this->checkDeliveryOwnership($delivery, $iar);

        $formData = $iar->form_data ?? [];

        return view('deliveries.iars.print', compact(
            'delivery',
            'iar',
            'formData'
        ));
    }

    /**
     * Display the printable IAR.
     */
    public function print(Delivery $delivery, InspectionAcceptanceReport $iar)
    {
        $this->checkDeliveryOwnership($delivery, $iar);

        $formData = $iar->form_data ?? [];

        return view('deliveries.iars.print', compact(
            'delivery',
            'iar',
            'formData'
        ));
    }

    /**
     * Delete a saved IAR.
     */
    public function destroy(Delivery $delivery, InspectionAcceptanceReport $iar)
    {
        $this->checkDeliveryOwnership($delivery, $iar);

        $iar->delete();

        return redirect()
            ->route('deliveries.show', $delivery)
            ->with('success', 'Inspection and Acceptance Report deleted successfully.');
    }

    /**
     * Validate IAR form data.
     */
    private function validateIar(Request $request): array
    {
        return $request->validate([
            'shared_data' => ['nullable', 'array'],

            'form_data' => ['required', 'array'],

            'form_data.entity_name' => ['nullable', 'string', 'max:255'],
            'form_data.fund_cluster' => ['nullable', 'string', 'max:100'],
            'form_data.form_reference' => ['nullable', 'string', 'max:100'],
            'form_data.iar_no' => ['required', 'string', 'max:20'],
            'form_data.iar_date' => ['required', 'date'],

            'form_data.supplier' => ['nullable', 'string', 'max:255'],
            'form_data.po_no' => ['nullable', 'string', 'max:255'],
            'form_data.po_date' => ['nullable', 'date'],

            'form_data.requisitioning_office' => ['nullable', 'string', 'max:255'],
            'form_data.responsibility_center_code' => ['nullable', 'string', 'max:100'],

            'form_data.invoice_no' => ['nullable', 'string', 'max:255'],
            'form_data.invoice_date' => ['nullable', 'date'],

            'form_data.items' => ['nullable', 'array'],
            'form_data.items.*.stock_property_no' => ['nullable', 'string', 'max:255'],
            'form_data.items.*.description' => ['nullable', 'string'],
            'form_data.items.*.unit' => ['nullable', 'string', 'max:100'],
            'form_data.items.*.quantity' => ['nullable', 'numeric', 'min:0'],

            'form_data.date_inspected' => ['nullable', 'date'],
            'form_data.inspection_result' => ['nullable'],
            'form_data.inspection_officers' => ['nullable', 'array'],
            'form_data.inspection_officers.*' => ['nullable', 'string', 'max:255'],

            'form_data.date_received' => ['nullable', 'date'],
            'form_data.delivery_status' => ['nullable', 'in:Complete,Partial'],
            'form_data.quantity_received' => ['nullable', 'numeric', 'min:0'],

            'form_data.supply_property_custodian' => ['nullable', 'string', 'max:255'],
            'form_data.custodian_title' => ['nullable', 'string', 'max:255'],
            'form_data.inspection_title' => ['nullable', 'string', 'max:255'],
            'form_data.letterhead' => ['nullable', 'string'],
            'form_data.appendix_label' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /**
     * Make sure the IAR belongs to the selected delivery.
     */
    private function checkDeliveryOwnership(
        Delivery $delivery,
        InspectionAcceptanceReport $iar
    ): void {
        abort_unless(
            (int) $iar->delivery_id === (int) $delivery->id,
            404
        );
    }

    /**
     * Laman ng bagong IAR galing sa Delivery Record.
     */
    private function defaultFormData(Delivery $delivery): array
    {
        return [
            'entity_name' => 'Philippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)',
            'fund_cluster' => '',
            'form_reference' => '',
            'iar_no' => '', // hiwalay sa Control No.
            'iar_date' => $delivery->iar_date
                ? $delivery->iar_date->format('Y-m-d')
                : now()->format('Y-m-d'),

            'supplier' => $delivery->supplier_name ?? '',
            'po_no' => $delivery->po_number ?? '',
            'po_date' => $delivery->po_date
                ? $delivery->po_date->format('Y-m-d')
                : '',

            'requisitioning_office' => $delivery->office_division ?? '',
            'responsibility_center_code' => '',

            'invoice_no' => $delivery->invoice_no ?? '',
            'invoice_date' => $delivery->invoice_date
                ? $delivery->invoice_date->format('Y-m-d')
                : '',

            'items' => [
                [
                    'stock_property_no' => '',
                    'description' => $delivery->item_description ?? '',
                    'unit' => $delivery->unit ?? '',
                    'quantity' => $delivery->quantity ?? '',
                ],
            ],

            'date_inspected' => '',
            'inspection_result' => false,
            'inspection_officers' => [],

            'date_received' => '',
            'delivery_status' => 'Complete',
            'quantity_received' => '',

            'supply_property_custodian' => '',
        ];
    }
}