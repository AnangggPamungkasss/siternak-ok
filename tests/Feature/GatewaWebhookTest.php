<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GatewaWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/webhooks/gatewa?token=test-secret';

    private const MESSAGE = [
        'event' => 'messages.upsert',
        'device_id' => 'brmp',
        'datetime_wib' => '2026-12-12 10:00:00 WIB',
        'data' => [
            'remoteJid' => '6281234567890@s.whatsapp.net',
            'fromMe' => false,
            'id' => 'BAE531234567890',
            'pushName' => 'Budi Santoso',
            'message' => ['conversation' => 'Halo Admin, saya ingin bertanya.'],
            'messageType' => 'conversation',
            'timestamp' => 1698765432,
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.whatsapp.webhook_token' => 'test-secret']);
    }

    public function test_incoming_message_is_saved_once_per_device(): void
    {
        $this->postJson(self::URL, self::MESSAGE)->assertOk()->assertJson(['status' => 'received']);
        $this->postJson(self::URL, self::MESSAGE)->assertOk()->assertJson(['status' => 'duplicate']);
        $this->postJson(self::URL, ['device_id' => 'other'] + self::MESSAGE)->assertOk();
        $this->assertDatabaseCount('gatewa_events', 2);
        $this->assertDatabaseHas('gatewa_events', [
            'device_id' => 'brmp',
            'remote_jid' => self::MESSAGE['data']['remoteJid'],
            'push_name' => 'Budi Santoso',
            'body' => 'Halo Admin, saya ingin bertanya.',
        ]);
        $this->assertEquals(self::MESSAGE, json_decode(DB::table('gatewa_events')->value('payload'), true));
    }

    public function test_delivery_events_preserve_each_ack_level(): void
    {
        foreach ([
            ['message.sent', ['status' => 'SENT']],
            ['message.ack', ['ack' => 1, 'status' => 'SENT']],
            ['message.ack', ['ack' => 2, 'status' => 'DELIVERED']],
            ['message.ack', ['ack' => 3, 'status' => 'READ']],
            ['message.ack', ['ack' => 4, 'status' => 'PLAYED']],
            ['message.failed', ['error' => 'Number not registered on WhatsApp']],
        ] as [$event, $details]) {
            $payload = ['event' => $event, 'device_id' => 'brmp', 'data' => $details + [
                'id' => 'BAE531234567890',
                'clientMsgId' => 'order-12345',
                'remoteJid' => self::MESSAGE['data']['remoteJid'],
                'timestamp' => 1698765440,
            ]];
            $this->postJson(self::URL, $payload)->assertOk()->assertJson(['status' => 'received']);
            $this->postJson(self::URL, $payload)->assertOk()->assertJson(['status' => 'duplicate']);
            $this->assertDatabaseHas('gatewa_events', $details + ['event' => $event, 'client_msg_id' => 'order-12345']);
        }
        $this->assertDatabaseCount('gatewa_events', 6);
    }

    public function test_rejects_invalid_requests_and_ignores_own_messages(): void
    {
        $this->postJson('/api/webhooks/gatewa', self::MESSAGE)->assertUnauthorized();
        $this->postJson(self::URL.'-wrong', self::MESSAGE)->assertUnauthorized();
        $this->postJson(self::URL, ['data' => []] + self::MESSAGE)->assertUnprocessable();
        $this->postJson(self::URL, ['event' => 'message.ack'] + self::MESSAGE)->assertUnprocessable();
        $own = self::MESSAGE;
        $own['data']['fromMe'] = true;
        $this->postJson(self::URL, $own)->assertOk()->assertJson(['status' => 'ignored']);
        config(['services.whatsapp.webhook_token' => '']);
        $this->postJson(self::URL, self::MESSAGE)->assertUnauthorized();
        $this->assertDatabaseCount('gatewa_events', 0);
    }
}
