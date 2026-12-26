<?php

namespace Database\Seeders;

use App\Models\Regency;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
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

            $key = self::normalizeName($name);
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

            $name = self::normalizeName($row[1] ?? '');
            if (isset($recipients[$name])) {
                $regencyKey = self::normalizeRegency($row[7] ?? '');
                if ($regencyKey !== '') {
                    $recipients[$name]['regencies'][$regencyKey] = true;
                }
            }
        }

        $regencies = Regency::query()->get()->keyBy(fn (Regency $regency) => self::normalizeRegency($regency->name));
        $existingUsers = User::query()->get();
        $existingByEmail = $existingUsers->keyBy(fn (User $user) => Str::lower($user->email));
        $plans = [];

        foreach ($recipients as $recipient) {
            $regencyKeys = array_keys($recipient['regencies']);
            $regency = count($regencyKeys) === 1 ? $regencies->get($regencyKeys[0]) : null;
            if (count($regencyKeys) === 1 && !$regency) {
                throw new RuntimeException("Kabupaten/kota tidak ditemukan untuk {$recipient['name']}.");
            }

            $nameParts = self::nameParts($recipient['name']);
            if (!$nameParts) {
                throw new RuntimeException("Nama inseminator tidak memiliki nama depan yang valid: {$recipient['name']}.");
            }

            $nameKey = self::normalizeName($recipient['name']);
            $legacyEmail = self::legacyEmail($recipient['name']);
            $legacyUser = $existingByEmail->get(Str::lower($legacyEmail));
            if ($legacyUser && self::normalizeName($legacyUser->name) !== $nameKey) {
                throw new RuntimeException("Email lama {$legacyEmail} sudah digunakan oleh pengguna lain.");
            }

            $sameNameUsers = $existingUsers->filter(
                fn (User $user) => self::normalizeName($user->name) === $nameKey
            );
            if ($sameNameUsers->count() > 1) {
                throw new RuntimeException("Ada lebih dari satu akun bernama {$recipient['name']}; perlu diperiksa manual.");
            }
            if ($legacyUser && $sameNameUsers->isNotEmpty() && $sameNameUsers->first()->id !== $legacyUser->id) {
                throw new RuntimeException("Nama {$recipient['name']} memiliki lebih dari satu akun; perlu diperiksa manual.");
            }
            $user = $legacyUser ?? $sameNameUsers->first();

            $plans[] = [
                'name' => $recipient['name'],
                'name_parts' => $nameParts,
                'regency' => $regency,
                'user' => $user,
            ];
        }

        usort($plans, fn (array $left, array $right) =>
            count($left['name_parts']) <=> count($right['name_parts'])
            ?: strcmp(self::normalizeName($left['name']), self::normalizeName($right['name']))
        );

        $usedLocalParts = [];
        foreach ($plans as &$plan) {
            $user = $plan['user'];
            $localPart = null;
            foreach ($plan['name_parts'] as $index => $_part) {
                $candidate = implode('', array_slice($plan['name_parts'], 0, $index + 1));
                $candidateEmail = $candidate.'@siternak.go.id';
                $existingOwner = $existingByEmail->get(Str::lower($candidateEmail));

                if (isset($usedLocalParts[$candidate])
                    || ($existingOwner && (!$user || $existingOwner->id !== $user->id))) {
                    continue;
                }

                $localPart = $candidate;
                break;
            }

            if ($localPart === null) {
                $base = implode('', $plan['name_parts']);
                for ($suffix = 2; ; $suffix++) {
                    $candidate = $base.$suffix;
                    $candidateEmail = $candidate.'@siternak.go.id';
                    $existingOwner = $existingByEmail->get(Str::lower($candidateEmail));
                    if (!isset($usedLocalParts[$candidate])
                        && (!$existingOwner || ($user && $existingOwner->id === $user->id))) {
                        $localPart = $candidate;
                        break;
                    }
                }
            }

            $plan['email'] = $localPart.'@siternak.go.id';
            $usedLocalParts[$localPart] = true;
        }
        unset($plan);

        DB::transaction(function () use ($plans) {
            foreach ($plans as $plan) {
                $user = $plan['user'];
                if (!$user) {
                    $user = User::create([
                        'name' => $plan['name'],
                        'email' => $plan['email'],
                        'password' => $plan['name_parts'][0].'123456',
                        'regency_id' => $plan['regency']?->id,
                        'is_active' => true,
                    ]);
                } else {
                    $attributes = ['email' => $plan['email']];
                    if (!$user->regency_id && $plan['regency']) {
                        $attributes['regency_id'] = $plan['regency']->id;
                    }
                    $user->update($attributes);
                }

                if (!$user->hasRole('inseminator')) {
                    $user->assignRole('inseminator');
                }
            }
        });
    }

    private static function nameParts(string $name): array
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        while ($parts && in_array(Str::lower(rtrim($parts[0], '.')), ['pak', 'bapak', 'bu', 'ibu', 'h', 'hj', 'dr', 'drs', 'ir'], true)) {
            array_shift($parts);
        }

        return array_values(array_filter(array_map(
            fn (string $part) => str_replace('-', '', Str::slug($part)),
            $parts
        )));
    }

    private static function normalizeName(string $name): string
    {
        return Str::lower(preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name));
    }

    private static function legacyEmail(string $name): string
    {
        return Str::slug($name, '.').'@siternak.go.id';
    }

    private static function normalizeRegency(?string $name): string
    {
        $name = Str::lower(Str::ascii(trim((string) $name)));
        $name = preg_replace('/^(kabupaten|kab\\.)\\s*/', '', $name);

        return trim($name);
    }
}
