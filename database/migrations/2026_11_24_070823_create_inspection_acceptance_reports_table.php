<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_acceptance_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('delivery_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('document_number');
            $table->date('document_date');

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
        Schema::dropIfExists('inspection_acceptance_reports');
    }
};
