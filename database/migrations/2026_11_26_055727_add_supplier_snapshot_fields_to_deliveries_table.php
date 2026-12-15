<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->string('supplier_tin')->nullable();
            $table->text('supplier_address')->nullable();
            $table->string('supplier_contact_number')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn([
                'supplier_tin',
                'supplier_address',
                'supplier_contact_number',
            ]);
        });
    }
};