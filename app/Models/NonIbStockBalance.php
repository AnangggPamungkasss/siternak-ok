<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NonIbStockBalance extends Model
{
    protected $fillable = [
        'owner_key',
        'location_type',
        'regency_id',
        'user_id',
        'non_ib_item_id',
        'quantity',
    ];

    protected $casts = ['quantity' => 'decimal:3'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(NonIbItem::class, 'non_ib_item_id');
    }

    public function regency(): BelongsTo
    {
        return $this->belongsTo(Regency::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
