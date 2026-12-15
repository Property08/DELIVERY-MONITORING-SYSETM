<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class InspectionAcceptanceReport extends Model
{
    protected $fillable = [
        'delivery_id',
        'document_number',
        'document_date',
        'original_name',
        'file_path',
        'remarks',
        'shared_data',
        'form_data',
    ];

    protected $casts = [
        'document_date' => 'date',
        'shared_data' => 'array',
        'form_data' => 'array',
    ];

    /**
     * Laging sinusunod ng IAR ang Control No. at IAR Date ng delivery.
     */
    protected static function booted(): void
    {
        static::saving(function (self $iar) {
            $delivery = Delivery::find($iar->delivery_id);

            if (!$delivery || !$delivery->hasControlNo()) {
                return;
            }

            $date = $delivery->iar_date ?? today();

            $iar->document_number = $delivery->control_no;
            $iar->document_date = $date;

            $formData = $iar->form_data ?? [];
            $formData['iar_no'] = $delivery->control_no;
            $formData['iar_date'] = $date->format('Y-m-d');
            $iar->form_data = $formData;
        });
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    /**
     * Gumawa ng susunod na IAR No. (hal. 26-001).
     * Dapat tawagin sa loob ng DB::transaction().
     */
    public static function generateNumber(?Carbon $date = null): string
    {
        $year = (int) ($date ?? now())->format('Y');

        DB::table('document_sequences')->insertOrIgnore([
            'type' => 'iar',
            'year' => $year,
            'last_number' => 0,
        ]);

        $row = DB::table('document_sequences')
            ->where('type', 'iar')
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        $next = $row->last_number + 1;

        DB::table('document_sequences')
            ->where('id', $row->id)
            ->update(['last_number' => $next]);

        return sprintf('%02d-%03d', $year % 100, $next); // 26-001
    }
}