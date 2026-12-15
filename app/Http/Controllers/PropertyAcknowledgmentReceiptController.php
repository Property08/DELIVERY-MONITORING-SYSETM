<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\PropertyAcknowledgmentReceipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PropertyAcknowledgmentReceiptController extends Controller
{
    /**
     * Display the PAR creation form.
     */
    public function create(Delivery $delivery)
    {
        $formData = [
            'entity_name' => 'PAGASA',
            'fund_cluster' => '',
            'par_no' => '',

            'items' => [
                [
                    'quantity' => $delivery->quantity ?? 1,
                    'unit' => $delivery->unit ?? '',
                    'description' => $delivery->item_description ?? '',
                    'property_number' => '',
                    'date_acquired' => '',
                    'amount' => '',
                ],
            ],

            'additional_information' => '',

            'received_by_name' => '',
            'received_by_position' => '',
            'received_by_date' => '',

            'issued_by_name' => '',
            'issued_by_position' => '',
            'issued_by_date' => '',
        ];

        return view('deliveries.pars.form', compact(
            'delivery',
            'formData'
        ));
    }

    /**
     * Save a new PAR.
     */
    public function store(Request $request, Delivery $delivery)
    {
        $validated = $this->validatePar($request);
        $formData = $validated['form_data'];

        $par = DB::transaction(function () use ($delivery, $formData) {
            return PropertyAcknowledgmentReceipt::create([
                'delivery_id' => $delivery->id,
                'document_number' => $formData['par_no'] ?? null,
                'document_date' => !empty($formData['received_by_date'])
                    ? $formData['received_by_date']
                    : now()->toDateString(),
                'form_data' => $formData,
            ]);
        });

        // Awtomatikong ilagay ang PAR No. sa Delivery Record
        $delivery->syncDocumentNumbers();

        if ($request->input('action') === 'save_and_print') {
            return redirect()->route('deliveries.pars.print', [
                'delivery' => $delivery->id,
                'par' => $par->id,
            ]);
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Property Acknowledgment Receipt saved successfully.');
    }

    /**
     * Create a separate PAR copy from an existing PAR.
     *
     * The main equipment and its inclusions/accessories are copied together.
     * The main equipment quantity is reset to 1.
     * The new property number and PAR number are cleared.
     */
    public function copy(
        Delivery $delivery,
        PropertyAcknowledgmentReceipt $par
    ) {
        $this->checkOwnership($delivery, $par);

        $formData = is_array($par->form_data)
            ? $par->form_data
            : [];

        $items = $formData['items'] ?? [];

        if (!is_array($items) || count($items) === 0) {
            return redirect()
                ->route('deliveries.show', $delivery->id)
                ->with('error', 'Cannot copy this PAR because it has no item details.');
        }

        // Copy the complete item list, including inclusions/accessories.
        $items = array_values($items);

        // The first row represents the main equipment.
        $items[0]['quantity'] = 1;

        // A new property number must be assigned to the copied equipment.
        $items[0]['property_number'] = '';

        $formData['items'] = $items;

        // Clear the unique PAR number for the new document.
        $formData['par_no'] = '';

        // Clear dates so the new document can have its own dates.
        $formData['received_by_date'] = '';
        $formData['issued_by_date'] = '';

        $newPar = DB::transaction(function () use ($delivery, $formData) {
            return PropertyAcknowledgmentReceipt::create([
                'delivery_id' => $delivery->id,
                'document_number' => null,
                'document_date' => now()->toDateString(),
                'form_data' => $formData,
            ]);
        });

        return redirect()
            ->route('deliveries.pars.edit', [
                'delivery' => $delivery->id,
                'par' => $newPar->id,
            ])
            ->with('success', 'PAR copy created successfully. Please enter the new PAR number and Property Number.');
    }

    /**
     * Display the PAR editing form.
     */
    public function edit(
        Delivery $delivery,
        PropertyAcknowledgmentReceipt $par
    ) {
        $this->checkOwnership($delivery, $par);

        $formData = $par->form_data ?? [];
        $formData = is_array($formData) ? $formData : [];

        return view('deliveries.pars.form', compact(
            'delivery',
            'par',
            'formData'
        ));
    }

    /**
     * Update an existing PAR.
     *
     * Ina-update ang napiling PAR, at pagkatapos ay isinasabay
     * ang mga document number sa Delivery Record.
     */
    public function update(
        Request $request,
        Delivery $delivery,
        PropertyAcknowledgmentReceipt $par
    ) {
        $this->checkOwnership($delivery, $par);

        $validated = $this->validatePar($request);
        $formData = $validated['form_data'];

        DB::transaction(function () use ($par, $formData) {
            $par->update([
                'document_number' => $formData['par_no'] ?? null,
                'document_date' => !empty($formData['received_by_date'])
                    ? $formData['received_by_date']
                    : now()->toDateString(),
                'form_data' => $formData,
            ]);
        });

        // Sundan ng Delivery Record kung binago ang PAR No.
        $delivery->syncDocumentNumbers();

        if ($request->input('action') === 'save_and_print') {
            return redirect()->route('deliveries.pars.print', [
                'delivery' => $delivery->id,
                'par' => $par->id,
            ])->with('success', 'PAR updated successfully.');
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Property Acknowledgment Receipt updated successfully.');
    }

    /**
     * View a saved PAR.
     */
    public function view(
        Delivery $delivery,
        PropertyAcknowledgmentReceipt $par
    ) {
        $this->checkOwnership($delivery, $par);

        return view('deliveries.pars.print', compact(
            'delivery',
            'par'
        ));
    }

    /**
     * Display the printable PAR.
     */
    public function print(
        Delivery $delivery,
        PropertyAcknowledgmentReceipt $par
    ) {
        $this->checkOwnership($delivery, $par);

        return view('deliveries.pars.print', compact(
            'delivery',
            'par'
        ));
    }

    /**
     * Delete a saved PAR.
     */
    public function destroy(
        Delivery $delivery,
        PropertyAcknowledgmentReceipt $par
    ) {
        $this->checkOwnership($delivery, $par);

        $par->delete();

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Property Acknowledgment Receipt deleted successfully.');
    }

    /**
     * Validate PAR form data.
     */
    private function validatePar(Request $request): array
    {
        return $request->validate([
            'form_data' => ['required', 'array'],

            'form_data.entity_name' => ['nullable', 'string', 'max:255'],
            'form_data.fund_cluster' => ['nullable', 'string', 'max:100'],
            'form_data.par_no' => ['nullable', 'string', 'max:100'],

            'form_data.items' => ['required', 'array', 'min:1'],
            'form_data.items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'form_data.items.*.unit' => ['nullable', 'string', 'max:100'],
            'form_data.items.*.description' => ['nullable', 'string', 'max:2000'],
            'form_data.items.*.property_number' => ['nullable', 'string', 'max:150'],
            'form_data.items.*.date_acquired' => ['nullable', 'date'],
            'form_data.items.*.amount' => ['nullable', 'numeric', 'min:0'],

            'form_data.additional_information' => ['nullable', 'string', 'max:5000'],

            'form_data.received_by_name' => ['nullable', 'string', 'max:255'],
            'form_data.received_by_position' => ['nullable', 'string', 'max:255'],
            'form_data.received_by_date' => ['nullable', 'date'],

            'form_data.issued_by_name' => ['nullable', 'string', 'max:255'],
            'form_data.issued_by_position' => ['nullable', 'string', 'max:255'],
            'form_data.issued_by_date' => ['nullable', 'date'],
        ]);
    }

    /**
     * Make sure the PAR belongs to the selected delivery.
     */
    private function checkOwnership(
        Delivery $delivery,
        PropertyAcknowledgmentReceipt $par
    ) {
        abort_unless(
            (int) $par->delivery_id === (int) $delivery->id,
            404
        );
    }
}