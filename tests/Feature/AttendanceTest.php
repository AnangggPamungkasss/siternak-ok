<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private const ENTRY = [
        'nama_kegiatan' => 'Rapat koordinasi',
        'nama' => 'Peserta Uji',
        'nip' => '199001012015011001',
        'kabupaten' => 'Bone Bolango',
        'tanda_tangan' => '[[[10,20],[30,40]]]',
    ];

    public function test_daily_attendance_and_private_recap(): void
    {
        $this->withoutVite();
        $this->get('/kehadiran')->assertOk()->assertSee('attendance');
        $this->postJson('/kehadiran', self::ENTRY + ['tanggal' => '2000-01-01'])
            ->assertCreated()->assertJson(['tanggal' => today()->toDateString()]);
        $this->assertDatabaseHas('attendances', ['tanggal' => today()->toDateString(), 'nip' => self::ENTRY['nip']]);
        $this->assertNotSame(self::ENTRY['tanda_tangan'], DB::table('attendances')->value('tanda_tangan'));
        $this->postJson('/kehadiran', self::ENTRY)->assertJsonValidationErrors('nip');
        $this->postJson('/kehadiran', ['nama_kegiatan' => 'Rapat  koordinasi'] + self::ENTRY)->assertJsonValidationErrors('nip');
        $this->postJson('/kehadiran', ['nama_kegiatan' => 'Pelatihan'] + self::ENTRY)->assertCreated();
        $this->get('/kehadiran')->assertDontSee(self::ENTRY['nip']);
        $this->get('/kehadiran/rekap')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create()->assignRole('admin_provinsi'))
            ->get('/kehadiran/rekap')->assertOk()->assertSee(self::ENTRY['nip'])->assertSee(self::ENTRY['tanda_tangan'])
            ->assertSee('Rapat koordinasi')->assertSee('Pelatihan');
        $this->travel(1)->day();
        $this->get('/kehadiran/rekap')->assertDontSee(self::ENTRY['nip']);
        $this->postJson('/kehadiran', self::ENTRY)->assertCreated();
    }

    public function test_invalid_signatures_and_nip_are_rejected(): void
    {
        foreach (['[]', '[[[1,1],[1,1]]]', '[[[1,1],[901,2]]]', 'invalid'] as $signature) {
            $this->postJson('/kehadiran', ['tanda_tangan' => $signature] + self::ENTRY)
                ->assertJsonValidationErrors('tanda_tangan');
        }
        $this->postJson('/kehadiran', ['nip' => '123'] + self::ENTRY)->assertJsonValidationErrors('nip');
        $this->postJson('/kehadiran', ['nama_kegiatan' => ''] + self::ENTRY)->assertJsonValidationErrors('nama_kegiatan');
        $this->assertDatabaseCount('attendances', 0);
    }
}
