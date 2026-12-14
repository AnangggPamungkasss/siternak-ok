<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\WorkspaceNavigation;
use Database\Seeders\MeetingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private const ENTRY = [
        'nama' => 'Peserta Uji',
        'nip' => '199001012015011001',
        'kabupaten' => 'Bone Bolango',
        'tanda_tangan' => '[[[10,20],[30,40]]]',
    ];

    private const MEETING = [
        'nama_kegiatan' => 'Rapat koordinasi',
        'tanggal' => '2026-12-14',
        'lokasi' => 'Aula',
        'dibuka' => true,
        'utama' => true,
    ];

    public function test_reseeding_preserves_the_link_and_admin_settings(): void
    {
        $original = DB::table('meetings')->sole();
        DB::table('meetings')->where('id', $original->id)->update(['dibuka' => false, 'lokasi' => 'Aula']);
        $this->seed(MeetingSeeder::class);
        $this->assertDatabaseCount('meetings', 1);
        $this->assertDatabaseHas('meetings', ['token' => $original->token, 'dibuka' => false, 'lokasi' => 'Aula']);

        DB::table('meetings')->where('id', $original->id)->update(['nama_kegiatan' => 'Rapat lain']);
        $this->seed(MeetingSeeder::class);
        $this->assertDatabaseHas('meetings', ['nama_kegiatan' => 'Rapat lain', 'utama' => true]);
        $this->assertDatabaseHas('meetings', ['nama_kegiatan' => $original->nama_kegiatan, 'utama' => null, 'dibuka' => false]);
    }

    public function test_default_meeting_and_late_signature_keep_the_original_event_date(): void
    {
        $this->withoutVite();
        $this->travelTo(now()->parse('2026-12-15 09:00'));
        $event = DB::table('meetings')->sole();
        $this->get('/kehadiran')->assertOk()->assertSee('SOSIALISASI APLIKASI SITERNAK');
        $entry = ['rapat' => $event->token] + self::ENTRY;
        $this->postJson('/kehadiran', $entry + ['tanggal' => '2000-01-01', 'nama_kegiatan' => 'Ubah'])
            ->assertCreated()->assertJson(['tanggal' => '2026-12-15']);
        $this->assertDatabaseHas('attendances', [
            'tanggal' => '2026-12-14', 'nama_kegiatan' => $event->nama_kegiatan,
            'nip' => self::ENTRY['nip'], 'created_at' => '2026-12-15 09:00:00',
        ]);
        $this->assertNotSame(self::ENTRY['tanda_tangan'], DB::table('attendances')->value('tanda_tangan'));
        $this->postJson('/kehadiran', $entry)->assertJsonValidationErrors('nip');
        $this->get('/kehadiran')->assertDontSee(self::ENTRY['nip']);
        $this->get('/kehadiran/rekap')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create()->assignRole('admin_provinsi'))
            ->get('/kehadiran/rekap?tanggal=2026-12-14')->assertOk()->assertSee(self::ENTRY['nip'])->assertSee(self::ENTRY['tanda_tangan']);
        $this->putJson('/rapat/'.$event->id, self::MEETING)->assertJsonValidationErrors('nama_kegiatan');
    }

    public function test_admin_can_change_default_share_filter_and_close_a_meeting(): void
    {
        $this->withoutVite();
        $original = DB::table('meetings')->sole();
        $this->postJson('/kehadiran', ['rapat' => $original->token] + self::ENTRY)->assertCreated();
        $this->get('/rapat')->assertRedirect(route('login'));
        $this->getJson('/kehadiran/rekap')->assertUnauthorized();
        $operator = User::factory()->create()->assignRole('inseminator');
        $this->actingAs($operator)->postJson('/rapat', self::MEETING)->assertForbidden();
        $this->getJson('/kehadiran/rekap')->assertForbidden();
        $this->assertArrayNotHasKey('Rapat', WorkspaceNavigation::forUser($operator)['links']);
        $admin = User::factory()->create()->assignRole('admin_provinsi');
        $this->actingAs($admin)->get('/rapat')->assertOk()->assertSee('Rapat');
        $this->assertSame(route('rapat.index'), WorkspaceNavigation::forUser($admin)['links']['Rapat']);
        $this->postJson('/rapat', self::MEETING)->assertNoContent();
        $this->postJson('/rapat', self::MEETING)->assertJsonValidationErrors('nama_kegiatan');
        $meeting = DB::table('meetings')->where('utama', true)->sole();
        $this->get('/kehadiran')->assertSee('Rapat koordinasi')->assertSee('Aula');
        $this->get('/kehadiran?rapat='.$original->token)->assertSee($original->nama_kegiatan);
        $this->get('/kehadiran?kegiatan=Rapat+koordinasi')->assertSee($meeting->token);
        $url = route('kehadiran.index', ['tanggal' => $meeting->tanggal, 'rapat' => $meeting->token]);
        $this->getJson($url)->assertOk()->assertExactJson(['rows' => []]);
        $this->get($url)->assertOk()->assertViewIs('reports.attendance')->assertSee('Belum ada peserta');
        $entry = ['rapat' => $meeting->token, 'nama' => 'Peserta kedua'] + self::ENTRY;
        $this->postJson('/kehadiran', $entry)->assertCreated();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.nama', 'Peserta kedua')
            ->assertJsonPath('rows.0.strokes', json_decode(self::ENTRY['tanda_tangan']))
            ->assertJsonMissingPath('rows.0.tanda_tangan')
            ->assertDontSee(self::ENTRY['nama']);
        $this->get($url)->assertOk()->assertViewIs('reports.attendance')
            ->assertSee('Lampiran Laporan Pertanggungjawaban')->assertSee('Rapat koordinasi')
            ->assertSee('Senin, 14 Desember 2026')->assertSee('Aula')->assertSee('1 orang')
            ->assertSee('Peserta kedua')->assertSee(self::ENTRY['nip'])->assertSee('Bone Bolango')
            ->assertSee('points="10,20 30,40"', false)->assertSee('Penanggung Jawab')
            ->assertDontSee($original->nama_kegiatan)->assertDontSee(self::ENTRY['nama']);
        $this->putJson('/rapat/'.$meeting->id, ['dibuka' => false] + self::MEETING)->assertNoContent();
        $this->get('/kehadiran')->assertViewHas('props', fn ($props) => $props['open'] === false);
        $this->postJson('/kehadiran', $entry)->assertJsonValidationErrors('rapat');
        $this->assertDatabaseCount('attendances', 2);
    }

    public function test_signature_date_and_time_can_be_toggled_independently_per_meeting(): void
    {
        $this->withoutVite();
        $this->travelTo(now()->parse('2026-12-15 09:34:00'));
        $original = DB::table('meetings')->sole();
        $this->postJson('/kehadiran', ['rapat' => $original->token] + self::ENTRY)->assertCreated();
        $this->actingAs(User::factory()->create()->assignRole('admin_provinsi'));
        $this->postJson('/rapat', self::MEETING)->assertNoContent();
        $meeting = DB::table('meetings')->where('utama', true)->sole();
        $this->postJson('/kehadiran', ['rapat' => $meeting->token] + self::ENTRY)->assertCreated();
        $daily = '/kehadiran/rekap?tanggal=2026-12-14';
        $report = $daily.'&rapat='.$meeting->token;
        foreach ([
            [false, false, ''],
            [true, false, '15/12/2026'],
            [false, true, '09:34 WITA'],
            [true, true, '15/12/2026 09:34 WITA'],
        ] as [$date, $time, $label]) {
            $this->putJson('/rapat/'.$meeting->id, self::MEETING + [
                'tampilkan_tanggal_ttd' => $date,
                'tampilkan_jam_ttd' => $time,
            ])->assertNoContent();
            $this->getJson($daily)->assertJsonPath('rows.0.waktu_ttd', '15/12/2026 09:34 WITA')
                ->assertJsonPath('rows.1.waktu_ttd', $label)->assertJsonMissingPath('rows.1.created_at');
            $this->getJson($report)->assertJsonPath('rows.0.waktu_ttd', $label);
            $print = $this->get($report)->assertOk()->assertSee('Senin, 14 Desember 2026')
                ->assertSee('points="10,20 30,40"', false);
            if ($label === '') {
                $print->assertDontSee('<time>', false);
            } else {
                $print->assertSee('<time>'.$label.'</time>', false);
            }
        }
    }

    public function test_invalid_signatures_and_nip_are_rejected(): void
    {
        $entry = ['rapat' => DB::table('meetings')->value('token')] + self::ENTRY;
        foreach (['[]', '[[[1,1],[1,1]]]', '[[[1,1],[901,2]]]', 'invalid'] as $signature) {
            $this->postJson('/kehadiran', ['tanda_tangan' => $signature] + $entry)
                ->assertJsonValidationErrors('tanda_tangan');
        }
        $this->postJson('/kehadiran', ['nip' => '123'] + $entry)->assertJsonValidationErrors('nip');
        $this->postJson('/kehadiran', self::ENTRY)->assertJsonValidationErrors('rapat');
        $this->assertDatabaseCount('attendances', 0);
    }
}
