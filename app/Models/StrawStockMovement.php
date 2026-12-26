<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StrawStockMovement extends Model
{
    protected $fillable = [
        'movement_type',
        'source_reference',
        'from_owner_key',
        'from_label',
        'from_regency_id',
        'from_user_id',
        'to_owner_key',
        'to_label',
        'to_regency_id',
        'to_user_id',
        'bull_straw_id',
        'bull_straw_label',
        'breed',
        'quantity',
        'performed_by',
        'pregnancy_record_id',
        'notes',
        'damage_photo',
    ];

    public function bullStraw(): BelongsTo
    {
        return $this->belongsTo(BullStraw::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
