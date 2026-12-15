<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyAcknowledgmentReceipt extends Model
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

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }
}
