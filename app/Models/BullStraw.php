<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BullStraw extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'kode_bull',
        'kode_batch',
        'bull_name',
        'breed',
        'producer',
        'stock',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'stock' => 'integer',
    ];

    public static function forInsemination(?User $user)
    {
        $query = self::query()->orderBy('breed')->orderBy('kode_bull');
        if (!$user?->isOperator() || $user->isAdmin()) {
            return $query->where('is_active', true)->where('stock', '>', 0)->get();
        }

        // A transferred batch remains usable after the last dose leaves the warehouse.
        $personal = StrawStockBalance::where('user_id', $user->id)
            ->whereNotNull('bull_straw_id')->where('quantity', '>', 0)
            ->pluck('quantity', 'bull_straw_id');

        return $query->whereIn('id', $personal->keys())->get()->each(function ($straw) use ($personal) {
            $straw->stock = $personal[$straw->id];
        });
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StrawStockBalance::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StrawStockMovement::class);
    }

    public function pregnancyRecords(): HasMany
    {
        return $this->hasMany(PregnancyRecord::class);
    }

    public function getEffectiveKodeBullAttribute(): string
    {
        return $this->kode_bull ?: ($this->code ?? '-');
    }

    public function getDisplayLabelAttribute(): string
    {
        $parts = array_filter([
            $this->breed,
            $this->effective_kode_bull,
            $this->kode_batch ? "Batch {$this->kode_batch}" : null,
            $this->bull_name ? "({$this->bull_name})" : null,
        ]);

        return implode(' • ', $parts);
    }
}
