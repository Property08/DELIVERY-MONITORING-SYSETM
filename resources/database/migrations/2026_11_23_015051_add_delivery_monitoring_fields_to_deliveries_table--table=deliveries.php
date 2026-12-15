<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {

            $columns = [
                'control_no' => fn () => $table->string('control_no')->nullable(),
                'po_date' => fn () => $table->date('po_date')->nullable(),
                'office_division' => fn () => $table->string('office_division')->nullable(),
                'responsible_staff' => fn () => $table->string('responsible_staff')->nullable(),
                'classification' => fn () => $table->string('classification')->nullable(),
                'uacs_category' => fn () => $table->string('uacs_category')->nullable(),
                'ors_burs_no' => fn () => $table->string('ors_burs_no')->nullable(),
                'invoice_no' => fn () => $table->string('invoice_no')->nullable(),
                'invoice_date' => fn () => $table->date('invoice_date')->nullable(),
                'contract_amount' => fn () => $table->decimal('contract_amount', 15, 2)->nullable(),
                'conforme_date' => fn () => $table->date('conforme_date')->nullable(),
                'number_of_days' => fn () => $table->unsignedInteger('number_of_days')->nullable(),
                'count_as' => fn () => $table->string('count_as')->nullable(),
                'stage' => fn () => $table->string('stage')->default('Awaiting delivery'),
                'delivery_receipt_no' => fn () => $table->string('delivery_receipt_no')->nullable(),
                'date_delivered' => fn () => $table->date('date_delivered')->nullable(),
                'iar_no' => fn () => $table->string('iar_no')->nullable(),
                'iar_date' => fn () => $table->date('iar_date')->nullable(),
                'ris_no' => fn () => $table->string('ris_no')->nullable(),
                'ris_date' => fn () => $table->date('ris_date')->nullable(),
                'ics_no' => fn () => $table->string('ics_no')->nullable(),
                'par_no' => fn () => $table->string('par_no')->nullable(),
                'dv_no' => fn () => $table->string('dv_no')->nullable(),
                'date_released_for_payment' => fn () => $table->date('date_released_for_payment')->nullable(),
                'received_by' => fn () => $table->string('received_by')->nullable(),
            ];

            foreach ($columns as $column => $definition) {
                if (!Schema::hasColumn('deliveries', $column)) {
                    $definition();
                }
            }
        });
    }

    public function down(): void
    {
        // Keep existing delivery information safe.
    }
};