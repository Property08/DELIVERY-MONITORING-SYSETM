<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_extensions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('delivery_id')
                ->constrained('deliveries')
                ->cascadeOnDelete();

            // Original and extended delivery deadlines
            $table->date('original_delivery_date');
            $table->date('previous_delivery_date')->nullable();
            $table->date('new_delivery_date');

            // Extension details
            $table->text('extension_reason');
            $table->string('approved_by')->nullable();
            $table->date('approval_date')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_extensions');
    }
};
