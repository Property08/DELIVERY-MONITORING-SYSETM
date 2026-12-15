<?php

namespace App\Providers;
use App\Observers\FormPdfObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
     public function boot(): void
    {
        foreach ([
            \App\Models\DeliveryNotice::class,
            \App\Models\InspectionRequest::class,
            \App\Models\InspectionAcceptanceReport::class,
            \App\Models\RequisitionIssueSlip::class,
            \App\Models\InventoryCustodianSlip::class,
            \App\Models\PropertyAcknowledgmentReceipt::class,
            \App\Models\DisbursementVoucher::class,
        ] as $model) {
            $model::observe(FormPdfObserver::class);
        }
    }
}
