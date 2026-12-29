<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NonIbStockMovement extends Model
{
    protected $fillable = [
        'movement_type',
        'from_owner_key',
        'from_label',
        'from_regency_id',
        'from_user_id',
        'to_owner_key',
        'to_label',
        'to_regency_id',
        'to_user_id',
        'non_ib_item_id',
        'quantity',
        'performed_by',
        'pregnancy_record_id',
        'notes',
    ];

    protected $casts = ['quantity' => 'decimal:3'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(NonIbItem::class, 'non_ib_item_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
