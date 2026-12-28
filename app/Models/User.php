<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Traits\HasRoles;

/**
 * Model User (Pengguna Sistem SiTernak-OK)
 * Memiliki 3 Hak Akses (Role):
 * 1. 'admin'    : Hak akses administrasi (mengisi/kelola semua data sapi, peternak, operator, wilayah)
 * 2. 'operator' : Hak akses operator (menekan Ya/Tidak konfirmasi kebuntingan & melahirkan, serta data anak sapi)
 * 3. 'guest'    : Hak akses tamu (hanya melihat/pelihat data tanpa aksi modifikasi)
 */
class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    public const OPERATOR_SESSION_HOURS = 8;

    protected $attributes = ['is_active' => true];

    protected $fillable = [
        'name',
        'email',
        'password',
        'regency_id',
        'phone',
        'whatsapp_notifications_enabled',
        'whatsapp_opt_in_at',
        'last_login_at',
        'login_expires_at',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'whatsapp_notifications_enabled' => 'boolean',
            'whatsapp_opt_in_at' => 'datetime',
            'last_login_at' => 'datetime',
            'login_expires_at' => 'datetime',
        ];
    }

    public static function normalizeWhatsappPhone(?string $phone): ?string
    {
        $digits = preg_replace('/[\s().+-]/', '', $phone ?? '');
        if (str_starts_with($digits, '08')) {
            $digits = '62' . substr($digits, 1);
        }

        return preg_match('/^628[0-9]{7,12}$/D', $digits) ? $digits : null;
    }

    public function regency()
    {
        return $this->belongsTo(Regency::class);
    }

    /**
     * Memeriksa apakah user adalah Administrasi
     */
    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['admin_provinsi', 'admin_kabupaten_kota']);
    }

    /**
     * Memeriksa apakah user adalah Admin Provinsi (Super Admin yang melihat seluruh Kabupaten)
     */
    public function isAdminProvinsi(): bool
    {
        return $this->hasRole('admin_provinsi') && is_null($this->regency_id);
    }

    /**
     * Memeriksa apakah user adalah Admin Kabupaten/Kota (Terbatas pada regency_id tertentu)
     */
    public function isAdminKabupaten(): bool
    {
        return $this->hasRole('admin_kabupaten_kota') && !is_null($this->regency_id);
    }

    /**
     * Memeriksa apakah user adalah Admin Kota
     */
    public function isAdminKota(): bool
    {
        return $this->isAdminKabupaten() && $this->regency && str_contains(strtolower($this->regency->name), 'kota');
    }

    /**
     * Mengembalikan teks badge peran user
     */
    public function getRoleBadgeText(): string
    {
        if ($this->isAdminProvinsi()) {
            return $this->isOperator() ? 'Admin Provinsi + Inseminator' : 'Admin Provinsi';
        }
        if ($this->isAdminKabupaten()) {
            return $this->isOperator() ? 'Admin Kab/Kota + Inseminator' : 'Admin Kab/Kota';
        }
        if ($this->isOperator()) {
            return 'Inseminator';
        }
        if ($this->hasRole('kabid')) {
            return 'Kepala Bidang';
        }
        if ($this->hasRole('kepala_dinas')) {
            return 'Kepala Dinas';
        }
        return 'Tamu';
    }

    /**
     * Mengembalikan regency_id scope jika user adalah Admin Kabupaten/Kota
     */
    public function getScopeRegencyId(): ?int
    {
        return $this->isAdminKabupaten() ? (int) $this->regency_id : null;
    }

    

    /**
     * Memeriksa apakah user memiliki hak Operator (Operator atau Admin)
     */
    public function isOperator(): bool
    {
        return $this->hasRole('inseminator');
    }

    public function resolveInseminator(int|string|null $id): ?self
    {
        if ($this->isOperator() && !$this->isAdmin()) {
            return $this;
        }

        if ($id === null) {
            return null;
        }

        $query = self::role('inseminator')->where('is_active', true);
        if ($this->isAdminKabupaten()) {
            $query->where('regency_id', $this->regency_id);
        }

        return $query->find($id) ?? throw ValidationException::withMessages([
            'operator_id' => 'Inseminator tidak tersedia untuk akun ini.',
        ]);
    }

    public function roleName(): string
    {
        return match (true) {
            $this->isAdmin() => 'admin',
            $this->isOperator() => 'operator',
            default => 'guest',
        };
    }

    public function canOperate(): bool
    {
        return $this->hasAnyRole(['admin_provinsi', 'admin_kabupaten_kota', 'inseminator']);
    }

    /**
     * Memeriksa apakah user hanya Tamu (Pelihat)
     */
    public function isGuest(): bool
    {
        return !$this->canOperate();
    }

    /**
     * Mengembalikan timestamp kadaluarsa sesi 8 jam operator yang konsisten
     */
    public function getOperatorExpiresAtTimestamp(): ?int
    {
        if (!$this->isOperator()) {
            return null;
        }

        $sessionExp = session('operator_expires_at');
        $dbExp = $this->login_expires_at ? $this->login_expires_at->timestamp : null;

        if ($sessionExp && $dbExp) {
            return (int) $sessionExp;
        }

        return $sessionExp ? (int) $sessionExp : ($dbExp ? (int) $dbExp : null);
    }

    /**
     * Mengembalikan sisa detik waktu login operator (batas 8 jam)
     */
    public function getRemainingSessionSeconds(): ?int
    {
        if (!$this->isOperator()) {
            return null;
        }

        $expiresAtTimestamp = $this->getOperatorExpiresAtTimestamp();

        if (!$expiresAtTimestamp) {
            return self::OPERATOR_SESSION_HOURS * 3600;
        }

        $remaining = (int) ($expiresAtTimestamp - now()->timestamp);

        return max(0, min(self::OPERATOR_SESSION_HOURS * 3600, $remaining));
    }

    /**
     * Mengembalikan sisa waktu login operator dalam format HH:MM:SS untuk render langsung di Blade
     */
    public function getFormattedRemainingSession(): string
    {
        $seconds = $this->getRemainingSessionSeconds();
        if ($seconds === null) {
            return '08:00:00';
        }

        $h = str_pad((string) floor($seconds / 3600), 2, '0', STR_PAD_LEFT);
        $m = str_pad((string) floor(($seconds % 3600) / 60), 2, '0', STR_PAD_LEFT);
        $s = str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);

        return "{$h}:{$m}:{$s}";
    }
}
