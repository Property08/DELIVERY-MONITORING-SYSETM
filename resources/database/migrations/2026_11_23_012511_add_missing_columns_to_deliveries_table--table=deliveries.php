<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {

            if (!Schema::hasColumn('deliveries', 'reference_no')) {
                $table->string('reference_no')->nullable();
            }

            if (!Schema::hasColumn('deliveries', 'po_number')) {
                $table->string('po_number')->nullable();
            }

            if (!Schema::hasColumn('deliveries', 'supplier_name')) {
                $table->string('supplier_name')->nullable();
            }

            if (!Schema::hasColumn('deliveries', 'delivery_date')) {
                $table->date('delivery_date')->nullable();
            }

            if (!Schema::hasColumn('deliveries', 'item_description')) {
                $table->text('item_description')->nullable();
            }

            if (!Schema::hasColumn('deliveries', 'quantity')) {
                $table->decimal('quantity', 12, 2)->default(0);
            }

            if (!Schema::hasColumn('deliveries', 'unit')) {
                $table->string('unit')->nullable();
            }

            if (!Schema::hasColumn('deliveries', 'status')) {
                $table->string('status')->default('Pending');
            }

            if (!Schema::hasColumn('deliveries', 'remarks')) {
                $table->text('remarks')->nullable();
            }

        });
    }

    public function down(): void
    {
        // No automatic column removal to protect existing records.
    }
};