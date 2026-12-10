<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pregnancy_records', function (Blueprint $table) {
            $table->date('day180_date')->nullable()->after('day90_date');
        });

        Schema::table('cows', function (Blueprint $table) {
            $table->date('exit_date')->nullable()->after('current_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('whatsapp_notifications_enabled')->default(false)->after('phone');
            $table->timestamp('whatsapp_opt_in_at')->nullable()->after('whatsapp_notifications_enabled');
        });

        DB::table('pregnancy_records')->orderBy('id')->chunkById(500, function ($records) {
            foreach ($records as $record) {
                $ibDate = Carbon::parse($record->insemination_date);
                $daysSinceIb = max(0, (int) $ibDate->diffInDays(Carbon::today(), false));
                $updates = [
                    'day180_date' => $ibDate->copy()->addDays(180)->toDateString(),
                ];

                // Status lama Bunting/Siap Melahirkan berasal dari kontrol 30/90/245 hari.
                // Pindahkan ke fase baru terdekat; tanggal dan notes konfirmasi tetap utuh.
                if (in_array($record->status, ['Bunting (PKB 90 Hari)', 'Siap Melahirkan (245 Hari)'], true)) {
                    $updates['status'] = $daysSinceIb < 180
                        ? 'Pasca IB'
                        : 'Bunting (PKB 90 Hari)';
                }

                DB::table('pregnancy_records')
                    ->where('id', $record->id)
                    ->update($updates);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_notifications_enabled', 'whatsapp_opt_in_at']);
        });

        Schema::table('cows', function (Blueprint $table) {
            $table->dropColumn('exit_date');
        });

        Schema::table('pregnancy_records', function (Blueprint $table) {
            $table->dropColumn('day180_date');
        });
    }
};
