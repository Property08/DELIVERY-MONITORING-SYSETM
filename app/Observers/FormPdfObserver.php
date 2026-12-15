<?php
namespace App\Observers;

use App\Services\FormPdfService;
use Illuminate\Database\Eloquent\Model;

/**
 * Kapag na-edit ang form (o na-delete), buburahin ang lumang naka-save na PDF
 * para hindi stale. Gagawa ulit ng bago pagbukas ulit sa Documents and Forms.
 */
class FormPdfObserver
{
    public function updating(Model $model): void
    {
        // Kapag ang service mismo ang nag-set ng generated_pdf_path, huwag galawin.
        if ($model->isDirty('generated_pdf_path')) {
            return;
        }

        if (!empty($model->getOriginal('generated_pdf_path'))) {
            app(FormPdfService::class)->forget($model);
            $model->generated_pdf_path = null;
        }
    }

    public function deleted(Model $model): void
    {
        app(FormPdfService::class)->forget($model);
    }
}