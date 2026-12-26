<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StrawStockBalance extends Model
{
    protected $fillable = [
        'owner_key',
        'location_type',
        'regency_id',
        'user_id',
        'bull_straw_id',
        'batch_key',
        'breed',
        'quantity',
    ];

    protected $casts = ['quantity' => 'integer'];

    public function bullStraw(): BelongsTo
    {
        return $this->belongsTo(BullStraw::class);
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
