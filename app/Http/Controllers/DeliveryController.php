<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\DeliverySetting;
use App\Models\Supplier;
use App\Support\ControlNumber;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeliveryController extends Controller
{
    private const DOCUMENT_DISK = 'public';

    // Stage names (dapat tugma sa DashboardController)
    private const STAGE_AWAITING   = 'Awaiting delivery';
    private const STAGE_INSPECTION = 'Delivered, for inspection';
    private const STAGE_RELEASED   = 'Released for payment';

    /*
    |--------------------------------------------------------------------------
    | DELIVERY DATE COMPUTATION
    |--------------------------------------------------------------------------
    */

    private function calculateDeliveryDate(array $data): array
    {
        if (
            empty($data['conforme_date']) ||
            !isset($data['number_of_days']) ||
            $data['number_of_days'] === '' ||
            empty($data['count_as'])
        ) {
            return $data;
        }

        $date = Carbon::parse($data['conforme_date']);
        $days = (int) $data['number_of_days'];

        if ($data['count_as'] === 'Calendar Days') {

            $date->addDays($days);

        } elseif ($data['count_as'] === 'Working Days') {

            $holidayText = DeliverySetting::where(
                'setting_key',
                'holidays'
            )->value('setting_value') ?? '';

            $holidayDates = array_filter(
                preg_split('/[\s,;]+/', trim($holidayText))
            );

            $added = 0;

            while ($added < $days) {

                $date->addDay();

                $isWeekend = $date->isWeekend();

                $isHoliday = in_array(
                    $date->format('Y-m-d'),
                    $holidayDates
                );

                if (!$isWeekend && !$isHoliday) {
                    $added++;
                }
            }
        }

        $data['delivery_date'] = $date->format('Y-m-d');

        return $data;
    }

    private function ensureDeliveryDate(array $validated): void
    {
        if (empty($validated['delivery_date'])) {
            throw ValidationException::withMessages([
                'delivery_date' =>
                    'Delivery date is required. Enter it directly, or fill in Conforme Date, Number of Days, and Count As so it can be computed.',
            ]);
        }
    }

    private function applyDateReleased(array $data, ?Delivery $delivery = null): array
    {
        $received = !empty($data['received_by_division'])
            || !empty($data['received_by_management']);

        if ($received && empty($data['date_released'])) {
            $data['date_released'] = $delivery?->date_released
                ?? Carbon::today()->toDateString();
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | SUPPLIER SNAPSHOT
    |--------------------------------------------------------------------------
    */

    private function applySupplierSnapshot(
        array $validated,
        ?Delivery $delivery = null
    ): array {

        if (empty($validated['supplier_id'])) {
            return $validated;
        }

        $supplierId = (int) $validated['supplier_id'];

        // Same supplier: preserve existing historical snapshot.
        if (
            $delivery &&
            (int) $delivery->supplier_id === $supplierId
        ) {
            unset(
                $validated['supplier_name'],
                $validated['supplier_tin'],
                $validated['supplier_address'],
                $validated['supplier_contact_number']
            );

            return $validated;
        }

        // New supplier: save latest supplier information.
        $supplier = Supplier::findOrFail($supplierId);

        $validated['supplier_name'] = $supplier->supplier_name;
        $validated['supplier_tin'] = $supplier->tin;
        $validated['supplier_address'] = $supplier->address;
        $validated['supplier_contact_number'] = $supplier->contact_number;

        return $validated;
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    private function applySearch($query, string $search, array $columns): void
    {
        $term = '%' . $this->escapeLike($search) . '%';

        $query->where(function ($q) use ($term, $columns) {

            foreach ($columns as $column) {
                $q->orWhere($column, 'like', $term);
            }

        });
    }

    /**
     * Quick filters na ginagamit ng dashboard cards at ng chips sa Delivery Records.
     * Parehong-pareho ang rules sa DashboardController para tugma ang mga bilang.
     *
     * pending        - lahat maliban sa "Awaiting delivery" at "Released for payment"
     * overdue        - lampas 30 araw mula nang ma-deliver pero hindi pa released
     * past_deadline  - "Awaiting delivery" pa rin kahit lampas na ang deadline
     * delivered_late - dumating pero lampas sa deadline
     */
    private function applyQuickFilter($query, ?string $filter): void
    {
        switch ($filter) {

            case 'pending':
                $query->whereNotIn('stage', [
                    self::STAGE_AWAITING,
                    self::STAGE_RELEASED,
                ]);
                break;

            case 'overdue':
                $query->whereIn('stage', [
                        self::STAGE_INSPECTION,
                        'Accepted (IAR issued)',
                        'Recorded in stock or property',
                        'For payment (DV prepared)',
                    ])
                    ->whereNotNull('date_delivered')
                    ->whereDate(
                        'date_delivered',
                        '<',
                        Carbon::today()->subDays(30)->toDateString()
                    );
                break;

            case 'past_deadline':
                $query->where('stage', self::STAGE_AWAITING)
                    ->whereNotNull('delivery_date')
                    ->whereDate('delivery_date', '<', Carbon::today()->toDateString());
                break;

            case 'delivered_late':
                $query->whereNotNull('date_delivered')
                    ->whereNotNull('delivery_date')
                    ->whereColumn('date_delivered', '>', 'delivery_date');
                break;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | YEAR FILTER
    |--------------------------------------------------------------------------
    | Base sa petsa kung kailan na-register ang record (created_at).
    */

    private function applyYear($query, $year): void
    {
        $query->whereYear('created_at', (int) $year);
    }

    // Query na naka-limit sa napiling taon (ginagamit ng chip counts)
    private function yearQuery(Request $request)
    {
        $query = Delivery::query();

        if ($request->filled('year')) {
            $this->applyYear($query, $request->year);
        }

        return $query;
    }

    private function quickFilterCount(string $filter, Request $request): int
    {
        $query = $this->yearQuery($request);

        $this->applyQuickFilter($query, $filter);

        return $query->count();
    }

    /**
     * Year + search + stage + quick filter na ginagamit ng Delivery Records
     * at ng Print Results (para pareho ang lalabas sa screen at sa print).
     */
    private function filteredQuery(Request $request)
    {
        $query = $this->yearQuery($request);

        if ($request->filled('search')) {
            $this->applySearch($query, $request->search, [
                'control_no',
                'po_number',
                'office_division',
                'responsible_staff',
                'supplier_name',
                'item_description',
            ]);
        }

        if ($request->filled('stage')) {
            $query->where('stage', $request->stage);
        }

        // Quick filter galing sa dashboard cards / chips
        if ($request->filled('filter')) {
            $this->applyQuickFilter($query, $request->filter);
        }

        return $query;
    }

    private function hardDelete($model): void
    {
        if (method_exists($model, 'forceDelete')) {
            $model->forceDelete();
        } else {
            $model->delete();
        }
    }

    private function findDocument($deliveryId, $documentId): array
    {
        $delivery = Delivery::findOrFail($deliveryId);

        $document = $delivery->documents()->findOrFail($documentId);

        return [$delivery, $document];
    }

    private function ensureDocumentFileExists($document): void
    {
        if (
            !$document->file_path ||
            !Storage::disk(self::DOCUMENT_DISK)->exists($document->file_path)
        ) {
            abort(404, 'Document file not found.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DELIVERY RECORDS
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $deliveries = $this->filteredQuery($request)
            ->with([
                'extensions' => function ($q) {
                    $q->orderBy('id', 'asc');
                }
            ])
            ->withCount([
                'extensions',
                'documents'
            ])
            ->orderByRaw('control_no IS NULL') // nasa dulo ang wala pang Control No.
            ->orderBy('control_no')            // 26-001, 26-002, ...
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Mga bilang para sa quick filter chips (apektado ng year, hindi ng search)
        $counts = [
            'all'           => $this->yearQuery($request)->count(),
            'awaiting'      => $this->yearQuery($request)->where('stage', self::STAGE_AWAITING)->count(),
            'inspection'    => $this->yearQuery($request)->where('stage', self::STAGE_INSPECTION)->count(),
            'pending'       => $this->quickFilterCount('pending', $request),
            'past_deadline' => $this->quickFilterCount('past_deadline', $request),
            'overdue'       => $this->quickFilterCount('overdue', $request),
            'released'      => $this->yearQuery($request)->where('stage', self::STAGE_RELEASED)->count(),
        ];

        // Mga taon lang na may naka-record ang lalabas sa dropdown
        $years = Delivery::query()
            ->pluck('created_at')
            ->filter()
            ->map(fn ($date) => $date->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('deliveries.index', compact('deliveries', 'counts', 'years'));
    }

    /*
    |--------------------------------------------------------------------------
    | PRINT SEARCH RESULTS
    |--------------------------------------------------------------------------
    | Lahat ng tugma sa search / stage / filter (hindi lang ang 10 sa page).
    */

    public function print(Request $request)
    {
        $deliveries = $this->filteredQuery($request)
            ->with(['notices', 'inspectionRequests'])
            ->orderByRaw('control_no IS NULL') // nasa dulo ang wala pang Control No.
            ->orderBy('control_no')            // 26-001, 26-002, ...
            ->latest()
            ->get();

        return view('deliveries.print', compact('deliveries'));
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE DELIVERY
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $suppliers = Supplier::orderBy('supplier_name')->get();

        return view('deliveries.create', compact('suppliers'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE DELIVERY
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $this->validateDelivery($request);

        $validated = $this->applySupplierSnapshot($validated);

        // Compute delivery deadline for a new record.
        $validated = $this->calculateDeliveryDate($validated);

        $this->ensureDeliveryDate($validated);

        $validated['status'] = $validated['stage'];

        $validated = $this->applyDateReleased($validated);

        $delivery = DB::transaction(function () use ($request, $validated) {

            ControlNumber::lock(); // dapat una

            $delivery = Delivery::create($validated);

            $delivery->setControlNo(
                $request->input('control_no'),
                $request->input('control_no_suggested')
            );

            return $delivery;
        });

        return redirect()
            ->route('deliveries.index')
            ->with('success', 'Delivery record successfully added! Control No.: ' . ($delivery->control_no ?: 'wala pa'));
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW DELIVERY
    |--------------------------------------------------------------------------
    */

    public function show(Delivery $delivery)
    {
        $delivery->load([
            'documents',
            'extensions',
            'notices',
            'inspectionRequests',
            'iars',
            'riss',
            'ics',
            'pars',
            'dvs',
        ]);

        return view('deliveries.show', compact('delivery'));
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT DELIVERY
    |--------------------------------------------------------------------------
    */

    public function edit(Delivery $delivery)
    {
        $suppliers = Supplier::orderBy('supplier_name')->get();

        return view('deliveries.edit', compact('delivery', 'suppliers'));
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE DELIVERY
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Delivery $delivery)
    {
        $validated = $this->validateDelivery($request);

        // Preserve old supplier snapshot if supplier has not changed.
        $validated = $this->applySupplierSnapshot(
            $validated,
            $delivery
        );

        /*
        |--------------------------------------------------------------------------
        | DELIVERY DEADLINE
        |--------------------------------------------------------------------------
        | 1. If approved extension exists, preserve its approved deadline.
        | 2. Otherwise, use the manually submitted delivery_date.
        | 3. Calculate only if delivery_date is empty.
        */

        if ($delivery->extensions()->exists()) {

            // Approved extension deadline must not be reset.
            $validated['delivery_date'] = Carbon::parse(
                $delivery->delivery_date
            )->format('Y-m-d');

        } elseif (!empty($validated['delivery_date'])) {

            // Preserve the manually selected deadline.
            $validated['delivery_date'] = Carbon::parse(
                $validated['delivery_date']
            )->format('Y-m-d');

        } else {

            // Calculate only when no delivery date was submitted.
            $validated = $this->calculateDeliveryDate($validated);
        }

        $this->ensureDeliveryDate($validated);

        $validated['status'] = $validated['stage'];

        $validated = $this->applyDateReleased($validated, $delivery);

        DB::transaction(function () use ($request, $delivery, $validated) {

            ControlNumber::lock(); // dapat una

            $delivery->update($validated);

            $delivery->setControlNo(
                $request->input('control_no'),
                $request->input('control_no_suggested')
            );
        });

        return redirect()
            ->route('deliveries.index')
            ->with('success', 'Delivery record successfully updated! Control No.: ' . ($delivery->control_no ?: 'wala pa'));
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE DELIVERY - MOVE TO RECYCLE BIN
    |--------------------------------------------------------------------------
    */

    public function destroy(Delivery $delivery)
    {
        $delivery->delete();

        return redirect()
            ->route('deliveries.index')
            ->with('success', 'Delivery successfully moved to Recycle Bin!');
    }

    /*
    |--------------------------------------------------------------------------
    | RECYCLE BIN
    |--------------------------------------------------------------------------
    */

    public function recycleBin(Request $request)
    {
        $query = Delivery::onlyTrashed();

        if ($request->filled('search')) {
            $this->applySearch($query, $request->search, [
                'control_no',
                'po_number',
                'supplier_name',
                'office_division',
                'item_description',
            ]);
        }

        $deliveries = $query
            ->orderByDesc('deleted_at')
            ->paginate(10)
            ->withQueryString();

        return view('deliveries.recycle-bin', compact('deliveries'));
    }

    /*
    |--------------------------------------------------------------------------
    | RESTORE DELIVERY
    |--------------------------------------------------------------------------
    */

    public function restore($id)
    {
        $delivery = Delivery::onlyTrashed()->findOrFail($id);

        $delivery->restore();

        return redirect()
            ->route('deliveries.recycleBin')
            ->with('success', 'Delivery record successfully restored!');
    }

    /*
    |--------------------------------------------------------------------------
    | PERMANENTLY DELETE DELIVERY
    |--------------------------------------------------------------------------
    */

    public function forceDelete($id)
    {
        $delivery = Delivery::onlyTrashed()->findOrFail($id);

        $filesToDelete = [];

        DB::transaction(function () use ($delivery, &$filesToDelete) {

            // Collect all related records.
            $relatedRecords = [
                $delivery->documents()->get(),
                $delivery->notices()->get(),
                $delivery->inspectionRequests()->get(),
                $delivery->extensions()->get(),
                $delivery->iars()->get(),
                $delivery->riss()->get(),
                $delivery->ics()->get(),
                $delivery->pars()->get(),
                $delivery->dvs()->get(),
            ];

            foreach ($relatedRecords as $records) {

                foreach ($records as $record) {

                    if (!empty($record->file_path)) {
                        $filesToDelete[] = $record->file_path;
                    }

                    $this->hardDelete($record);
                }
            }

            // Permanently delete the Delivery Record.
            $delivery->forceDelete();
        });

        // Delete physical files only after successful DB transaction.
        foreach (array_unique($filesToDelete) as $path) {
            Storage::disk(self::DOCUMENT_DISK)->delete($path);
        }

        return redirect()
            ->route('deliveries.recycleBin')
            ->with('success', 'Delivery record permanently deleted!');
    }

    /*
    |--------------------------------------------------------------------------
    | DELIVERY VALIDATION
    |--------------------------------------------------------------------------
    */

    private function validateDelivery(Request $request)
    {
        return $request->validate([

            // Ang control_no, iar_no at iar_date ay system ang naglalagay
            // (Delivery::setControlNo), kaya wala sila rito.
            'reference_no' => 'nullable|string|max:255',
            'po_number' => 'required|string|max:255',
            'po_date' => 'nullable|date',

            // SUPPLIER
            'supplier_id' => 'nullable|exists:suppliers,id',
            'supplier_name' => 'required_without:supplier_id|nullable|string|max:255',
            'supplier_tin' => 'nullable|string|max:50',
            'supplier_address' => 'nullable|string',
            'supplier_contact_number' => 'nullable|string|max:50',

            'item_description' => 'required|string',

            'office_division' => 'nullable|string|max:255',
            'responsible_staff' => 'nullable|string|max:255',

            'quantity' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:50',

            'classification' => 'nullable|string|max:255',
            'uacs_category' => 'nullable|string|max:255',

            'ors_burs_no' => 'nullable|string|max:255',
            'invoice_no' => 'nullable|string|max:255',
            'invoice_date' => 'nullable|date',

            'contract_amount' => 'nullable|numeric|min:0',

            'conforme_date' => 'nullable|date',
            'number_of_days' => 'nullable|integer|min:0',
            'count_as' => 'nullable|in:Calendar Days,Working Days',

            'delivery_date' => 'nullable|date',

            'stage' => 'required|string|max:255',

            'delivery_receipt_no' => 'nullable|string|max:255',
            'date_delivered' => 'nullable|date',

            'ris_no' => 'nullable|string|max:255',
            'ris_date' => 'nullable|date',

            'ics_no' => 'nullable|string|max:255',
            'par_no' => 'nullable|string|max:255',

            'dv_no' => 'nullable|string|max:255',
            'date_released_for_payment' => 'nullable|date',
            'date_released' => 'nullable|date',

            'received_by' => 'nullable|string|max:255',
            'received_by_division' => 'nullable|string|max:255',
            'received_by_management' => 'nullable|string|max:255',
            'remarks' => 'nullable|string',

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | APPROVED DELIVERY EXTENSION
    |--------------------------------------------------------------------------
    */

    public function storeExtension(Request $request, Delivery $delivery)
    {
        $validated = $request->validate([

            'new_delivery_date' => [
                'required',
                'date',
                'after:' . Carbon::parse($delivery->delivery_date)->format('Y-m-d'),
            ],

            'extension_reason' => 'required|string|max:2000',
            'approved_by' => 'required|string|max:255',
            'approval_date' => 'required|date',

        ]);

        DB::transaction(function () use ($delivery, $validated) {

            $locked = Delivery::whereKey($delivery->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $currentDate = Carbon::parse(
                $locked->delivery_date
            )->format('Y-m-d');

            if (
                Carbon::parse($validated['new_delivery_date'])
                    ->lte(Carbon::parse($currentDate))
            ) {
                throw ValidationException::withMessages([
                    'new_delivery_date' =>
                        'The new delivery date must be after the current delivery date (' .
                        $currentDate . ').',
                ]);
            }

            $firstExtension = $locked->extensions()
                ->oldest('id')
                ->first();

            $originalDate = $firstExtension
                ? Carbon::parse(
                    $firstExtension->original_delivery_date
                )->format('Y-m-d')
                : $currentDate;

            $locked->extensions()->create([

                'original_delivery_date' => $originalDate,
                'previous_delivery_date' => $currentDate,
                'new_delivery_date' => $validated['new_delivery_date'],
                'extension_reason' => $validated['extension_reason'],
                'approved_by' => $validated['approved_by'],
                'approval_date' => $validated['approval_date'],

            ]);

            $locked->update([
                'delivery_date' => $validated['new_delivery_date'],
            ]);

        });

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Approved delivery extension successfully recorded!');
    }

    /*
    |--------------------------------------------------------------------------
    | DOCUMENT MANAGEMENT - UPLOAD
    |--------------------------------------------------------------------------
    */

    public function uploadDocument(Request $request, $deliveryId)
    {
        $delivery = Delivery::findOrFail($deliveryId);

        $request->validate([

            'documents' => 'required|array|min:1',
            'documents.*' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',

        ]);

        foreach ($request->file('documents', []) as $file) {

            $originalName = $file->getClientOriginalName();

            $filePath = $file->store(
                'delivery-documents/' . $delivery->id,
                self::DOCUMENT_DISK
            );

            $delivery->documents()->create([

                'original_name' => $originalName,
                'file_path' => $filePath,

            ]);
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'All documents successfully uploaded!');
    }

    /*
    |--------------------------------------------------------------------------
    | VIEW DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function viewDocument($deliveryId, $documentId)
    {
        [, $document] = $this->findDocument(
            $deliveryId,
            $documentId
        );

        $this->ensureDocumentFileExists($document);

        return response()->file(
            Storage::disk(self::DOCUMENT_DISK)->path($document->file_path)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function downloadDocument($deliveryId, $documentId)
    {
        [, $document] = $this->findDocument(
            $deliveryId,
            $documentId
        );

        $this->ensureDocumentFileExists($document);

        return Storage::disk(self::DOCUMENT_DISK)->download(
            $document->file_path,
            $document->original_name
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function deleteDocument($deliveryId, $documentId)
    {
        [$delivery, $document] = $this->findDocument(
            $deliveryId,
            $documentId
        );

        $filePath = $document->file_path;

        $document->delete();

        if ($filePath) {
            Storage::disk(self::DOCUMENT_DISK)->delete($filePath);
        }

        return redirect()
            ->route('deliveries.show', $delivery->id)
            ->with('success', 'Document successfully deleted!');
    }
}