<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pregnancy_records')
            ->whereNotNull('day270_date')
            ->orderBy('id')
            ->get(['id', 'day270_date'])
            ->each(function ($record): void {
                DB::table('pregnancy_records')
                    ->where('id', $record->id)
                    ->update([
                        'estimated_birth_date' => Carbon::parse($record->day270_date)->addDay()->toDateString(),
                    ]);
            });

        DB::table('pregnancy_records')
            ->whereNull('day270_date')
            ->whereNotNull('insemination_date')
            ->orderBy('id')
            ->get(['id', 'insemination_date'])
            ->each(function ($record): void {
                DB::table('pregnancy_records')
                    ->where('id', $record->id)
                    ->update([
                        'estimated_birth_date' => Carbon::parse($record->insemination_date)->addDays(271)->toDateString(),
                    ]);
            });
    }

    public function down(): void
    {
        // Tetap pertahankan nilai HPL; perubahan ini merupakan koreksi rumus bisnis.
    }
};
