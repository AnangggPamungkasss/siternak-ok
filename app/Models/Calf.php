<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Calf (Anak Sapi Hasil Kelahiran)
 * Mencatat jenis kelamin anak (Jantan/Betina), NIK anak, dan kondisi saat lahir
 */
class Calf extends Model
{
    use HasFactory;

    protected $fillable = [
        'pregnancy_record_id',
        'cow_id',
        'calf_nik',
        'name',
        'breed',
        'gender',
        'birth_date',
        'birth_weight',
        'condition',
        'notes',
        'is_promoted',
        'promoted_cow_id',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'birth_weight' => 'float',
        'is_promoted' => 'boolean',
    ];

    public function scopeForDirectory(Builder $query, ?User $user, array $filters): Builder
    {
        $isPureOperator = $user?->isOperator() && !$user->isAdmin();
        $isAdminKabupaten = $user?->isAdminKabupaten();
        $search = $filters['search'] ?? null;
        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;
        $breedFilter = $filters['breed'] ?? null;
        $genderFilter = ($filters['calf_gender'] ?? null) ?: ($filters['gender'] ?? null);
        $officerName = $filters['officer_name'] ?? null;
        $regencyId = $filters['regency_id'] ?? null;
        $districtId = $filters['district_id'] ?? null;
        $villageId = $filters['village_id'] ?? null;
        $nikStatus = $filters['nik_status'] ?? null;

        if ($isPureOperator) {
            $query->whereHas('pregnancyRecord', fn($q) => $q->where('operator_id', $user->id));
        }

        if ($isAdminKabupaten) {
            $query->whereHas('motherCow', fn($q) => $q->where('regency_id', $user->regency_id));
        } elseif ($regencyId) {
            $query->whereHas('motherCow', fn($q) => $q->where('regency_id', $regencyId));
        }

        if ($search) {
            $query->where(function ($q) use ($search, $user) {
                $q->where('calf_nik', 'LIKE', "%{$search}%")
                  ->orWhere('name', 'LIKE', "%{$search}%")
                  ->orWhere('breed', 'LIKE', "%{$search}%")
                  ->orWhereHas('motherCow', function ($mq) use ($search, $user) {
                      $mq->where('cow_nik', 'LIKE', "%{$search}%")
                         ->orWhere('name', 'LIKE', "%{$search}%")
                         ->orWhereHas('farmer', function ($fq) use ($search, $user) {
                             $fq->where('name', 'LIKE', "%{$search}%");
                             if ($user?->can('view-farmer-private-data')) {
                                 $fq->orWhere('nik', 'LIKE', "%{$search}%");
                             }
                         });
                  });
            });
        }

        if ($startDate) {
            $query->whereDate('birth_date', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('birth_date', '<=', $endDate);
        }

        if ($breedFilter) {
            $query->where('breed', $breedFilter);
        }

        if ($genderFilter) {
            $query->where('gender', $genderFilter);
        }

        if ($officerName) {
            $query->whereHas('pregnancyRecord', fn($q) => $q->where('officer_name', $officerName));
        }

        if ($districtId) {
            $query->whereHas('motherCow', fn($q) => $q->where('district_id', $districtId));
        }

        if ($villageId) {
            $query->whereHas('motherCow', fn($q) => $q->where('village_id', $villageId));
        }

        if ($nikStatus === 'without_nik') {
            $query->whereHas('motherCow.farmer', fn($q) => $q->whereNull('nik')->orWhere('nik', ''));
        } elseif ($nikStatus === 'with_nik') {
            $query->whereHas('motherCow.farmer', fn($q) => $q->whereNotNull('nik')->where('nik', '!=', ''));
        }

        return $query;
    }

    public function pregnancyRecord(): BelongsTo
    {
        return $this->belongsTo(PregnancyRecord::class);
    }

    public function cow(): BelongsTo
    {
        return $this->belongsTo(Cow::class, 'cow_id');
    }

    public function motherCow(): BelongsTo
    {
        return $this->belongsTo(Cow::class, 'cow_id');
    }

    public function getBirthStatusAttribute(): string
    {
        return match ($this->condition) {
            'Mati' => 'Mati',
            'Sehat', 'Cacat' => 'Hidup',
            default => 'Belum dicatat',
        };
    }

    public function promotedCow(): BelongsTo
    {
        return $this->belongsTo(Cow::class, 'promoted_cow_id');
    }
}
