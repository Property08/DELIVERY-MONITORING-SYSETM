<?php

namespace App\Services;

use App\Models\Delivery;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Browsershot\Browsershot;

class FormPdfService
{
    /**
     * Return the saved PDF path.
     * Regenerate if the PDF is missing or invalid.
     */
    public function ensure(Delivery $delivery, Model $record, string $type): string
    {
        $disk = Storage::disk('public');

        if (
            !empty($record->generated_pdf_path)
            && $disk->exists($record->generated_pdf_path)
        ) {
            $existingPath = $disk->path($record->generated_pdf_path);

            if ($this->isValidPdf($existingPath)) {
                return $existingPath;
            }

            $disk->delete($record->generated_pdf_path);

            $record->forceFill([
                'generated_pdf_path' => null,
            ])->saveQuietly();
        }

        $pdf = $this->render($delivery, $record, $type);

        if (!$this->hasPdfSignature($pdf)) {
            throw new RuntimeException(
                'Browsershot did not return valid PDF data.'
            );
        }

        $number = Str::slug(
            (string) ($record->document_number ?: $record->id)
        );

        $number = $number !== '' ? $number : (string) $record->id;

        $relative = 'generated-forms/' . $type . '/' . $delivery->id . '/'
            . strtoupper($type) . '-' . $number . '-' . $record->id . '.pdf';

        if (!$disk->put($relative, $pdf)) {
            throw new RuntimeException(
                'Unable to save the generated PDF: ' . $relative
            );
        }

        $absolutePath = $disk->path($relative);

        if (!$this->isValidPdf($absolutePath)) {
            $disk->delete($relative);

            throw new RuntimeException(
                'Generated PDF failed validation: ' . $relative
            );
        }

        $record->forceFill([
            'generated_pdf_path' => $relative,
        ])->saveQuietly();

        return $absolutePath;
    }

    /**
 * Render the matching print Blade view and return PDF binary.
 */
public function render(Delivery $delivery, Model $record, string $type): string
{
    $this->prepareBrowserEnvironment();

    [$view, $data] = $this->viewFor($delivery, $record, $type);

    $html = view($view, $data)->render();

    // Remove scripts such as window.print().
    $html = preg_replace(
        '/<script\b[^>]*>.*?<\/script>/is',
        '',
        $html
    ) ?? $html;

    // Embed local logos.
    $html = $this->embedLogos($html);

    // Create a unique Chrome profile.
    $profileDir = rtrim(sys_get_temp_dir(), '\\/')
        . DIRECTORY_SEPARATOR
        . 'puppeteer-profile-'
        . Str::uuid();

    if (
        !mkdir($profileDir, 0755, true)
        && !is_dir($profileDir)
    ) {
        throw new RuntimeException(
            'Unable to create Chrome profile: ' . $profileDir
        );
    }

    // Save PDF inside this request's unique temporary directory.
    $temporaryPdf = $profileDir
        . DIRECTORY_SEPARATOR
        . 'generated.pdf';

    logger()->info('BROWSERSHOT PROFILE CHECK', [
        'profile' => $profileDir,
        'php_file' => __FILE__,
        'type' => $type,
    ]);

    try {
        $shot = Browsershot::html($html)
            ->userDataDir($profileDir)
            ->emulateMedia('print')
            ->format('A4')
            ->showBackground()
            ->setOption('preferCSSPageSize', true)
            ->margins(0, 0, 0, 0)
            ->noSandbox()
            ->timeout(120);

        // Chrome executable.
        $chrome = config('services.browsershot.chrome_path');

        if (!empty($chrome)) {
            $shot->setChromePath($chrome);
        }

        // Node executable.
        $node = config('services.browsershot.node_binary');

        if (!empty($node)) {
            $shot->setNodeBinary($node);
        }

        // NPM executable.
        $npm = config('services.browsershot.npm_binary');

        if (!empty($npm)) {
            $shot->setNpmBinary($npm);
        }

        logger()->info('BROWSERSHOT GENERATION STARTED', [
            'profile' => $profileDir,
            'type' => $type,
        ]);

        /*
         * IMPORTANT:
         * Use savePdf() instead of pdf().
         * This avoids the problematic base64 decoding path.
         */
        $shot->savePdf($temporaryPdf);

        if (!is_file($temporaryPdf)) {
            throw new RuntimeException(
                'Browsershot did not create the temporary PDF file.'
            );
        }

        $pdf = file_get_contents($temporaryPdf);

        if ($pdf === false || $pdf === '') {
            throw new RuntimeException(
                'Unable to read the generated temporary PDF.'
            );
        }

        logger()->info('BROWSERSHOT RAW PDF RESPONSE', [
            'length' => strlen($pdf),
            'first_bytes_hex' => bin2hex(substr($pdf, 0, 32)),
            'starts_with_pdf' => str_starts_with($pdf, '%PDF-'),
        ]);

        if (!$this->hasPdfSignature($pdf)) {
            throw new RuntimeException(
                'The temporary file does not contain a valid PDF signature.'
            );
        }

        logger()->info('BROWSERSHOT PDF GENERATED SUCCESSFULLY', [
            'profile' => $profileDir,
            'type' => $type,
            'size' => strlen($pdf),
            'temporary_pdf' => $temporaryPdf,
        ]);

        return $pdf;

    } catch (\Throwable $e) {

        logger()->error('BROWSERSHOT PDF GENERATION FAILED', [
            'profile' => $profileDir,
            'type' => $type,
            'file' => __FILE__,
            'error' => $e->getMessage(),
        ]);

        throw $e;

    } finally {

        // Clean up this request's temporary Chrome profile and PDF.
        if (is_dir($profileDir)) {
            try {
                File::deleteDirectory($profileDir);

                logger()->info('BROWSERSHOT PROFILE CLEANED', [
                    'profile' => $profileDir,
                ]);

            } catch (\Throwable $cleanupError) {

                logger()->warning(
                    'Unable to remove temporary Puppeteer profile.',
                    [
                        'profile' => $profileDir,
                        'error' => $cleanupError->getMessage(),
                    ]
                );
            }
        }
    }
}

