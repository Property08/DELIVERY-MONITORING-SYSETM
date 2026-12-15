<?php

// Ilagay sa: database/migrations/

use App\Models\DeliveryNotice;
use App\Models\DisbursementVoucher;
use App\Models\InspectionAcceptanceReport;
use App\Models\InspectionRequest;
use App\Models\InventoryCustodianSlip;
use App\Models\PropertyAcknowledgmentReceipt;
use App\Models\RequisitionIssueSlip;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function tables(): array
    {
        return array_map(
            fn ($class) => (new $class)->getTable(),
            [
                DeliveryNotice::class,
                InspectionRequest::class,
                InspectionAcceptanceReport::class,
                RequisitionIssueSlip::class,
                InventoryCustodianSlip::class,
                PropertyAcknowledgmentReceipt::class,
                DisbursementVoucher::class,
            ]
        );
    }

    public function up(): void
    {
        foreach ($this->tables() as $table) {
            if (!Schema::hasColumn($table, 'generated_pdf_path')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('generated_pdf_path', 500)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables() as $table) {
            if (Schema::hasColumn($table, 'generated_pdf_path')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('generated_pdf_path');
                });
            }
        }
    }
};