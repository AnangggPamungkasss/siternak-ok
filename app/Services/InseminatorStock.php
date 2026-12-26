<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InseminatorStock
{
    public static function strawBreeds(array $breeds): array
    {
        return array_unique(array_merge($breeds, ['Angus', 'Red Angus', 'Brangus', 'Wagyu', 'Belgian Blue']));
    }

    public static function regency(User $user): string
    {
        return preg_replace('/^Kabupaten\s+/i', '', trim($user->regency?->name ?? ''));
    }

    public static function forUser(User $user)
    {
        $query = DB::table('inseminator_stocks');
        if (!$user->isAdminProvinsi()) {
            $regency = self::regency($user);
            $query->where('regency', $regency)->where('regency', '<>', '');
            if (!$user->isAdminKabupaten()) {
                $query->where('recipient_type', 'perorangan')
                    ->whereRaw('LOWER(recipient) = ?', [strtolower(trim($user->name))]);
            }
        }

        return $query;
    }

    // Kedua alur input IB memanggil ini di dalam transaksi yang juga menyimpan rekam IB.
    public static function reserve(?User $operator, ?string $breed): int
    {
        if (!$operator || !$operator->isOperator() || !self::regency($operator)) {
            throw ValidationException::withMessages(['use_personal_stock' => 'Pilih inseminator dengan wilayah penugasan.']);
        }
        $breed = match (strtolower(trim((string) $breed))) {
            'limosin', 'limousin' => 'limousin',
            'po (peranakan ongole)' => 'po',
            default => strtolower(trim((string) $breed)),
        };
        $stock = DB::table('inseminator_stocks')->where('report_year', 2026)
            ->where('regency', self::regency($operator))->where('recipient_type', 'perorangan')
            ->whereRaw('LOWER(recipient) = ?', [strtolower(trim($operator->name))])
            ->whereRaw('LOWER(breed) = ?', [$breed])->lockForUpdate()->first();
        if (!$stock || $stock->received <= $stock->historical_usage + $stock->new_usage) {
            throw ValidationException::withMessages(['use_personal_stock' => 'Saldo distribusi rumpun ini untuk inseminator yang dipilih tidak mencukupi.']);
        }

        DB::table('inseminator_stocks')->where('id', $stock->id)->increment('new_usage');

        return $stock->id;
    }
}