    /**
     * Prepare Windows environment variables for PHP and Node.js.
     */
    private function prepareBrowserEnvironment(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return;
        }

        $userProfile = getenv('USERPROFILE')
            ?: ($_SERVER['USERPROFILE'] ?? '');

        if ($userProfile === '') {
            $homeDrive = getenv('HOMEDRIVE') ?: '';
            $homePath = getenv('HOMEPATH') ?: '';

            if ($homeDrive !== '' && $homePath !== '') {
                $userProfile = $homeDrive . $homePath;
            }
        }

        if ($userProfile === '') {
            throw new RuntimeException(
                'Windows USERPROFILE is not available to PHP.'
            );
        }

        // Determine a writable temporary directory.
        $tempDirectory = getenv('TEMP')
            ?: ($_SERVER['TEMP'] ?? '')
            ?: getenv('TMP')
            ?: ($_SERVER['TMP'] ?? '')
            ?: sys_get_temp_dir();

        if (
            $tempDirectory === ''
            || !is_dir($tempDirectory)
            || !is_writable($tempDirectory)
        ) {
            $tempDirectory = storage_path('app/browser-temp');

            if (
                !is_dir($tempDirectory)
                && !mkdir($tempDirectory, 0755, true)
                && !is_dir($tempDirectory)
            ) {
                throw new RuntimeException(
                    'Unable to create Puppeteer temporary directory: '
                    . $tempDirectory
                );
            }
        }

        if (!is_writable($tempDirectory)) {
            throw new RuntimeException(
                'Puppeteer temporary directory is not writable: '
                . $tempDirectory
            );
        }

        $systemRoot = getenv('SystemRoot')
            ?: getenv('windir')
            ?: 'C:\\Windows';

        $localAppData = getenv('LOCALAPPDATA')
            ?: $userProfile . '\\AppData\\Local';

        $roamingAppData = getenv('APPDATA')
            ?: $userProfile . '\\AppData\\Roaming';

        $homeDrive = getenv('HOMEDRIVE')
            ?: substr($userProfile, 0, 2);

        $homePath = getenv('HOMEPATH')
            ?: substr($userProfile, 2);

        // Add System32 to PATH so Node can locate taskkill.exe.
        $system32 = rtrim($systemRoot, '\\/')
            . DIRECTORY_SEPARATOR
            . 'System32';

