<?php
namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Services\FormPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use Throwable;

class DocumentStorageController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $deliveries = Delivery::with([
            'documents',
            'notices',
            'inspectionRequests',
            'iars',
            'riss',
            'ics',
            'pars',
            'dvs',
        ])
        ->whereNotNull('supplier_name')
        ->whereNotNull('po_number')
        ->where('supplier_name', '<>', '')
        ->where('po_number', '<>', '')
        ->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('supplier_name', 'like', "%{$search}%")
                    ->orWhere('po_number', 'like', "%{$search}%");
            });
        })
        ->orderBy('supplier_name')
        ->orderBy('po_number')
        ->get();

        $groups = $deliveries
            ->groupBy(function ($delivery) {
                return mb_strtolower(trim($delivery->supplier_name))
                    . '|'
                    . mb_strtolower(trim($delivery->po_number));
            })
            ->map(function ($items) {
                $first = $items->first();

                $preparedDeliveries = $items->map(function ($delivery) {
                    $files = collect();

                    foreach ($delivery->documents as $document) {
                        $files->push([
                            'type' => 'uploaded',
                            'record_id' => $document->id,
                            'label' => $document->document_type ?: 'Uploaded Document',
                            'file_name' => $document->original_name
                                ?: basename($document->file_path ?? 'document'),
                            'file_path' => $document->file_path,
                            'available' => !empty($document->file_path)
                                && Storage::disk('public')->exists($document->file_path),
                        ]);
                    }

                    $formCollections = [
                        'NOD' => $delivery->notices,
                        'RFI' => $delivery->inspectionRequests,
                        'IAR' => $delivery->iars,
                        'RIS' => $delivery->riss,
                        'ICS' => $delivery->ics,
                        'PAR' => $delivery->pars,
                        'DV' => $delivery->dvs,
                    ];

                    foreach ($formCollections as $type => $records) {
                        foreach ($records as $record) {
                            $files->push([
                                'type' => strtolower($type),
                                'record_id' => $record->id,
                                'label' => $type . ' - '
                                    . ($record->document_number ?: 'Generated Form'),
                                'file_name' => $type . '-'
                                    . ($record->document_number ?: $record->id)
                                    . '.pdf',
                                'file_path' => $record->file_path,
                                'available' => true,
                            ]);

                            // NOD and RFI can also have separate uploaded attachments.
                            if (
                                in_array($type, ['NOD', 'RFI'], true)
                                && !empty($record->file_path)
                            ) {
                                $files->push([
                                    'type' => strtolower($type) . '-attachment',
                                    'record_id' => $record->id,
                                    'label' => $type . ' - Uploaded Attachment',
                                    'file_name' => $record->original_name
                                        ?: basename($record->file_path),
                                    'file_path' => $record->file_path,
                                    'available' => Storage::disk('public')->exists(
                                        $record->file_path
                                    ),
                                ]);
                            }
                        }
                    }

                    return [
                        'delivery' => $delivery,
                        'files' => $files,
                        'file_count' => $files->count(),
                    ];
                });

                return [
                    'supplier_name' => $first->supplier_name,
                    'po_number' => $first->po_number,
                    'deliveries' => $preparedDeliveries,
                    'delivery_count' => $preparedDeliveries->count(),
                    'document_count' => $preparedDeliveries->sum('file_count'),
                    'representative_delivery_id' => $first->id,
                ];
            })
            ->values();

        return view('document-storage.index', [
            'groups' => $groups,
            'search' => $search,
        ]);
    }

    /**
     * View an individual uploaded document or generated form.
     */
    public function viewFile(Delivery $delivery, string $type, int $record)
    {
        return $this->serveIndividualFile($delivery, $type, $record, false);
    }

    /**
     * Download an individual uploaded document or generated form.
     */
    public function downloadFile(Delivery $delivery, string $type, int $record)
    {
        return $this->serveIndividualFile($delivery, $type, $record, true);
    }

    /**
     * Download all files belonging to the same Supplier + PO Number.
     */
    public function downloadAll(Delivery $delivery)
    {
        $tempFiles = [];

        try {
            // Ensure Node.js / Puppeteer receives valid Windows TEMP and TMP paths.
            $this->prepareBrowserEnvironment();

            $deliveries = $this->getSameSupplierPoDeliveries($delivery);
            $pdfService = app(FormPdfService::class);

            $pdfFiles = [];

            foreach ($deliveries as $item) {
                // Uploaded Delivery Documents.
                foreach ($item->documents as $document) {
                    if (empty($document->file_path)) {
                        continue;
                    }

                    $path = $this->getStoredFilePath($document->file_path);

                    $pdfFiles[] = $this->convertToPdfIfNeeded(
                        $path,
                        $document->original_name ?: 'Uploaded Document',
                        $tempFiles
                    );
                }

                // Generated forms.
                $collections = [
                    'nod' => $item->notices,
                    'rfi' => $item->inspectionRequests,
                    'iar' => $item->iars,
                    'ris' => $item->riss,
                    'ics' => $item->ics,
                    'par' => $item->pars,
                    'dv' => $item->dvs,
                ];

                foreach ($collections as $type => $records) {
                    foreach ($records as $record) {
                        // NOD/RFI generated form is separate from its attachment.
                        if (in_array($type, ['nod', 'rfi'], true)) {
                            // Naka-save na PDF (permanente, HUWAG ilagay sa $tempFiles).
                            $pdfFiles[] = $pdfService->ensure($item, $record, $type);

                            if (!empty($record->file_path)) {
                                $attachmentPath = $this->getStoredFilePath(
                                    $record->file_path
                                );

                                $pdfFiles[] = $this->convertToPdfIfNeeded(
                                    $attachmentPath,
                                    $record->original_name ?: 'Attachment',
                                    $tempFiles
                                );
                            }

                            continue;
                        }

                        // Other generated forms.
                        if (!empty($record->file_path)) {
                            $storedPath = $this->getStoredFilePath(
                                $record->file_path
                            );

                            $pdfFiles[] = $this->convertToPdfIfNeeded(
                                $storedPath,
                                $record->original_name ?: strtoupper($type),
                                $tempFiles
                            );
                        } else {
                            // Naka-save na PDF (permanente, HUWAG ilagay sa $tempFiles).
                            $pdfFiles[] = $pdfService->ensure($item, $record, $type);
                        }
                    }
                }
            }

            if (empty($pdfFiles)) {
                return back()->with(
                    'error',
                    'No documents or forms are available for this Supplier and PO Number.'
                );
            }

            $mergedContent = $this->mergePdfFiles($pdfFiles);

            $supplier = Str::slug($delivery->supplier_name ?: 'supplier');
            $po = Str::slug($delivery->po_number ?: 'po-number');

            $filename = $supplier . '-PO-' . $po . '-documents.pdf';

            return response($mergedContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Content-Length' => strlen($mergedContent),
            ]);
        } catch (Throwable $e) {
            report($e);

            return back()->with(
                'error',
                'Unable to create the combined PDF. Please check the uploaded files and try again. Details: '
                . $e->getMessage()
            );
        } finally {
            $this->cleanupTempFiles($tempFiles);
        }
    }

    /**
     * Handle individual file viewing and downloading.
     */
    private function serveIndividualFile(
        Delivery $delivery,
        string $type,
        int $recordId,
        bool $download
    ) {
        try {
            // Ensure Node.js / Puppeteer receives valid Windows TEMP and TMP paths.
            $this->prepareBrowserEnvironment();

            $info = $this->resolveFileRecord($delivery, $type, $recordId);

            $record = $info['record'];

            // Uploaded files and NOD/RFI attachments.
            if ($info['is_attachment']) {
                $path = $this->getStoredFilePath($record->file_path);

                $filename = $record->original_name
                    ?: basename($record->file_path);

                if ($download) {
                    return Storage::disk('public')->download(
                        $record->file_path,
                        $filename
                    );
                }

                return response()->file($path, [
                    'Content-Type' => mime_content_type($path)
                        ?: 'application/octet-stream',
                ]);
            }

            // Generated forms with an existing saved/uploaded file.
            if (
                $type !== 'nod'
                && $type !== 'rfi'
                && !empty($record->file_path)
            ) {
                $path = $this->getStoredFilePath($record->file_path);

                $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                if (in_array($extension, ['pdf'], true)) {
                    if ($download) {
                        return Storage::disk('public')->download(
                            $record->file_path,
                            $record->original_name ?: basename($path)
                        );
                    }

                    return response()->file($path, [
                        'Content-Type' => 'application/pdf',
                    ]);
                }

                if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
                    $tempFiles = [];

                    try {
                        $pdfPath = $this->convertImageToPdf($path, $tempFiles);
                        $content = file_get_contents($pdfPath);

                        return $this->pdfResponse(
                            $content,
                            $record->original_name ?: strtoupper($type) . '.pdf',
                            $download
                        );
                    } finally {
                        $this->cleanupTempFiles($tempFiles);
                    }
                }

                throw new RuntimeException('Unsupported file format.');
            }

            // Generated form: gamitin ang naka-save na PDF.
            // Gagawin lang isang beses kung wala pa, tapos naka-save na.
            $pdfPath = app(FormPdfService::class)->ensure(
                $delivery,
                $record,
                $type
            );

            $filename = Str::slug(
                strtoupper($type) . '-' . ($record->document_number ?: $record->id)
            ) . '.pdf';

            if ($download) {
                return response()->download($pdfPath, $filename, [
                    'Content-Type' => 'application/pdf',
                ]);
            }

            return response()->file($pdfPath, [
                'Content-Type' => 'application/pdf',
            ]);
        } catch (Throwable $e) {
            report($e);

            return back()->with(
                'error',
                'Unable to open this file: ' . $e->getMessage()
            );
        }
    }

    /**
     * Identify a record using an allowed type only.
     */
    private function resolveFileRecord(
        Delivery $delivery,
        string $type,
        int $recordId
    ): array {
        $map = [
            'uploaded' => [
                'relation' => 'documents',
                'attachment' => true,
            ],
            'nod' => [
                'relation' => 'notices',
                'attachment' => false,
            ],
            'nod-attachment' => [
                'relation' => 'notices',
                'attachment' => true,
            ],
            'rfi' => [
                'relation' => 'inspectionRequests',
                'attachment' => false,
            ],
            'rfi-attachment' => [
                'relation' => 'inspectionRequests',
                'attachment' => true,
            ],
            'iar' => [
                'relation' => 'iars',
                'attachment' => false,
            ],
            'ris' => [
                'relation' => 'riss',
                'attachment' => false,
            ],
            'ics' => [
                'relation' => 'ics',
                'attachment' => false,
            ],
            'par' => [
                'relation' => 'pars',
                'attachment' => false,
            ],
            'dv' => [
                'relation' => 'dvs',
                'attachment' => false,
            ],
        ];

        if (!isset($map[$type])) {
            abort(404, 'Invalid document type.');
        }

        $relation = $map[$type]['relation'];

        $record = $delivery->{$relation}()->findOrFail($recordId);

        if (
            $map[$type]['attachment']
            && empty($record->file_path)
        ) {
            abort(404, 'Uploaded file not found.');
        }

        return [
            'record' => $record,
            'is_attachment' => $map[$type]['attachment'],
        ];
    }

    /**
     * Get all active Delivery records sharing the exact Supplier + PO.
     */
    private function getSameSupplierPoDeliveries(Delivery $delivery)
    {
        return Delivery::with([
            'documents',
            'notices',
            'inspectionRequests',
            'iars',
            'riss',
            'ics',
            'pars',
            'dvs',
        ])
        ->whereRaw('LOWER(TRIM(supplier_name)) = ?', [
            mb_strtolower(trim($delivery->supplier_name)),
        ])
        ->whereRaw('LOWER(TRIM(po_number)) = ?', [
            mb_strtolower(trim($delivery->po_number)),
        ])
        ->orderBy('id')
        ->get();
    }

    /**
     * Verify a stored file exists and return its absolute path.
     */
    private function getStoredFilePath(?string $filePath): string
    {
        if (empty($filePath)) {
            throw new RuntimeException('File path is empty.');
        }

        if (!Storage::disk('public')->exists($filePath)) {
            throw new RuntimeException(
                'File not found: ' . basename($filePath)
            );
        }

        return Storage::disk('public')->path($filePath);
    }

    /**
     * Convert uploaded images to PDF. Existing PDFs are returned unchanged.
     */
    private function convertToPdfIfNeeded(
        string $path,
        string $originalName,
        array &$tempFiles
    ): string {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension === 'pdf') {
            return $path;
        }

        if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
            return $this->convertImageToPdf($path, $tempFiles);
        }

        throw new RuntimeException(
            'Unsupported file format for ' . $originalName
        );
    }

    /**
     * Convert one JPG/PNG image into an A4 PDF page.
     */
    private function convertImageToPdf(
        string $imagePath,
        array &$tempFiles
    ): string {
        if (!is_file($imagePath)) {
            throw new RuntimeException('Image file not found.');
        }

        $mime = mime_content_type($imagePath) ?: 'image/jpeg';

        if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
            throw new RuntimeException('Only JPG and PNG images are supported.');
        }

        $imageData = base64_encode(file_get_contents($imagePath));
        $dataUri = 'data:' . $mime . ';base64,' . $imageData;

        $html = '
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <style>
                    @page { size: A4; margin: 10mm; }
                    html, body {
                        margin: 0;
                        padding: 0;
                        width: 100%;
                        height: 100%;
                    }
                    .image-container {
                        width: 100%;
                        height: 277mm;
                        text-align: center;
                    }
                    img {
                        max-width: 100%;
                        max-height: 277mm;
                    }
                </style>
            </head>
            <body>
                <div class="image-container">
                    <img src="' . $dataUri . '">
                </div>
            </body>
            </html>
        ';

        $content = Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->output();

        $path = $this->makeTempPath('image');

        file_put_contents($path, $content);

        $tempFiles[] = $path;

        return $path;
    }

    /**
     * Merge all PDF pages into one PDF document using FPDI.
     */
    private function mergePdfFiles(array $pdfFiles): string
    {
        $merged = new Fpdi();

        foreach ($pdfFiles as $file) {
            if (!is_file($file)) {
                throw new RuntimeException(
                    'A PDF file is missing: ' . basename($file)
                );
            }

            $pageCount = $merged->setSourceFile($file);

            for ($page = 1; $page <= $pageCount; $page++) {
                $template = $merged->importPage($page);
                $size = $merged->getTemplateSize($template);

                $merged->AddPage(
                    $size['orientation'],
                    [$size['width'], $size['height']]
                );

                $merged->useTemplate($template);
            }
        }

        return $merged->Output('S');
    }

    /**
     * Return a PDF response for viewing or downloading.
     */
    private function pdfResponse(
        string $content,
        string $filename,
        bool $download
    ) {
        $filename = Str::slug(pathinfo($filename, PATHINFO_FILENAME))
            . '.pdf';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline')
                . '; filename="' . $filename . '"',
            'Content-Length' => strlen($content),
        ]);
    }

    /**
     * Create a temporary PDF path.
     */
    private function makeTempPath(string $prefix): string
    {
        $directory = storage_path('app/document-storage-temp');

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        return $directory . DIRECTORY_SEPARATOR
            . $prefix . '-' . Str::uuid() . '.pdf';
    }

    /**
     * Remove temporary generated PDFs.
     */
    private function cleanupTempFiles(array $files): void
    {
        foreach (array_unique($files) as $file) {
            if (is_string($file) && is_file($file)) {
                @unlink($file);
            }
        }
    }

    /**
     * Prepare valid temporary-directory environment variables for
     * Node.js / Puppeteer when Browsershot is executed on Windows.
     */
    private function prepareBrowserEnvironment(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return;
        }

        $tempDirectory = getenv('TEMP')
            ?: ($_SERVER['TEMP'] ?? '')
            ?: getenv('TMP')
            ?: ($_SERVER['TMP'] ?? '')
            ?: sys_get_temp_dir();

        // If PHP returns an invalid or unusable path, use an app-owned folder.
        if (
            empty($tempDirectory)
            || !is_dir($tempDirectory)
            || !is_writable($tempDirectory)
        ) {
            $tempDirectory = storage_path('app/browser-temp');

            if (!is_dir($tempDirectory)) {
                if (!mkdir($tempDirectory, 0755, true) && !is_dir($tempDirectory)) {
                    throw new RuntimeException(
                        'Unable to create Puppeteer temporary directory: '
                        . $tempDirectory
                    );
                }
            }
        }

        if (!is_writable($tempDirectory)) {
            throw new RuntimeException(
                'Puppeteer temporary directory is not writable: '
                . $tempDirectory
            );
        }

        // putenv() makes these values available to child Node.js processes.
        putenv('TEMP=' . $tempDirectory);
        putenv('TMP=' . $tempDirectory);
        putenv('TMPDIR=' . $tempDirectory);

        $_ENV['TEMP'] = $tempDirectory;
        $_ENV['TMP'] = $tempDirectory;
        $_ENV['TMPDIR'] = $tempDirectory;

        $_SERVER['TEMP'] = $tempDirectory;
        $_SERVER['TMP'] = $tempDirectory;
        $_SERVER['TMPDIR'] = $tempDirectory;

        // Puppeteer/Chrome may also rely on these Windows profile variables.
        $userProfile = getenv('USERPROFILE')
            ?: ($_SERVER['USERPROFILE'] ?? '');

        if (!empty($userProfile)) {
            $localAppData = $userProfile
                . DIRECTORY_SEPARATOR . 'AppData'
                . DIRECTORY_SEPARATOR . 'Local';

            $roamingAppData = $userProfile
                . DIRECTORY_SEPARATOR . 'AppData'
                . DIRECTORY_SEPARATOR . 'Roaming';

            putenv('USERPROFILE=' . $userProfile);
            putenv('LOCALAPPDATA=' . $localAppData);
            putenv('APPDATA=' . $roamingAppData);

            $_ENV['USERPROFILE'] = $userProfile;
            $_ENV['LOCALAPPDATA'] = $localAppData;
            $_ENV['APPDATA'] = $roamingAppData;

            $_SERVER['USERPROFILE'] = $userProfile;
            $_SERVER['LOCALAPPDATA'] = $localAppData;
            $_SERVER['APPDATA'] = $roamingAppData;
        }
    }

}