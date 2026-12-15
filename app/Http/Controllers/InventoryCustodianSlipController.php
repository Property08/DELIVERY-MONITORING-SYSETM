<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\InventoryCustodianSlip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryCustodianSlipController extends Controller
{
    /**
     * Display the ICS creation form.
     */
    public function create(Delivery $delivery)
    {
        $formData = [
            'entity_name' => 'PHILIPPINE ATMOSPHERIC, GEOPHYSICAL AND ASTRONOMICAL SERVICES ADMINISTRATION',
            'fund_cluster' => '',
            'ics_no' => '',

            'received_by_name' => '',
            'received_by_position' => '',
            'received_by_date' => '',

            'attested_by_name' => '',
            'attested_by_position' => '',
            'attested_by_date' => '',

            'items' => [
                [
                    'quantity' => $delivery->quantity ?? 1,
                    'unit' => $delivery->unit ?? '',
                    'unit_cost' => '',
                    'total_cost' => '',
                    'description' => $delivery->item_description ?? '',
                    'inventory_item_no' => '',
                    'estimated_useful_life' => '',
                ],
            ],
        ];

        return view('deliveries.ics.form', compact(
            'delivery',
            'formData'
        ));
    }

    /**
     * Save a new ICS.
     */
    public function store(Request $request, Delivery $delivery)
    {
        $validated = $this->validateIcs($request);
        $formData = $validated['form_data'];

        $ics = DB::transaction(function () use ($delivery, $formData) {
            return InventoryCustodianSlip::create([
                'delivery_id' => $delivery->id,
                'document_number' => $formData['ics_no'] ?? null,
                'document_date' => !empty($formData['received_by_date'])
                    ? $formData['received_by_date']
                    : now()->toDateString(),
                'form_data' => $formData,
            ]);
        });

        // Awtomatikong ilagay ang ICS No. sa Delivery Record
        $delivery->syncDocumentNumbers();

        if ($request->input('action') === 'save_and_print') {
            return redirect()->route('deliveries.ics.print', [
                'delivery' => $delivery->id,
                'ics' => $ics->id,
            ]);
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Inventory Custodian Slip saved successfully.');
    }

    /**
     * Create a separate ICS copy from an existing ICS.
     *
     * The main equipment and its inclusions are copied together.
     * The main equipment quantity is reset to 1.
     * The new inventory item number and ICS number are cleared.
     */
    public function copy(Delivery $delivery, InventoryCustodianSlip $ics)
    {
        $this->checkOwnership($delivery, $ics);

        $formData = is_array($ics->form_data)
            ? $ics->form_data
            : [];

        $items = $formData['items'] ?? [];

        if (!is_array($items) || count($items) === 0) {
            return redirect()
                ->route('deliveries.show', $delivery->id)
                ->with('error', 'Cannot copy this ICS because it has no item details.');
        }

        // Copy the complete item list, including inclusions/accessories.
        $items = array_values($items);

        // The first row represents the main equipment.
        $items[0]['quantity'] = 1;

        // A new inventory number must be assigned to the copied equipment.
        $items[0]['inventory_item_no'] = '';

        $formData['items'] = $items;

        // Clear the unique document number for the new ICS.
        $formData['ics_no'] = '';

        // Clear dates so the new document can have its own dates.
        $formData['received_by_date'] = '';
        $formData['attested_by_date'] = '';

        $newIcs = DB::transaction(function () use ($delivery, $formData) {
            return InventoryCustodianSlip::create([
                'delivery_id' => $delivery->id,
                'document_number' => null,
                'document_date' => now()->toDateString(),
                'form_data' => $formData,
            ]);
        });

        return redirect()
            ->route('deliveries.ics.edit', [
                'delivery' => $delivery->id,
                'ics' => $newIcs->id,
            ])
            ->with('success', 'ICS copy created successfully. Please enter the new ICS number and Inventory Item Number.');
    }

    /**
     * Display the ICS editing form.
     */
    public function edit(Delivery $delivery, InventoryCustodianSlip $ics)
    {
        $this->checkOwnership($delivery, $ics);

        $formData = $ics->form_data ?? [];
        $formData = is_array($formData) ? $formData : [];

        return view('deliveries.ics.form', compact(
            'delivery',
            'ics',
            'formData'
        ));
    }

    /**
     * Update an existing ICS.
     *
     * Ina-update ang napiling ICS, at pagkatapos ay isinasabay
     * ang mga document number sa Delivery Record.
     */
    public function update(
        Request $request,
        Delivery $delivery,
        InventoryCustodianSlip $ics
    ) {
        $this->checkOwnership($delivery, $ics);

        $validated = $this->validateIcs($request);
        $formData = $validated['form_data'];

        DB::transaction(function () use ($ics, $formData) {
            $ics->update([
                'document_number' => $formData['ics_no'] ?? null,
                'document_date' => !empty($formData['received_by_date'])
                    ? $formData['received_by_date']
                    : now()->toDateString(),
                'form_data' => $formData,
            ]);
        });

        // Sundan ng Delivery Record kung binago ang ICS No.
        $delivery->syncDocumentNumbers();

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Inventory Custodian Slip updated successfully.');
    }

    /**
     * View a saved ICS.
     */
    public function view(Delivery $delivery, InventoryCustodianSlip $ics)
    {
        $this->checkOwnership($delivery, $ics);

        return view('deliveries.ics.print', compact(
            'delivery',
            'ics'
        ));
    }

    /**
     * Display the printable ICS.
     */
    public function print(Delivery $delivery, InventoryCustodianSlip $ics)
    {
        $this->checkOwnership($delivery, $ics);

        return view('deliveries.ics.print', compact(
            'delivery',
            'ics'
        ));
    }

    /**
     * Delete a saved ICS.
     */
    public function destroy(Delivery $delivery, InventoryCustodianSlip $ics)
    {
        $this->checkOwnership($delivery, $ics);

        $ics->delete();

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Inventory Custodian Slip deleted successfully.');
    }

    /**
     * Validate ICS form data.
     */
    private function validateIcs(Request $request): array
    {
        return $request->validate([
            'form_data' => ['required', 'array'],

            'form_data.entity_name' => ['nullable', 'string', 'max:255'],
            'form_data.fund_cluster' => ['nullable', 'string', 'max:100'],
            'form_data.ics_no' => ['nullable', 'string', 'max:100'],

            'form_data.received_by_name' => ['nullable', 'string', 'max:255'],
            'form_data.received_by_position' => ['nullable', 'string', 'max:255'],
            'form_data.received_by_date' => ['nullable', 'date'],

            'form_data.attested_by_name' => ['nullable', 'string', 'max:255'],
            'form_data.attested_by_position' => ['nullable', 'string', 'max:255'],
            'form_data.attested_by_date' => ['nullable', 'date'],

            'form_data.items' => ['required', 'array', 'min:1'],

            'form_data.items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'form_data.items.*.unit' => ['nullable', 'string', 'max:100'],
            'form_data.items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'form_data.items.*.total_cost' => ['nullable', 'numeric', 'min:0'],
            'form_data.items.*.description' => ['nullable', 'string', 'max:2000'],
            'form_data.items.*.inventory_item_no' => ['nullable', 'string', 'max:150'],
            'form_data.items.*.estimated_useful_life' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /**
     * Make sure the ICS belongs to the selected delivery.
     */
    private function checkOwnership(
        Delivery $delivery,
        InventoryCustodianSlip $ics
    ): void {
        abort_unless(
            (int) $ics->delivery_id === (int) $delivery->id,
            404
        );
    }
}