        $currentPath = getenv('PATH')
            ?: getenv('Path')
            ?: '';

        $pathParts = array_filter(
            explode(PATH_SEPARATOR, $currentPath)
        );

        $hasSystem32 = false;

        foreach ($pathParts as $part) {
            if (
                strcasecmp(
                    rtrim($part, '\\/'),
                    $system32
                ) === 0
            ) {
                $hasSystem32 = true;
                break;
            }
        }

        if (!$hasSystem32) {
            $currentPath = $currentPath !== ''
                ? $currentPath . PATH_SEPARATOR . $system32
                : $system32;
        }

        $environment = [
            'TEMP' => $tempDirectory,
            'TMP' => $tempDirectory,
            'TMPDIR' => $tempDirectory,

            'USERPROFILE' => $userProfile,
            'HOME' => $userProfile,

            'HOMEDRIVE' => $homeDrive,
            'HOMEPATH' => $homePath,

            'LOCALAPPDATA' => $localAppData,
            'APPDATA' => $roamingAppData,

            'SystemRoot' => $systemRoot,
            'windir' => $systemRoot,

            'PATH' => $currentPath,
            'Path' => $currentPath,
        ];

        foreach ($environment as $key => $value) {
            if (!is_string($value) || $value === '') {
                continue;
            }

            putenv($key . '=' . $value);

            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    /**
     * Check PDF signature.
     */
    private function hasPdfSignature(string $content): bool
    {
        return str_starts_with($content, '%PDF-');
    }

    /**
     * Check if a saved file is a valid PDF.
     */
    private function isValidPdf(string $path): bool
    {
        if (
            !is_file($path)
            || !is_readable($path)
            || filesize($path) < 8
        ) {
            return false;
        }

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        try {
            return fread($handle, 5) === '%PDF-';
        } finally {
            fclose($handle);
        }
    }

    /**
     * Delete the generated PDF for a model.
     * Used by the model observer.
     */
    public function forget(Model $record): void
    {
        $path = $record->getOriginal('generated_pdf_path');

        if (!empty($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Resolve the print Blade view and its data.
     */
    private function viewFor(
        Delivery $delivery,
        Model $record,
        string $type
    ): array {
        return match ($type) {

            'nod' => [
                'deliveries.documents.print',
                [
                    'delivery' => $delivery,
                    'document' => $record,
                    'kind' => 'N',
                ],
            ],

            'rfi' => [
                'deliveries.documents.print',
                [
                    'delivery' => $delivery,
                    'document' => $record,
                    'kind' => 'R',
                ],
            ],

            'iar' => [
                'deliveries.iars.print',
                [
                    'delivery' => $delivery,
                    'iar' => $record,
                    'formData' => $record->form_data ?? [],
                ],
            ],

            'ris' => [
                'deliveries.riss.print',
                [
                    'delivery' => $delivery,
                    'ris' => $record,
                ],
            ],

            'ics' => [
                'deliveries.ics.print',
                [
                    'delivery' => $delivery,
                    'ics' => $record,
                ],
            ],

            'par' => [
                'deliveries.pars.print',
                [
                    'delivery' => $delivery,
                    'par' => $record,
                ],
            ],

            'dv' => [
                'deliveries.dvs.print',
                [
                    'delivery' => $delivery,
                    'dv' => $record,
                ],
            ],

            default => throw new RuntimeException(
                'Unknown form type: ' . $type
            ),
        };
    }

    /**
     * Embed local logos as data URIs.
     */
    private function embedLogos(string $html): string
    {
        $filenames = [
            '(PAGASA)_logo.png',
            'Bagong Pilipinas (LOGO).png',
        ];

        foreach ($filenames as $filename) {
            $path = public_path('images/' . $filename);

            if (!is_file($path)) {
                continue;
            }

            $imageContents = file_get_contents($path);

            if ($imageContents === false) {
                continue;
            }

            $mime = mime_content_type($path) ?: 'image/png';

            $dataUri = 'data:' . $mime . ';base64,'
                . base64_encode($imageContents);

            $urls = [
                asset('images/' . rawurlencode($filename)),
                asset('images/' . $filename),
            ];

            foreach ($urls as $url) {
                $html = str_replace($url, $dataUri, $html);
            }
        }

        return $html;
    }
}
