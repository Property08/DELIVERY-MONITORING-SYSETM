<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Siguraduhing unique ang (type, year) para walang dobleng counter row
        $hasUnique = collect(DB::select(
            "SHOW INDEX FROM document_sequences WHERE Non_unique = 0 AND Key_name <> 'PRIMARY'"
        ))->isNotEmpty();

        if (! $hasUnique) {
            Schema::table('document_sequences', function (Blueprint $table) {
                $table->unique(['type', 'year']);
            });
        }

        // I-seed ang counter base sa existing na "YY-NNN" na IAR numbers (kung meron)
        $max = [];
        foreach (DB::table('inspection_acceptance_reports')->pluck('document_number') as $number) {
            if (preg_match('/^(\d{2})-(\d+)$/', $number, $m)) {
                $year = 2000 + (int) $m[1];
                $max[$year] = max($max[$year] ?? 0, (int) $m[2]);
            }
        }
        foreach ($max as $year => $last) {
            DB::table('document_sequences')->updateOrInsert(
                ['type' => 'iar', 'year' => $year],
                ['last_number' => $last]
            );
        }
    }

    public function down(): void
    {
        DB::table('document_sequences')->where('type', 'iar')->delete();
    }
};