<?php

namespace App\Support;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class LocalSnapshot
{
    // Parent tables must precede their children. No sessions, jobs, tokens or message queues.
    private const TABLES = [
        'regencies', 'districts', 'villages', 'users', 'farmers', 'bull_straws',
        'cows', 'pregnancy_records', 'calves', 'model_has_roles', 'model_has_permissions',
        'whatsapp_daily_limits', 'landing_page_settings', 'bull_straw_audits',
    ];

    private const PIVOTS = [
        'model_has_roles' => ['roles', 'role_id'],
        'model_has_permissions' => ['permissions', 'permission_id'],
    ];

    private function __construct(private readonly array $tables) {}

    public static function capture(): self
    {
        return DB::transaction(function () {
            $tables = [];
            foreach (self::TABLES as $table) {
                $rows = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
                foreach ($rows as &$row) {
                    if ($table === 'users') {
                        unset($row['remember_token'], $row['last_login_at'], $row['login_expires_at']);
                    }
                    if ($table === 'pregnancy_records') {
                        // Apply the HPL correction even when the source predates the migration.
                        $row['estimated_birth_date'] = $row['day270_date']
                            ? Carbon::parse($row['day270_date'])->addDay()->toDateString()
                            : Carbon::parse($row['insemination_date'])->addDays(271)->toDateString();
                    }
                }
                unset($row);
                $tables[$table] = $rows;
            }

            // The normal migrations create roles and permissions with server-specific IDs.
            foreach (self::PIVOTS as $table => [$lookup, $key]) {
                $names = DB::table($lookup)->where('guard_name', 'web')->pluck('name', 'id');
                foreach ($tables[$table] as &$row) {
                    $row[$key] = $names[$row[$key]] ?? throw new RuntimeException("Hak akses tidak dikenal di $table.");
                }
                unset($row);
            }

            return new self($tables);
        });
    }

    private static function cipher(string $key): Encrypter
    {
        $bytes = base64_decode(trim($key), true);
        if ($bytes === false || strlen($bytes) !== 32) {
            throw new RuntimeException('Format kunci paket salah.');
        }

        return new Encrypter($bytes, 'AES-256-CBC');
    }

    public function encrypt(string $key): string
    {
        return self::cipher($key)->encryptString(gzencode(json_encode($this->tables, JSON_THROW_ON_ERROR)));
    }

    public static function decrypt(string $payload, string $key): self
    {
        $json = gzdecode(self::cipher($key)->decryptString($payload));
        $tables = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        // Older snapshots predate the stock audit table.
        if (is_array($tables) && !array_key_exists('bull_straw_audits', $tables)) {
            $tables['bull_straw_audits'] = [];
        }
        if (array_keys($tables) !== self::TABLES || empty($tables['users'])) {
            throw new RuntimeException('Paket tidak lengkap atau tidak berisi akun.');
        }

        return new self($tables);
    }

    public function counts(): array
    {
        return array_map('count', $this->tables);
    }

    public static function checkDestination(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            if ($table === 'landing_page_settings') {
                $settings = DB::table($table)->get();
                if ($settings->isEmpty() || ($settings->count() === 1 && $settings->first()->id == 1
                    && ! collect($settings->first())->except('id')->contains(fn ($v) => $v !== null))) {
                    continue;
                }
            }
            if (DB::table($table)->exists()) {
                throw new RuntimeException("Tabel $table sudah berisi data. Pemindahan dibatalkan.");
            }
        }
    }

    public function install(): void
    {
        DB::transaction(function () {
            self::checkDestination();
            foreach ($this->tables as $table => $rows) {
                if (isset(self::PIVOTS[$table])) {
                    [$lookup, $key] = self::PIVOTS[$table];
                    $ids = DB::table($lookup)->where('guard_name', 'web')->pluck('id', 'name');
                    foreach ($rows as &$row) {
                        $row[$key] = $ids[$row[$key]] ?? throw new RuntimeException("Hak akses belum tersedia di $lookup.");
                    }
                    unset($row);
                }
                if ($table === 'landing_page_settings') {
                    foreach ($rows as $row) {
                        DB::table($table)->updateOrInsert(['id' => $row['id']], $row);
                    }
                    continue;
                }
                foreach (array_chunk($rows, 25) as $batch) {
                    DB::table($table)->insert($batch);
                }
                if (DB::table($table)->count() !== count($rows)) {
                    throw new RuntimeException("Jumlah baris $table tidak sesuai.");
                }
            }
        });
    }
}
