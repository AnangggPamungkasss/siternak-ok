<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StrawProposal extends Model
{
    protected $fillable = ['regency_id', 'letter', 'letter_date', 'items', 'status', 'history'];

    protected $casts = ['items' => 'array', 'history' => 'array'];

    public function regency(): BelongsTo
    {
        return $this->belongsTo(Regency::class);
    }
}
