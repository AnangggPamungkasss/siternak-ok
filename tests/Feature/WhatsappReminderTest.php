<?php

namespace Tests\Feature;

use App\Models\Cow;
use App\Models\Farmer;
use App\Models\PregnancyRecord;
use App\Models\User;
use App\Services\PregnancyStageNotificationOutbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappReminderTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'http://127.0.0.1:8001/api/integrations/siternak/messages';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.provider' => 'gatewa',
            'services.whatsapp.endpoint' => self::ENDPOINT,
            'services.whatsapp.token' => 'test-gateway-token',
        ]);
        Http::preventStrayRequests();
    }

    public function test_cron_queues_whatsapp_once_and_dispatches_to_the_assigned_operator(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['status' => 'sent'])]);
        $record = $this->record(User::factory()->create([
            'phone' => '0800 0000 001',
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_at' => now(),
        ])->assignRole('inseminator'));
        $this->artisan('ternak:operator-session-cron')->assertSuccessful();
        $this->artisan('ternak:operator-session-cron')->assertSuccessful();
        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        $this->artisan('ternak:send-whatsapp')->assertSuccessful();

        $this->assertDatabaseHas('pregnancy_notification_deliveries', [
            'pregnancy_record_id' => $record->id, 'channel' => 'browser', 'status' => 'queued',
        ]);
        $this->assertDatabaseHas('pregnancy_notification_deliveries', [
            'pregnancy_record_id' => $record->id, 'channel' => 'whatsapp', 'status' => 'sent', 'attempts' => 1,
        ]);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) =>
            $request->hasHeader('Authorization', 'Bearer test-gateway-token')
            && $request['phone'] === '628000000001'
            && str_contains($request['message'], 'record=' . $record->id . '#confirmation-' . $record->id));
    }

    public function test_browser_poll_and_acknowledgement_keep_whatsapp_delivery_independent(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['status' => 'sent'])]);
        $operator = User::factory()->create([
            'phone' => '08000000001',
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_at' => now(),
        ])->assignRole('inseminator');
        $record = $this->record($operator);

        $response = $this->actingAs($operator)->getJson(route('notifications.poll'))->assertOk()
            ->assertJsonCount(1, 'pending_stage_notifications')
            ->assertJsonPath('pending_stage_notifications.0.payload.url', route('confirmations.index'));
        $browserEvent = $response->json('pending_stage_notifications.0.id');

        $this->postJson(route('notifications.stage.ack', $browserEvent))->assertOk();
        $this->getJson(route('notifications.poll'))->assertOk()->assertJsonCount(0, 'pending_stage_notifications');
        $this->assertDatabaseHas('pregnancy_notification_deliveries', [
            'pregnancy_record_id' => $record->id, 'channel' => 'whatsapp', 'status' => 'queued',
        ]);
        Http::assertNothingSent();

        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        Http::assertSentCount(1);
        $this->assertDatabaseHas('pregnancy_notification_deliveries', [
            'id' => $browserEvent, 'channel' => 'browser', 'status' => 'delivered',
        ]);
    }

    public function test_consent_is_required_and_checked_again_before_sending(): void
    {
        Http::fake();
        $operator = User::factory()->create(['phone' => '08000000001'])->assignRole('inseminator');
        $record = $this->record($operator);
        $outbox = app(PregnancyStageNotificationOutbox::class);

        $outbox->queueWhatsapp($record);
        $this->assertDatabaseMissing('pregnancy_notification_deliveries', ['channel' => 'whatsapp']);

        $this->actingAs($operator)->put(route('account.whatsapp.update'), ['enabled' => '1', 'phone' => '+62 800-0000-001'])
            ->assertRedirect(route('account.edit'))->assertSessionHasNoErrors();
        $this->assertNotNull($operator->fresh()->whatsapp_opt_in_at);
        $outbox->queueWhatsapp($record->fresh());
        $this->actingAs($operator)->put(route('account.whatsapp.update'), ['enabled' => '0'])
            ->assertRedirect(route('account.edit'));

        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        $this->assertDatabaseHas('pregnancy_notification_deliveries', ['channel' => 'whatsapp', 'status' => 'cancelled']);
        Http::assertNothingSent();
    }

    public function test_temporary_gateway_error_reuses_the_same_event_id(): void
    {
        Http::fake([self::ENDPOINT => Http::sequence()->push(['status' => 'unconfigured'], 503)->push(['status' => 'sent'])]);
        $record = $this->record(User::factory()->create([
            'phone' => '+628000000001',
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_at' => now(),
        ])->assignRole('inseminator'));
        app(PregnancyStageNotificationOutbox::class)->queueWhatsapp($record);

        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        $this->assertDatabaseHas('pregnancy_notification_deliveries', ['channel' => 'whatsapp', 'status' => 'queued', 'attempts' => 1]);
        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        Http::assertSentCount(1);

        DB::table('pregnancy_notification_deliveries')->where('channel', 'whatsapp')->update(['updated_at' => now()->subMinutes(2)]);
        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        Http::assertSentCount(1);
        $this->travel(1)->day();
        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        $this->assertDatabaseHas('pregnancy_notification_deliveries', ['channel' => 'whatsapp', 'status' => 'sent', 'attempts' => 2]);
        $requests = Http::recorded();
        $this->assertSame($requests[0][0]['event_id'], $requests[1][0]['event_id']);
    }

    public function test_daily_limit_defers_the_second_record_without_consuming_an_attempt(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['status' => 'sent'])]);
        $operator = User::factory()->create([
            'phone' => '08000000001',
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_at' => now(),
        ])->assignRole('inseminator');
        $outbox = app(PregnancyStageNotificationOutbox::class);
        $outbox->queueWhatsapp($this->record($operator));
        $second = $this->record($operator, 'IB-WA-UJI-2');
        $outbox->queueWhatsapp($second);

        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        Http::assertSentCount(1);
        $this->assertDatabaseHas('pregnancy_notification_deliveries', [
            'pregnancy_record_id' => $second->id, 'status' => 'queued', 'attempts' => 0,
        ]);
        $this->travel(1)->day();
        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        Http::assertSentCount(2);
    }

    public function test_manual_tests_bypass_the_daily_limit_without_enabling_automatic_messages(): void
    {
        config(['services.whatsapp.enabled' => false]);
        Http::fake([self::ENDPOINT => Http::response(['status' => 'sent'])]);
        $this->artisan('ternak:send-whatsapp --test=08000000001')->assertSuccessful();
        $this->artisan('ternak:send-whatsapp --test=628000000001')->assertSuccessful();
        $this->artisan('ternak:send-whatsapp --test=08000000002')->assertSuccessful();
        Http::assertSentCount(3);
        $this->assertDatabaseCount('whatsapp_daily_limits', 0);
    }

    public function test_gowa_check_does_not_use_the_daily_slot_and_send_uses_personal_payload(): void
    {
        config([
            'services.whatsapp.provider' => 'gowa',
            'services.whatsapp.gowa_endpoint' => 'https://gateway.test/',
            'services.whatsapp.gowa_device' => 'brmp',
            'services.whatsapp.gowa_token' => 'user:password',
        ]);
        Http::fake(['https://gateway.test/*' => Http::response(['code' => 'SUCCESS'])]);
        $this->artisan('ternak:send-whatsapp --check=08000000001')->assertSuccessful();
        $this->assertDatabaseCount('whatsapp_daily_limits', 0);
        $this->artisan('ternak:send-whatsapp --test=08000000001')->assertSuccessful();
        $this->artisan('ternak:send-whatsapp --test=628000000001')->assertSuccessful();
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) =>
            $request->url() === 'https://gateway.test/user/check'
            && $request->data() === ['phone' => '628000000001']);
        Http::assertSent(fn (Request $request) =>
            $request->url() === 'https://gateway.test/send/message'
            && $request->hasHeader('X-Device-Id', 'brmp')
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('user:password'))
            && $request['phone'] === '628000000001'
            && $request['type'] === '@s.whatsapp.net'
            && filled($request['message']) && count($request->data()) === 3);
    }

    public function test_number_check_supports_servers_requiring_get(): void
    {
        config([
            'services.whatsapp.provider' => 'gowa',
            'services.whatsapp.gowa_endpoint' => 'https://gateway.test',
            'services.whatsapp.gowa_device' => 'tes',
            'services.whatsapp.gowa_token' => 'test-token',
        ]);
        Http::fake(['https://gateway.test/user/check*' => Http::sequence()->push([], 405)->push([
            'code' => 'SUCCESS', 'results' => ['is_on_whatsapp' => true],
        ])]);
        $this->artisan('ternak:send-whatsapp --check=08000000001')
            ->expectsOutput('Nomor terdaftar di WhatsApp.')->assertSuccessful();
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === 'https://gateway.test/user/check?phone=628000000001');
    }

    public function test_direct_gateway_does_not_retry_an_uncertain_result(): void
    {
        config([
            'services.whatsapp.provider' => 'gowa',
            'services.whatsapp.gowa_endpoint' => 'https://gateway.test',
            'services.whatsapp.gowa_device' => 'brmp',
            'services.whatsapp.gowa_token' => 'test-token',
        ]);
        Http::fake(['https://gateway.test/*' => Http::sequence()->push([], 401)->push([], 503)]);
        $this->artisan('ternak:send-whatsapp --check=08000000001')->assertFailed();
        $record = $this->record(User::factory()->create([
            'phone' => '08000000001',
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_at' => now(),
        ])->assignRole('inseminator'));
        app(PregnancyStageNotificationOutbox::class)->queueWhatsapp($record);
        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        $this->travel(1)->day();
        $this->artisan('ternak:send-whatsapp')->assertSuccessful();
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-token'));
        $this->assertDatabaseHas('pregnancy_notification_deliveries', ['channel' => 'whatsapp', 'status' => 'unknown']);
    }

    private function record(User $operator, string $nik = 'IB-WA-UJI'): PregnancyRecord
    {
        $farmer = Farmer::create(['name' => 'Peternak uji']);
        $cow = Cow::create([
            'farmer_id' => $farmer->id,
            'name' => 'Sapi uji',
            'cow_nik' => $nik,
            'breed' => 'Bali',
            'current_status' => 'Pasca IB',
        ]);
        $today = today();

        return PregnancyRecord::create([
            'cow_id' => $cow->id,
            'operator_id' => $operator->id,
            'ib_ke' => 1,
            'insemination_date' => $today->copy()->subDays(90),
            'day30_date' => $today->copy()->subDays(60),
            'day90_date' => $today,
            'day245_date' => $today->copy()->addDays(155),
            'estimated_birth_date' => $today->copy()->addDays(190),
            'birth_window_end_date' => $today->copy()->addDays(240),
            'status' => 'Pasca IB',
        ]);
    }
}
