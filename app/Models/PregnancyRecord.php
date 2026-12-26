<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class PregnancyRecord extends Model
{
    use HasFactory;

    public const ACTIVE_PREGNANCY_STATUSES = [
        'Bunting (PKB 90 Hari)',
        'Siap Melahirkan (245 Hari)',
        'Fase Melahirkan',
    ];

    protected $fillable = [
        'cow_id',
        'operator_id',
        'ib_ke',
        'insemination_date',
        'semen_code',
        'bull_straw_id',
        'inseminator_stock_id',
        'straw_stock_movement_id',
        'straw_rumpun',
        'straw_kode_bull',
        'straw_kode_batch',
        'straw_producer',
        'is_custom_straw',
        'day30_date',
        'day90_date',
        'day180_date',
        'day245_date',
        'day270_date',
        'estimated_birth_date',
        'birth_window_end_date',
        'actual_birth_date',
        'status',
        'officer_name',
        'last_reminder_at',
        'confirmed_at',
        'is_auto_advanced',
        'notes',
    ];

    protected $casts = [
        'ib_ke' => 'integer',
        'is_custom_straw' => 'boolean',
        'insemination_date' => 'date',
        'day30_date' => 'date',
        'day90_date' => 'date',
        'day180_date' => 'date',
        'day245_date' => 'date',
        'day270_date' => 'date',
        'estimated_birth_date' => 'date',
        'birth_window_end_date' => 'date',
        'actual_birth_date' => 'date',
        'confirmed_at' => 'datetime',
        'last_reminder_at' => 'datetime',
        'is_auto_advanced' => 'boolean',
    ];

    public function getEstimatedBirthDateAttribute($value): ?Carbon
    {
        if ($this->day270_date) {
            return $this->day270_date->copy()->addDay();
        }

        if ($this->insemination_date) {
            return $this->insemination_date->copy()->addDays(271);
        }

        return $value ? Carbon::parse($value) : null;
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function cow(): BelongsTo
    {
        return $this->belongsTo(Cow::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function bullStraw(): BelongsTo
    {
        return $this->belongsTo(BullStraw::class, 'bull_straw_id');
    }

    public function strawStockMovement(): BelongsTo
    {
        return $this->belongsTo(StrawStockMovement::class);
    }

    public function calves(): HasMany
    {
        return $this->hasMany(Calf::class);
    }

    public function calf(): HasOne
    {
        return $this->hasOne(Calf::class)->latestOfMany();
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER: UMUR KEBUNTINGAN & IDENTITAS PEJANTAN
    |--------------------------------------------------------------------------
    */

    public function getDaysSinceInseminationAttribute(): int
    {
        if (!$this->insemination_date) {
            return 0;
        }

        $refDate = $this->actual_birth_date ?? Carbon::today();

        return max(0, (int) $this->insemination_date->diffInDays($refDate, false));
    }

    public function getPregnancyAgeMonthsAttribute(): float
    {
        return round($this->days_since_insemination / 30, 1);
    }

    public function getPregnancyAgeLabelAttribute(): string
    {
        $days = $this->days_since_insemination;
        $months = intdiv($days, 30);
        $remDays = $days % 30;

        if ($months <= 0) {
            return "{$days} Hari";
        }

        return $remDays > 0 ? "{$months} Bulan {$remDays} Hari" : "{$months} Bulan";
    }

    public function getStrawIdentityLabelAttribute(): string
    {
        $rumpun = $this->straw_rumpun;
        $kodeBull = $this->straw_kode_bull ?: $this->semen_code;
        $kodeBatch = $this->straw_kode_batch;

        $parts = array_filter([
            $rumpun,
            $kodeBull ? "Bull: {$kodeBull}" : null,
            $kodeBatch ? "Batch: {$kodeBatch}" : null,
        ]);

        return !empty($parts) ? implode(' · ', $parts) : '-';
    }

    public function getTargetMonth9DateAttribute(): ?Carbon
    {
        if ($this->day270_date) {
            return $this->day270_date;
        }

        return $this->insemination_date
            ? $this->insemination_date->copy()->addDays(270)
            : $this->estimated_birth_date;
    }

    /*
    |--------------------------------------------------------------------------
    | SISA HARI MENUJU HPL
    |--------------------------------------------------------------------------
    */

    public function getDaysRemainingAttribute(): int
    {
        if (
            $this->actual_birth_date ||
            in_array($this->status, [
                'Melahirkan (Selesai)',
                'Gagal/Keguguran',
            ])
        ) {
            return 0;
        }

        if (!$this->estimated_birth_date) {
            return 0;
        }

        return (int) Carbon::today()
            ->diffInDays($this->estimated_birth_date, false);
    }

    /*
    |--------------------------------------------------------------------------
    | GOOGLE CALENDAR
    |--------------------------------------------------------------------------
    */

    public function getGoogleCalendarUrl(?string $milestoneType = null): string
    {
        $targetDate = match ($milestoneType) {
            '30day' => $this->day30_date,
            '90day' => $this->day90_date,
            '180day' => $this->day180_date,
            '270day', '245day' => $this->day270_date ?? $this->target_month9_date,
            'birth' => $this->estimated_birth_date,
            default => $this->estimated_birth_date,
        };

        if (!$targetDate) {
            return '#';
        }

        $titlePrefix = match ($milestoneType) {
            '30day', '90day' => 'Tahap 1 (Hari ke-90): Kontrol Kebuntingan',
            '180day' => 'Tahap 2 (Hari ke-180): Kontrol Kebuntingan',
            '270day', '245day', 'birth' => 'Tahap 3 (Hari ke-270): Konfirmasi Melahirkan Sapi',
            default => 'Reminder Kebuntingan Sapi',
        };

        $cowNik = $this->cow->cow_nik ?? 'Sapi';
        $cowName = $this->cow->name ?? 'Induk Sapi';
        $farmerName = $this->cow->farmer->name ?? '-';
        $farmerNik = $this->cow->farmer->nik ?? 'Tanpa NIK';

        $isCity = $this->cow->regency && str_contains(strtolower($this->cow->regency->name), 'kota');
        $unit = $isCity ? 'Kel. ' : 'Desa ';

        $location = trim(
            ($this->cow->regency->name ?? '') .
            ', Kec. ' .
            ($this->cow->district->name ?? '') .
            ', ' . $unit .
            ($this->cow->village->name ?? ''),
            ', '
        );

        $title = "[SiTernak-OK] {$titlePrefix} - {$cowName} ({$cowNik})";

        $farmerLine = (auth()->check() && !auth()->user()->isGuest())
            ? "Pemilik: {$farmerName} (NIK: {$farmerNik})\n"
            : "Pemilik: {$farmerName}\n";

        $details =
            "PEMANTAUAN KEBUNTINGAN SAPI - SiTernak-OK\n" .
            "NIK Sapi: {$cowNik} ({$cowName}) - IB ke-" . ($this->ib_ke ?? 1) . "\n" .
            $farmerLine .
            "Tanggal Inseminasi: " .
                ($this->insemination_date
                    ? $this->insemination_date->format('d/m/Y')
                    : '-') . "\n" .
            "Identitas Pejantan: {$this->straw_identity_label}\n" .
            "Inseminator: " . ($this->officer_name ?? '-') . "\n" .
            "Status: {$this->status_display_label}\n" .
            "Lokasi: {$location}";

        $dateFormatted = Carbon::parse($targetDate)->format('Ymd');

        $baseUrl = 'https://calendar.google.com/calendar/render';

        $params = [
            'action' => 'TEMPLATE',
            'text' => $title,
            'dates' => "{$dateFormatted}/{$dateFormatted}",
            'details' => $details,
            'location' => $location,
        ];

        return $baseUrl . '?' . http_build_query($params);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTO ADVANCE — KONTROL HARI 90/180/270 + MASA TENGGANG 7 HARI
    |--------------------------------------------------------------------------
    |
    | 1. Tahap 1 — Hari ke-90 (day90_date + 7 hari tanpa respons)
    |    -> Lanjut ke 'Bunting (PKB 90 Hari)'
    |
    | 2. Tahap 2 — Hari ke-180 (day180_date + 7 hari tanpa respons)
    |    -> Lanjut ke 'Siap Melahirkan (245 Hari)'
    |
    | 3. Tahap 3 — Hari ke-270 (day270_date + 7 hari tanpa respons)
    |    -> Masuk 'Fase Melahirkan' (menunggu konfirmasi kelahiran)
    |
    */

    public function checkAndAutoAdvance(): bool
    {
        if ($this->cow && $this->cow->isExited()) {
            return false;
        }

        if (in_array($this->status, [
            'Melahirkan (Selesai)',
            'Gagal/Keguguran',
        ])) {
            return false;
        }

        $today = Carbon::today();
        $changed = false;

        // Pastikan tanggal milestone tersedia untuk data lama
        $day90 = $this->day90_date
            ?? ($this->insemination_date ? $this->insemination_date->copy()->addDays(90) : null);
        $day180 = $this->day180_date
            ?? ($this->insemination_date ? $this->insemination_date->copy()->addDays(180) : null);
        $day270 = $this->day270_date
            ?? ($this->insemination_date ? $this->insemination_date->copy()->addDays(270) : null);

        // 1. TAHAP 1 (HARI KE-90): PASCA IB -> MENUNGGU KONTROL HARI KE-180
        if (
            in_array($this->status, ['Pasca IB', 'Estimasi 30 Hari']) &&
            $day90
        ) {
            $deadline = $day90->copy()->addDays(7);

            if ($today->greaterThanOrEqualTo($deadline)) {
                $this->update([
                    'status' => 'Bunting (PKB 90 Hari)',
                    'is_auto_advanced' => true,
                ]);

                $this->cow?->update([
                    'current_status' => 'Bunting',
                ]);

                $changed = true;
            }
        }

        // 2. TAHAP 2 (HARI KE-180): PKB -> MENUNGGU KONFIRMASI HARI KE-270
        if (
            $this->status === 'Bunting (PKB 90 Hari)' &&
            $day180
        ) {
            $deadline = $day180->copy()->addDays(7);

            if ($today->greaterThanOrEqualTo($deadline)) {
                $this->update([
                    'status' => 'Siap Melahirkan (245 Hari)',
                    'is_auto_advanced' => true,
                ]);

                $this->cow?->update([
                    'current_status' => 'Bunting',
                ]);

                $changed = true;
            }
        }

        // 3. TAHAP 3 (HARI KE-270): MASUK FASE KONFIRMASI KELAHIRAN
        if (
            $this->status === 'Siap Melahirkan (245 Hari)' &&
            $day270 &&
            $today->greaterThanOrEqualTo($day270->copy()->addDays(7))
        ) {
            $this->update([
                'status' => 'Fase Melahirkan',
                'is_auto_advanced' => true,
            ]);

            $this->cow?->update([
                'current_status' => 'Mendekati Melahirkan',
            ]);

            $changed = true;
        }

        return $changed;
    }

    /*
    |--------------------------------------------------------------------------
    | QUERY SCOPE: NOTIFIKASI 3 TAHAP (HARI 90, 180, 270)
    |--------------------------------------------------------------------------
    */

    public function scopeDueForReminder($query, ?Carbon $today = null)
    {
        $today = $today ?? Carbon::today();
        $sevenDaysAgo = $today->copy()->subDays(7);

        return $query
            ->whereNotIn('status', [
                'Melahirkan (Selesai)',
                'Gagal/Keguguran',
            ])
            ->whereHas('cow', fn($cowQuery) => $cowQuery->whereNotIn('current_status', Cow::EXIT_STATUSES))
            ->where(function ($q) use ($today, $sevenDaysAgo) {
                // Tahap 1: Hari ke-90, antrean dibuka saat milestone dan bertahan 7 hari.
                $q->where(function ($sub) use ($today, $sevenDaysAgo) {
                    $sub->whereIn('status', ['Pasca IB', 'Estimasi 30 Hari'])
                        ->whereDate('day90_date', '<=', $today)
                        ->whereDate('day90_date', '>=', $sevenDaysAgo);
                })
                // Tahap 2: Hari ke-180, masa respons 7 hari.
                ->orWhere(function ($sub) use ($today, $sevenDaysAgo) {
                    $sub->where('status', 'Bunting (PKB 90 Hari)')
                        ->whereDate('day180_date', '<=', $today)
                        ->whereDate('day180_date', '>=', $sevenDaysAgo);
                })
                // Tahap 3: Hari ke-270, lalu tetap menunggu konfirmasi kelahiran.
                ->orWhere(function ($sub) use ($today, $sevenDaysAgo) {
                    $sub->where(function ($due) use ($today, $sevenDaysAgo) {
                        $due->where('status', 'Siap Melahirkan (245 Hari)')
                            ->whereDate('day270_date', '<=', $today)
                            ->whereDate('day270_date', '>=', $sevenDaysAgo);
                    })->orWhere('status', 'Fase Melahirkan');
                });
            });
    }

    public function scopeInConfirmationQueue($query, Carbon $today)
    {
        $upcomingThrough = $today->copy()->addDays(7);

        return $query->where(function ($records) use ($today, $upcomingThrough) {
            $records->dueForReminder($today)->orWhere(function ($upcoming) use ($today, $upcomingThrough) {
                $upcoming->whereHas('cow', fn ($cow) => $cow->whereNotIn('current_status', Cow::EXIT_STATUSES))
                    ->where(function ($controls) use ($today, $upcomingThrough) {
                        foreach ([
                            'day90_date' => ['Pasca IB', 'Estimasi 30 Hari'],
                            'day180_date' => ['Bunting (PKB 90 Hari)'],
                            'day270_date' => ['Siap Melahirkan (245 Hari)'],
                        ] as $date => $statuses) {
                            $controls->orWhere(function ($stage) use ($date, $statuses, $today, $upcomingThrough) {
                                $stage->whereIn('status', $statuses)
                                    ->whereDate($date, '>', $today)
                                    ->whereDate($date, '<=', $upcomingThrough);
                            });
                        }
                    });
            });
        });
    }

    public function getReminderStageInfoAttribute(): array
    {
        if (in_array($this->status, ['Pasca IB', 'Estimasi 30 Hari'])) {
            return [
                'stage' => 1,
                'label' => 'Pasca IB',
                'target_date' => $this->day90_date,
                'question' => 'Apakah kebuntingan berlanjut atau gagal / minta kawin ulang?',
            ];
        }

        if ($this->status === 'Bunting (PKB 90 Hari)') {
            return [
                'stage' => 2,
                'label' => 'Kebuntingan',
                'target_date' => $this->day180_date,
                'question' => 'Apakah sapi masih bunting pada kontrol 180 hari?',
            ];
        }

        return [
            'stage' => 3,
            'label' => 'Melahirkan dan Pedet',
            'target_date' => $this->day270_date ?? $this->target_month9_date ?? $this->estimated_birth_date,
            'question' => 'Apakah sapi sudah melahirkan? Jika Ya, otomatis masuk Data Pedet & Kelahiran.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS LABEL & BADGE
    |--------------------------------------------------------------------------
    */

    public function getStatusDisplayLabelAttribute(): string
    {
        return match ($this->status) {
            'Pasca IB', 'Estimasi 30 Hari' => 'Pasca IB (Bulan ke-3 / 90 Hari)',
            'Bunting (3 Bulan)', 'Bunting (PKB 90 Hari)' => 'Kebuntingan (Bulan ke-6 / 180 Hari)',
            'Bunting (6 Bulan)', 'Siap Melahirkan (245 Hari)' => 'Kebuntingan (Bulan ke-9 / 270 Hari)',
            'Fase Melahirkan' => 'Melahirkan dan Pedet',
            'Melahirkan (Selesai)' => 'Melahirkan (Selesai)',
            'Gagal/Keguguran' => 'Tidak Bunting / Gagal (Siap IB Ulang)',
            default => $this->status,
        };
    }

    public function getStatusBadgeAttribute(): array
    {
        if ($this->status === 'Melahirkan (Selesai)') {
            return [
                'bg' => 'badge-purple',
                'label' => 'Melahirkan (Selesai)',
            ];
        }

        if ($this->status === 'Gagal/Keguguran') {
            return [
                'bg' => 'badge-danger',
                'label' => 'Tidak Bunting / Siap IB Ulang',
            ];
        }

        $today = Carbon::today();
        $days = $this->days_remaining;

        if (in_array($this->status, ['Pasca IB', 'Estimasi 30 Hari'])) {
            $daysTo30 = $this->day90_date ? $today->diffInDays($this->day90_date, false) : 90;

            if ($daysTo30 <= 0 && $daysTo30 >= -7) {
                return [
                    'bg' => 'badge-solid-amber',
                    'label' => 'Pasca IB: Perlu Konfirmasi',
                ];
            }

            return [
                'bg' => 'badge-info',
                'label' => 'Pasca IB (Bulan ke-3 / 90 Hr: ' . max(0, $daysTo30) . ' hr lagi)',
            ];
        }

        if ($this->status === 'Bunting (PKB 90 Hari)') {
            $daysTo90 = $this->day180_date ? $today->diffInDays($this->day180_date, false) : 180;

            if ($daysTo90 <= 0 && $daysTo90 >= -7) {
                return [
                    'bg' => 'badge-solid-emerald',
                    'label' => 'Kebuntingan: Perlu Konfirmasi',
                ];
            }

            return [
                'bg' => 'badge-success',
                'label' => 'Kebuntingan (Bulan ke-6 / 180 Hr · ' . $this->pregnancy_age_label . ')',
            ];
        }

        if ($this->status === 'Siap Melahirkan (245 Hari)') {
            $daysTo270 = $this->day270_date ? $today->diffInDays($this->day270_date, false) : 270 - $this->days_since_insemination;
            if ($daysTo270 <= 0 && $daysTo270 >= -7) {
                return [
                    'bg' => 'badge-solid-amber',
                    'label' => 'Melahirkan dan Pedet: Perlu Konfirmasi',
                ];
            }

            return [
                'bg' => 'badge-teal',
                'label' => 'Kebuntingan (Bulan ke-9 / 270 Hr · ' . $this->pregnancy_age_label . ')',
            ];
        }

        if ($this->status === 'Fase Melahirkan') {
            if ($this->estimated_birth_date && $today->greaterThan($this->estimated_birth_date)) {
                return [
                    'bg' => 'badge-danger',
                    'label' => 'Melahirkan dan Pedet (Lewat HPL): Wajib Konfirmasi',
                ];
            }

            return [
                'bg' => 'badge-solid-amber',
                'label' => 'Melahirkan dan Pedet: Konfirmasi Kelahiran',
            ];
        }

        return [
            'bg' => 'badge-neutral',
            'label' => $this->status,
        ];
    }
}
