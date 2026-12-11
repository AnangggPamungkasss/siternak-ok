<?php

namespace Tests\Feature;

use App\Models\LandingPageSetting;
use App\Models\Regency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LandingPageSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_province_admin_can_publish_and_replace_the_public_banner(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create()->assignRole('admin_provinsi');
        $editor = route('settings.landing.edit');
        $save = route('settings.landing.update');
        $content = [
            'title' => 'Pemantauan Ternak Gorontalo',
            'description' => 'Ikuti perkembangan ternak dan pelayanan inseminasi buatan.',
            'announcement' => 'Jadwal pelayanan bulan ini tersedia.',
            'hero_alt' => 'Sapi di padang rumput',
        ];

        $this->actingAs($admin)->get($editor)->assertOk()->assertSee('Gambar banner');
        $this->put($save, $content + ['hero_image' => UploadedFile::fake()->image('banner.png', 1600, 900)])
            ->assertRedirect($editor);

        $settings = LandingPageSetting::firstOrFail();
        $firstImage = $settings->hero_image;
        $firstUrl = $settings->bannerUrl();
        Storage::disk('local')->assertExists($firstImage);

        $this->post(route('logout'));
        $this->get(route('home'))->assertOk()->assertSee($content['title'])
            ->assertSee($content['announcement'])->assertSee($content['hero_alt'])->assertSee($firstUrl);
        $this->get($firstUrl)->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->actingAs($admin)->put($save, $content + ['hero_image' => UploadedFile::fake()->image('replacement.png')])
            ->assertRedirect($editor);
        $settings->refresh();
        Storage::disk('local')->assertMissing($firstImage)->assertExists($settings->hero_image);
        $this->get($firstUrl)->assertNotFound();

        $this->put($save, $content + ['remove_image' => '1'])->assertRedirect($editor);
        Storage::disk('local')->assertMissing($settings->hero_image);
        $this->assertNull($settings->fresh()->bannerUrl());
    }

    public function test_only_province_admins_can_edit_and_non_image_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $editor = route('settings.landing.edit');
        $save = route('settings.landing.update');
        $this->get($editor)->assertRedirect(route('login'));

        $regency = Regency::create(['code' => '75.99', 'name' => 'Kabupaten Uji']);
        $regionalAdmin = User::factory()->create(['regency_id' => $regency->id])->assignRole('admin_kabupaten_kota');
        $this->actingAs($regionalAdmin)->get($editor)->assertForbidden();
        $this->put($save, ['title' => 'Judul sementara'])->assertForbidden();

        $this->flushSession();
        $provinceAdmin = User::factory()->create()->assignRole('admin_provinsi');
        $this->actingAs($provinceAdmin)->from($editor)->put($save, [
            'title' => 'Judul sementara',
            'description' => 'Deskripsi untuk pengujian.',
            'hero_image' => UploadedFile::fake()->createWithContent('dokumen.txt', 'Ini teks biasa.'),
        ])->assertSessionHasErrors('hero_image');
        $this->assertNull(LandingPageSetting::firstOrFail()->title);
    }

    public function test_additional_slides_can_be_published_and_restored_independently(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create()->assignRole('admin_provinsi');
        $save = route('settings.landing.update');
        $content = ['title' => 'Pemantauan Ternak', 'description' => 'Pantau pelayanan dan perkembangan ternak.'];

        $this->actingAs($admin)->put($save, $content + ['slides' => [
            2 => ['image' => UploadedFile::fake()->image('padang.png'), 'alt' => 'Padang peternakan'],
            3 => ['image' => UploadedFile::fake()->image('pedet.png'), 'alt' => 'Pedet dan induk'],
        ]])->assertRedirect(route('settings.landing.edit'));

        $settings = LandingPageSetting::firstOrFail();
        $second = $settings->banners()[2];
        $third = $settings->banners()[3];
        $this->get(route('home', ['preview' => 1]))->assertOk()->assertSee($second['url'])->assertSee($third['alt']);
        $this->get($second['url'])->assertOk();

        $this->put($save, $content + ['slides' => [2 => ['remove' => '1']]])
            ->assertRedirect(route('settings.landing.edit'));
        $this->get($second['url'])->assertNotFound();
        $this->get($third['url'])->assertOk();
        Storage::disk('local')->assertMissing($second['path'])->assertExists($third['path']);
        $this->assertNull($settings->fresh()->banners()[2]['custom_url']);
    }
}
