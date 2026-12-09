<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPageSetting extends Model
{
    public const DEFAULT_TITLE = 'Pemantauan kebuntingan sapi di Gorontalo';

    public const DEFAULT_DESCRIPTION = 'Akses data inseminasi buatan, perkembangan kebuntingan, dan kelahiran pedet dalam satu layanan Dinas Peternakan dan Perkebunan Provinsi Gorontalo.';

    public const DEFAULT_BANNER = 'images/landing-peternakan-gorontalo.webp';

    public const BANNERS = [
        1 => [self::DEFAULT_BANNER, 'Ilustrasi sapi di padang rumput'],
        2 => ['images/landing-pemantauan-ternak.webp', 'Ilustrasi kawanan sapi merumput di peternakan'],
        3 => ['images/landing-kelahiran-pedet.webp', 'Ilustrasi pedet bersama induknya'],
    ];

    public const PUBLIC_PAGE_ID = 1;

    protected $fillable = ['title', 'description', 'announcement', 'hero_image', 'hero_alt'];

    protected function casts(): array
    {
        return ['hero_slides' => 'array'];
    }

    public function bannerUrl(): ?string
    {
        return $this->banners()[1]['custom_url'];
    }

    public function banners(): array
    {
        $banners = [];
        foreach (self::BANNERS as $slot => [$defaultImage, $defaultAlt]) {
            $path = $slot === 1 ? $this->hero_image : ($this->hero_slides[$slot]['path'] ?? null);
            $alt = $slot === 1 ? $this->hero_alt : ($this->hero_slides[$slot]['alt'] ?? null);
            $customUrl = $path ? route('landing.banner', ['filename' => basename($path)]) : null;
            $banners[$slot] = [
                'path' => $path,
                'custom_url' => $customUrl,
                'custom_alt' => $alt,
                'default_url' => asset($defaultImage),
                'url' => $customUrl ?? asset($defaultImage),
                'alt' => $path ? ($alt ?? '') : $defaultAlt,
            ];
        }

        return $banners;
    }
}
