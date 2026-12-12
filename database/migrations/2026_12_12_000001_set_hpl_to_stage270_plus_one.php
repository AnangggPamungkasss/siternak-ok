<?php

use Illuminate\Database\Migrations\Migration;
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
                        'estimated_birth_date' => 
                            \Illuminate\Support\Carbon::parse($record->day270_date)->addDay()->toDateString(),
                    ]);
            });

        DB::statement(<<<'SQL'
            UPDATE pregnancy_records
            SET estimated_birth_date = DATE_ADD(insemination_date, INTERVAL 271 DAY)
            WHERE day270_date IS NULL
              AND insemination_date IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        // Tetap pertahankan nilai HPL; perubahan ini merupakan koreksi rumus bisnis.
    }
};
