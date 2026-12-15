<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\DeliveryNotice;
use App\Models\InspectionRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DeliveryProcessingController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CREATE NOTICE OF DELIVERY
    |--------------------------------------------------------------------------
    */

    public function createNotice(Delivery $delivery)
    {
        $defaults = $this->getNoticeDefaults($delivery, 'N');

        return view('deliveries.documents.form', [
            'delivery' => $delivery,
            'document' => null,
            'defaults' => $defaults,
            'kind' => 'N',
            'isEdit' => false,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT NOTICE OF DELIVERY
    |--------------------------------------------------------------------------
    */

    public function editNotice(
        Delivery $delivery,
        DeliveryNotice $notice
    ) {
        abort_unless($notice->delivery_id === $delivery->id, 404);

        $defaults = $notice->form_data
            ?: $this->getNoticeDefaults($delivery, 'N');

        return view('deliveries.documents.form', [
            'delivery' => $delivery,
            'document' => $notice,
            'defaults' => $defaults,
            'kind' => 'N',
            'isEdit' => true,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE REQUEST FOR INSPECTION
    |--------------------------------------------------------------------------
    */

    public function createInspectionRequest(Delivery $delivery)
    {
        $defaults = $this->getNoticeDefaults($delivery, 'R');

        return view('deliveries.documents.form', [
            'delivery' => $delivery,
            'document' => null,
            'defaults' => $defaults,
            'kind' => 'R',
            'isEdit' => false,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT REQUEST FOR INSPECTION
    |--------------------------------------------------------------------------
    */

    public function editInspectionRequest(
        Delivery $delivery,
        InspectionRequest $inspectionRequest
    ) {
        abort_unless(
            $inspectionRequest->delivery_id === $delivery->id,
            404
        );

        $defaults = $inspectionRequest->form_data
            ?: $this->getNoticeDefaults($delivery, 'R');

        return view('deliveries.documents.form', [
            'delivery' => $delivery,
            'document' => $inspectionRequest,
            'defaults' => $defaults,
            'kind' => 'R',
            'isEdit' => true,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DEFAULT NOD / RFI DATA
    |--------------------------------------------------------------------------
    */

    private function getNoticeDefaults(
        Delivery $delivery,
        string $kind
    ): array {
        return [
            'kind' => $kind,

            'no' => 'PAGASA ' . date('y') . '-',

            'date' => now()->format('Y-m-d'),

            'to' => $kind === 'R'
                ? 'The Interim Inspection Committee'
                : 'The Resident Auditor',

            'from' => 'The Property Unit - Procurement, Property and General Services Section (PPGSS)',

            'sup' => $delivery->supplier_name ?? '',

            'amt' => $delivery->contract_amount !== null
                ? (string) $delivery->contract_amount
                : '',

            'po' => $delivery->po_number ?? '',

            'pdate' => $delivery->po_date
                ? $delivery->po_date->format('Y-m-d')
                : '',

            'inv' => $delivery->invoice_no ?? '',

            'invd' => $delivery->invoice_date
                ? $delivery->invoice_date->format('Y-m-d')
                : '',

            'ddate' => $delivery->delivery_date
                ? $delivery->delivery_date->format('Y-m-d')
                : '',

            'place' => $kind === 'R'
                ? 'PAGASA Main Bldg, Science Garden Complex, BIR Road, Diliman, Quezon City'
                : 'PAGASA Main Bldg, Science Garden Compound, Senator Miriam P. Defensor-Santiago Avenue, Brgy. Central, Quezon City',

            'att' => [
                'Purchase Order',
                'Sales/Cash Invoice/Delivery Receipt',
            ],

            'signer' => 'RONLAD REY R. MORAÑO',

            'title' => 'Chief, Property Unit',

            'unit' => 'PROPERTY UNIT',

            'hdr' => implode("\n", [
                'Republic of the Philippines',
                'DEPARTMENT OF SCIENCE AND TECHNOLOGY',
                'Philippine Atmospheric, Geophysical and Astronomical Services Administration (PAGASA)',
            ]),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | STORE NOTICE OF DELIVERY
    |--------------------------------------------------------------------------
    */

    public function storeNotice(Request $request, Delivery $delivery)
    {
        $validated = $this->validateDocument($request);

        $fileData = $this->uploadDocumentFile(
            $request,
            'delivery-notices/' . $delivery->id
        );

        $notice = $delivery->notices()->create(array_merge(
            $this->documentData($validated),
            $fileData
        ));

        // SAVE AND PRINT
        if (($validated['action'] ?? 'save') === 'save_and_print') {
            return redirect()->route('deliveries.notices.print', [
                $delivery->id,
                $notice->id,
            ]);
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Notice of Delivery successfully saved!');
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE NOTICE OF DELIVERY
    |--------------------------------------------------------------------------
    */

    public function updateNotice(
        Request $request,
        Delivery $delivery,
        DeliveryNotice $notice
    ) {
        abort_unless($notice->delivery_id === $delivery->id, 404);

        $validated = $this->validateDocument($request);

        $data = $this->documentData($validated);

        if ($request->hasFile('document')) {
            $fileData = $this->uploadDocumentFile(
                $request,
                'delivery-notices/' . $delivery->id
            );

            if ($notice->file_path) {
                Storage::disk('public')->delete($notice->file_path);
            }

            $data = array_merge($data, $fileData);
        }

        $notice->update($data);

        // UPDATE AND PRINT
        if (($validated['action'] ?? 'save') === 'save_and_print') {
            return redirect()->route('deliveries.notices.print', [
                $delivery->id,
                $notice->id,
            ]);
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Notice of Delivery successfully updated!');
    }

    /*
    |--------------------------------------------------------------------------
    | PRINT NOTICE OF DELIVERY
    |--------------------------------------------------------------------------
    */

    public function printNotice(
        Delivery $delivery,
        DeliveryNotice $notice
    ) {
        abort_unless($notice->delivery_id === $delivery->id, 404);

        return view('deliveries.documents.print', [
            'delivery' => $delivery,
            'document' => $notice,
            'kind' => 'N',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STORE REQUEST FOR INSPECTION
    |--------------------------------------------------------------------------
    */

    public function storeInspectionRequest(
        Request $request,
        Delivery $delivery
    ) {
        $validated = $this->validateDocument($request);

        $fileData = $this->uploadDocumentFile(
            $request,
            'inspection-requests/' . $delivery->id
        );

        $inspectionRequest = $delivery->inspectionRequests()->create(
            array_merge(
                $this->documentData($validated),
                $fileData
            )
        );

        // SAVE AND PRINT
        if (($validated['action'] ?? 'save') === 'save_and_print') {
            return redirect()->route(
                'deliveries.inspection-requests.print',
                [
                    $delivery->id,
                    $inspectionRequest->id,
                ]
            );
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Request for Inspection successfully saved!');
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE REQUEST FOR INSPECTION
    |--------------------------------------------------------------------------
    */

    public function updateInspectionRequest(
        Request $request,
        Delivery $delivery,
        InspectionRequest $inspectionRequest
    ) {
        abort_unless(
            $inspectionRequest->delivery_id === $delivery->id,
            404
        );

        $validated = $this->validateDocument($request);

        $data = $this->documentData($validated);

        if ($request->hasFile('document')) {
            $fileData = $this->uploadDocumentFile(
                $request,
                'inspection-requests/' . $delivery->id
            );

            if ($inspectionRequest->file_path) {
                Storage::disk('public')->delete(
                    $inspectionRequest->file_path
                );
            }

            $data = array_merge($data, $fileData);
        }

        $inspectionRequest->update($data);

        // UPDATE AND PRINT
        if (($validated['action'] ?? 'save') === 'save_and_print') {
            return redirect()->route(
                'deliveries.inspection-requests.print',
                [
                    $delivery->id,
                    $inspectionRequest->id,
                ]
            );
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Request for Inspection successfully updated!');
    }

    /*
    |--------------------------------------------------------------------------
    | PRINT REQUEST FOR INSPECTION
    |--------------------------------------------------------------------------
    */

    public function printInspectionRequest(
        Delivery $delivery,
        InspectionRequest $inspectionRequest
    ) {
        abort_unless(
            $inspectionRequest->delivery_id === $delivery->id,
            404
        );

        return view('deliveries.documents.print', [
            'delivery' => $delivery,
            'document' => $inspectionRequest,
            'kind' => 'R',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE DOCUMENT INPUT
    |--------------------------------------------------------------------------
    */

    private function validateDocument(Request $request): array
    {
        return $request->validate([
            'document_number' => 'required|string|max:255',

            'document_date' => 'required|date',

            'shared_data' => 'nullable|array',

            'form_data' => 'nullable|array',

            'remarks' => 'nullable|string|max:2000',

            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',

            'action' => 'nullable|in:save,save_and_print',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARE DOCUMENT DATA
    |--------------------------------------------------------------------------
    */

    private function documentData(array $validated): array
    {
        return [
            'document_number' => $validated['document_number'],

            'document_date' => $validated['document_date'],

            'shared_data' => $validated['shared_data'] ?? [],

            'form_data' => $validated['form_data'] ?? [],

            'remarks' => $validated['remarks'] ?? null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD DOCUMENT FILE
    |--------------------------------------------------------------------------
    */

    private function uploadDocumentFile(
        Request $request,
        string $folder
    ): array {
        if (!$request->hasFile('document')) {
            return [
                'original_name' => null,
                'file_path' => null,
            ];
        }

        $file = $request->file('document');

        return [
            'original_name' => $file->getClientOriginalName(),

            'file_path' => $file->store($folder, 'public'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VIEW NOTICE DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function viewNotice(
        Delivery $delivery,
        DeliveryNotice $notice
    ) {
        abort_unless($notice->delivery_id === $delivery->id, 404);

        if (
            !$notice->file_path ||
            !Storage::disk('public')->exists($notice->file_path)
        ) {
            abort(404, 'Notice document file not found.');
        }

        return response()->file(
            Storage::disk('public')->path($notice->file_path)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD NOTICE DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function downloadNotice(
        Delivery $delivery,
        DeliveryNotice $notice
    ) {
        abort_unless($notice->delivery_id === $delivery->id, 404);

        if (
            !$notice->file_path ||
            !Storage::disk('public')->exists($notice->file_path)
        ) {
            abort(404, 'Notice document file not found.');
        }

        return Storage::disk('public')->download(
            $notice->file_path,
            $notice->original_name ?? 'notice-document'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE NOTICE
    |--------------------------------------------------------------------------
    */

    public function deleteNotice(
        Delivery $delivery,
        DeliveryNotice $notice
    ) {
        abort_unless($notice->delivery_id === $delivery->id, 404);

        if ($notice->file_path) {
            Storage::disk('public')->delete($notice->file_path);
        }

        $notice->delete();

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Notice of Delivery successfully deleted!');
    }

    /*
    |--------------------------------------------------------------------------
    | VIEW INSPECTION REQUEST DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function viewInspectionRequest(
        Delivery $delivery,
        InspectionRequest $inspectionRequest
    ) {
        abort_unless(
            $inspectionRequest->delivery_id === $delivery->id,
            404
        );

        if (
            !$inspectionRequest->file_path ||
            !Storage::disk('public')->exists($inspectionRequest->file_path)
        ) {
            abort(404, 'Inspection request document file not found.');
        }

        return response()->file(
            Storage::disk('public')->path($inspectionRequest->file_path)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD INSPECTION REQUEST DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function downloadInspectionRequest(
        Delivery $delivery,
        InspectionRequest $inspectionRequest
    ) {
        abort_unless(
            $inspectionRequest->delivery_id === $delivery->id,
            404
        );

        if (
            !$inspectionRequest->file_path ||
            !Storage::disk('public')->exists($inspectionRequest->file_path)
        ) {
            abort(404, 'Inspection request document file not found.');
        }

        return Storage::disk('public')->download(
            $inspectionRequest->file_path,
            $inspectionRequest->original_name ?? 'inspection-request'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE INSPECTION REQUEST
    |--------------------------------------------------------------------------
    */

    public function deleteInspectionRequest(
        Delivery $delivery,
        InspectionRequest $inspectionRequest
    ) {
        abort_unless(
            $inspectionRequest->delivery_id === $delivery->id,
            404
        );

        if ($inspectionRequest->file_path) {
            Storage::disk('public')->delete(
                $inspectionRequest->file_path
            );
        }

        $inspectionRequest->delete();

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Request for Inspection successfully deleted!');
    }
}