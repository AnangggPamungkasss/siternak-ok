<?php

namespace App\Console\Commands;

use App\Models\PregnancyRecord;
use App\Models\User;
use App\Services\WhatsappDailyLimit;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use stdClass;

class SendWhatsappReminders extends Command
{
    private const MAX_ATTEMPTS = 3;

    protected $signature = 'ternak:send-whatsapp
        {--test= : Kirim sekali ke nomor uji tanpa batas harian}
        {--check= : Periksa nomor lewat GOWA tanpa mengirim pesan}';

    protected $description = 'Mengirim pengingat tahap kebuntingan melalui Gatewa';

    public function handle(WhatsappDailyLimit $limit): int
    {
        $test = $this->option('test');
        $check = $this->option('check');
        if ($test === null && $check === null && !config('services.whatsapp.enabled')) {
            return self::SUCCESS;
        }

        $provider = config('services.whatsapp.provider');
        $direct = $provider === 'gowa';
        $endpoint = rtrim(trim((string) config($direct ? 'services.whatsapp.gowa_endpoint' : 'services.whatsapp.endpoint')), '/');
        $token = trim((string) config($direct ? 'services.whatsapp.gowa_token' : 'services.whatsapp.token'));
        if ($direct && !trim((string) config('services.whatsapp.gowa_device'))) {
            $this->error('Isi GOWA_DEVICE dengan ID perangkat pengirim.');

            return self::FAILURE;
        }
        if (!in_array($provider, ['gatewa', 'gowa'], true) || $token === '' || !$this->validEndpoint($endpoint)) {
            $this->error('Konfigurasi endpoint atau token Gatewa belum lengkap.');

            return self::FAILURE;
        }

        if ($check !== null) {
            $phone = User::normalizeWhatsappPhone($check);
            if (!$direct || !$phone || $test !== null) {
                $this->error('Gunakan --check dengan nomor valid dan provider gowa tanpa --test.');

                return self::FAILURE;
            }

            [$status, $error] = $this->gowa($endpoint, $token, ['phone' => $phone], true);
            if ($status !== 'checked') {
                $this->error($error);

                return self::FAILURE;
            }
            $this->info($error ?? 'GOWA berhasil memproses pemeriksaan nomor. Tidak ada pesan dikirim.');

            return self::SUCCESS;
        }

        if ($test !== null) {
            $phone = User::normalizeWhatsappPhone($test);
            if (!$phone) {
                $this->error('Nomor WhatsApp tidak valid.');

                return self::FAILURE;
            }

            [$status, $error] = $this->send([
                'event_id' => (string) Str::uuid(),
                'phone' => $phone,
                'message' => 'SiTernak-OK · Ini pesan uji notifikasi WhatsApp. Tidak perlu dibalas.',
            ], $endpoint, $token, self::MAX_ATTEMPTS);
            if ($status !== 'sent') {
                $this->error($error);

                return self::FAILURE;
            }
            $this->info('Gatewa mengonfirmasi pesan uji terkirim.');

            return self::SUCCESS;
        }

        $retryBefore = now()->subMinute();
        $outbox = DB::table('pregnancy_notification_deliveries')->where('channel', 'whatsapp');
        (clone $outbox)->where('status', 'sending')->where('attempts', '>=', $direct ? 1 : self::MAX_ATTEMPTS)
            ->where('updated_at', '<=', $retryBefore)->update([
                'status' => 'unknown',
                'last_error' => 'Status pengiriman belum dapat dipastikan.',
                'updated_at' => now(),
            ]);

        $pending = (clone $outbox)->whereIn('status', $direct ? ['queued'] : ['queued', 'sending'])
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->where(fn ($query) => $query->where('attempts', 0)->orWhere('updated_at', '<=', $retryBefore))
            ->lazyById(100);

        foreach ($pending as $delivery) {
            $attempt = $delivery->attempts + 1;
            $payload = json_decode($delivery->payload ?? '', true);
            $invalid = $this->validateDelivery($delivery, $payload, $attempt);
            $row = (clone $outbox)->where('id', $delivery->id)
                ->where('status', $delivery->status)->where('attempts', $delivery->attempts);
            if ($invalid) {
                $row->update(['status' => $invalid[0], 'last_error' => $invalid[1], 'updated_at' => now()]);
                continue;
            }

            $claimed = DB::transaction(function () use ($row, $limit, $payload, $attempt) {
                if (!$row->lockForUpdate()->first() || !$limit->reserve($payload['phone'])) {
                    return false;
                }

                return $row->update(['status' => 'sending', 'attempts' => $attempt, 'updated_at' => now()]);
            });
            if ($claimed) {
                [$status, $error] = $this->send($payload, $endpoint, $token, $attempt);
                (clone $outbox)->where('id', $delivery->id)->where('status', 'sending')
                    ->where('attempts', $attempt)->update([
                        'status' => $status,
                        'last_error' => $error,
                        'delivered_at' => $status === 'sent' ? now() : null,
                        'updated_at' => now(),
                    ]);
            }
        }

        return self::SUCCESS;
    }

