<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryExtension extends Model
{
    protected $fillable = [
        'delivery_id',
        'original_delivery_date',
        'previous_delivery_date',
        'new_delivery_date',
        'extension_reason',
        'approved_by',
        'approval_date',
    ];

    protected $casts = [
        'original_delivery_date' => 'date',
        'previous_delivery_date' => 'date',
        'new_delivery_date' => 'date',
        'approval_date' => 'date',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }
}
