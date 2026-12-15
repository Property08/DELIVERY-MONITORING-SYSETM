<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_acknowledgment_receipts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('delivery_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('document_number')->nullable();
            $table->date('document_date')->nullable();

            $table->string('original_name')->nullable();
            $table->string('file_path')->nullable();

            $table->text('remarks')->nullable();

            $table->json('shared_data')->nullable();
            $table->json('form_data')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_acknowledgment_receipts');
    }
};
