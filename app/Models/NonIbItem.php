<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NonIbItem extends Model
{
    protected $fillable = ['name', 'unit', 'usage_mode', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function balances(): HasMany
    {
        return $this->hasMany(NonIbStockBalance::class);
    }
}