    private function validateDelivery(stdClass $delivery, ?array $payload, int $attempt): ?array
    {
        if (!isset($payload['event_id'], $payload['phone'], $payload['message'])) {
            return ['failed', 'Data pengingat tidak lengkap.'];
        }

        $record = PregnancyRecord::with('operator.roles')->dueForReminder()->find($delivery->pregnancy_record_id);
        $operator = $record?->operator;
        if (!$record || (int) $record->reminder_stage_info['stage'] !== (int) $delivery->stage
            || !$operator || (int) $operator->id !== (int) $delivery->recipient_id
            || !$operator->is_active || !$operator->isOperator() || !$operator->whatsapp_notifications_enabled
            || !$operator->whatsapp_opt_in_at
            || User::normalizeWhatsappPhone($operator->phone) !== $payload['phone']) {
            return $attempt === 1
                ? ['cancelled', 'Jadwal atau penerima pengingat sudah berubah.']
                : ['unknown', 'Jadwal atau penerima berubah setelah percobaan pengiriman.'];
        }

        return null;
    }

    private function send(array $payload, string $endpoint, string $token, int $attempt): array
    {
        if (config('services.whatsapp.provider') === 'gowa') {
            return $this->gowa($endpoint, $token, [
                'phone' => $payload['phone'],
                'message' => $payload['message'],
                'type' => '@s.whatsapp.net',
            ]);
        }

        try {
            $response = Http::acceptJson()->withToken($token)->withoutRedirecting()
                ->connectTimeout(3)->timeout(12)->post($endpoint, $payload);
        } catch (ConnectionException) {
            return $this->retry($attempt, 'Tidak dapat terhubung ke Gatewa.');
        }

        return match (true) {
            $response->successful() && $response->json('status') === 'sent' => ['sent', null],
            $response->json('status') === 'unknown' => ['unknown', 'Gatewa belum dapat memastikan hasil pengiriman.'],
            $response->json('status') === 'sending', $response->serverError(), $response->status() === 429
                => $this->retry($attempt, 'Gatewa belum memberikan hasil pengiriman.'),
            default => ['failed', 'Gatewa menolak permintaan atau responsnya tidak sesuai.'],
        };
    }

    private function gowa(string $endpoint, string $token, array $data, bool $check = false): array
    {
        $request = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(12)
            ->withHeaders(['X-Device-Id' => trim(config('services.whatsapp.gowa_device'))]);
        if (str_contains($token, ':')) {
            $request->withBasicAuth(...explode(':', $token, 2));
        } else {
            $request->withToken($token);
        }

        try {
            $response = $request->post($endpoint.($check ? '/user/check' : '/send/message'), $data);
            if ($check && $response->status() === 405) {
                $response = $request->get($endpoint.'/user/check', $data);
            }
        } catch (ConnectionException) {
            return ['unknown', 'Tidak ada konfirmasi dari GOWA.'];
        }

        if ($response->successful() && $response->json('code') === 'SUCCESS') {
            if ($check && is_bool($registered = $response->json('results.is_on_whatsapp'))) {
                return $registered ? ['checked', 'Nomor terdaftar di WhatsApp.'] : ['failed', 'Nomor tidak terdaftar di WhatsApp.'];
            }

            return [$check ? 'checked' : 'sent', null];
        }
        if ($response->json('code') === 'AUTHENTICATION_ERROR' && str_contains((string) $response->json('message'), 'reconnect')) {
            return ['failed', 'Sesi WhatsApp terputus. Sambungkan kembali perangkat di Gatewa.'];
        }
        if ($response->unauthorized()) {
            return ['failed', 'GOWA menolak autentikasi (HTTP 401). Periksa GOWA_TOKEN.'];
        }
        if ($response->json('code') === 'DEVICE_NOT_FOUND') {
            return ['failed', 'Perangkat tidak ditemukan. Cocokkan GOWA_DEVICE dengan ID perangkat di Gatewa.'];
        }

        return [$response->clientError() ? 'failed' : 'unknown', 'GOWA tidak mengonfirmasi permintaan (HTTP '.$response->status().').'];
    }

    private function retry(int $attempt, string $message): array
    {
        return [$attempt < self::MAX_ATTEMPTS ? 'queued' : 'unknown', $message];
    }

    private function validEndpoint(string $endpoint): bool
    {
        $url = parse_url($endpoint);
        if (!is_array($url) || empty($url['host']) || isset($url['user']) || isset($url['pass'])) {
            return false;
        }

        return ($url['scheme'] ?? null) === 'https'
            || (($url['scheme'] ?? null) === 'http'
                && in_array($url['host'], ['localhost', '127.0.0.1', '[::1]'], true));
    }
}
