<?php

namespace App\Services;

use App\Models\PregnancyRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Idempotent outbox for pregnancy-stage reminders. */
class PregnancyStageNotificationOutbox
{
    public function queueReminders(PregnancyRecord $record): void
    {
        $this->queueBrowser($record);
        $this->queueWhatsapp($record);
    }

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

        $this->queue($record, $stage['stage'], 'browser', $payload);
    }

    public function queueWhatsapp(PregnancyRecord $record): void
    {
        if (!config('services.whatsapp.enabled') || !in_array(config('services.whatsapp.provider'), ['gatewa', 'gowa'], true)) {
            return;
        }

        $operator = $record->operator;
        $phone = User::normalizeWhatsappPhone($operator?->phone);
        if (!$record->cow || !$phone || !$operator->is_active || !$operator->isOperator()
            || !$operator->whatsapp_notifications_enabled || !$operator->whatsapp_opt_in_at) {
            return;
        }

        $stage = $record->reminder_stage_info;
        $this->queue($record, $stage['stage'], 'whatsapp', [
            'event_id' => (string) Str::uuid(),
            'phone' => $phone,
            'message' => "SiTernak-OK · Pengingat {$stage['label']}\n"
                . "NIK sapi: {$record->cow->cow_nik} · IB ke-{$record->ib_ke}\n"
                . 'Buka dan catat hasil: ' . $this->confirmationUrl($record),
        ]);
    }

    private function confirmationUrl(PregnancyRecord $record): string
    {
        return route('confirmations.index', ['record' => $record->id]) . '#confirmation-' . $record->id;
    }

    private function queue(PregnancyRecord $record, int $stage, string $channel, array $payload): void
    {
        DB::table('pregnancy_notification_deliveries')->insertOrIgnore([
            'pregnancy_record_id' => $record->id,
            'recipient_id' => $record->operator_id,
            'stage' => $stage,
            'channel' => $channel,
            'status' => 'queued',
            'payload' => json_encode($payload),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
