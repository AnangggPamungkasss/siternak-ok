<?php

namespace App\Services;

use App\Models\PregnancyRecord;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent outbox for pregnancy-stage reminders. Future channels such as WhatsApp
 * can consume the same event keys without changing milestone detection.
 */
class PregnancyStageNotificationOutbox
{
    public function queueBrowser(PregnancyRecord $record): void
    {
        if (!$record->operator_id || !$record->cow) {
            return;
        }

        $stage = $record->reminder_stage_info;
        $payload = [
            'title' => $stage['label'] . ' · Perlu Tindak Lanjut · SiTernak-OK',
            'body' => ($record->cow->name ?? $record->cow->cow_nik) . ' (' . $record->cow->cow_nik . ') memasuki ' . $stage['label'],
            'url' => route('confirmations.index'),
        ];

        DB::table('pregnancy_notification_deliveries')->insertOrIgnore([
            'pregnancy_record_id' => $record->id,
            'recipient_id' => $record->operator_id,
            'stage' => $stage['stage'],
            'channel' => 'browser',
            'status' => 'queued',
            'payload' => json_encode($payload),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
