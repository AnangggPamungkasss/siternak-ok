<?php

namespace Database\Seeders;

use App\Models\Regency;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;
use SplFileObject;

class InseminatorAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $recipients = [];
        $distribution = new SplFileObject(database_path('data/distribusi_straw_gorontalo_2026.csv'));
        $distribution->setCsvControl(',', '"', '');
        $distribution->fgetcsv();

        while (!$distribution->eof()) {
            $row = $distribution->fgetcsv();
            if ($row === [null] || $row === false) {
                continue;
            }

            [, , $regency, $name, $type] = $row;
            if (strtolower(trim($type)) !== 'perorangan' || trim($name) === '') {
                continue;
            }

            $key = Str::lower(trim($name));
            $recipients[$key] ??= ['name' => trim($name), 'regencies' => []];
            $regencyKey = self::normalizeRegency($regency);
            if ($regencyKey !== '') {
                $recipients[$key]['regencies'][$regencyKey] = true;
            }
        }

        $usage = new SplFileObject(database_path('data/penggunaan_straw_gorontalo_2026.csv'));
        $usage->setCsvControl(',', '"', '');
        $usage->fgetcsv();

        while (!$usage->eof()) {
            $row = $usage->fgetcsv();
            if ($row === [null] || $row === false) {
                continue;
            }

            $name = Str::lower(trim($row[1] ?? ''));
            if (isset($recipients[$name])) {
                $regencyKey = self::normalizeRegency($row[7] ?? '');
                if ($regencyKey !== '') {
                    $recipients[$name]['regencies'][$regencyKey] = true;
                }
            }
        }

        $regencies = Regency::query()->get()->keyBy(fn (Regency $regency) => self::normalizeRegency($regency->name));

        foreach ($recipients as $recipient) {
            $regencyKeys = array_keys($recipient['regencies']);
            $regency = count($regencyKeys) === 1 ? $regencies->get($regencyKeys[0]) : null;
            if (count($regencyKeys) === 1 && !$regency) {
                throw new RuntimeException("Kabupaten/kota tidak ditemukan untuk {$recipient['name']}.");
            }

            $email = Str::slug($recipient['name'], '.') . '@siternak.go.id';
            $user = User::query()->where('email', $email)->first();
            if ($user && Str::lower(trim($user->name)) !== Str::lower($recipient['name'])) {
                throw new RuntimeException("Email {$email} sudah digunakan oleh pengguna lain.");
            }

            if (!$user) {
                $firstName = self::firstName($recipient['name']);
                $user = User::create([
                    'name' => $recipient['name'],
                    'email' => $email,
                    'password' => $firstName . '123456',
                    'regency_id' => $regency?->id,
                    'is_active' => true,
                ]);
            } elseif (!$user->regency_id && $regency) {
                $user->update(['regency_id' => $regency->id]);
            }

            if (!$user->hasRole('inseminator')) {
                $user->assignRole('inseminator');
            }
        }
    }

    private static function firstName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        while ($parts && in_array(Str::lower(rtrim($parts[0], '.')), ['pak', 'bapak', 'bu', 'ibu', 'h', 'hj', 'dr', 'drs', 'ir'], true)) {
            array_shift($parts);
        }

        $firstName = Str::lower(Str::slug($parts[0] ?? ''));
        if ($firstName === '') {
            throw new RuntimeException("Nama inseminator tidak memiliki nama depan yang valid: {$name}.");
        }

        return $firstName;
    }

    private static function normalizeRegency(?string $name): string
    {
        $name = Str::lower(Str::ascii(trim((string) $name)));
        $name = preg_replace('/^(kabupaten|kab\\.)\\s*/', '', $name);

        return trim($name);
    }
}
