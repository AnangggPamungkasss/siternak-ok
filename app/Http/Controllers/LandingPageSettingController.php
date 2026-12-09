<?php

namespace App\Http\Controllers;

use App\Models\LandingPageSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LandingPageSettingController extends Controller
{
    public function edit(Request $request)
    {
        abort_unless($request->user()->isAdminProvinsi(), 403);

        return view('settings.landing-page', [
            'settings' => LandingPageSetting::findOrFail(LandingPageSetting::PUBLIC_PAGE_ID),
        ]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->isAdminProvinsi(), 403);

        $imageRules = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', Rule::dimensions()->maxWidth(4000)->maxHeight(4000)];
        $rules = [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
            'announcement' => ['nullable', 'string', 'max:250'],
            'hero_alt' => ['nullable', 'string', 'max:160'],
            'hero_image' => $imageRules,
            'remove_image' => ['sometimes', 'accepted', 'prohibits:hero_image'],
            'slides' => ['sometimes', 'array:2,3'],
        ];
        foreach ([2, 3] as $slot) {
            $rules["slides.$slot"] = ['sometimes', 'array:image,alt,remove'];
            $rules["slides.$slot.image"] = $imageRules;
            $rules["slides.$slot.alt"] = ['nullable', 'string', 'max:160'];
            $rules["slides.$slot.remove"] = ['sometimes', 'accepted', "prohibits:slides.$slot.image"];
        }

        $validated = $request->validate($rules);

        $disk = Storage::disk('local');
        $newImages = [];

        try {
            foreach ([1 => 'hero_image', 2 => 'slides.2.image', 3 => 'slides.3.image'] as $slot => $field) {
                if (!$request->hasFile($field)) {
                    continue;
                }

                $path = $request->file($field)->store('landing-page', 'local');
                if (!$path) {
                    throw ValidationException::withMessages([$field => 'Gambar gagal disimpan. Coba unggah kembali.']);
                }
                $newImages[$slot] = $path;
            }

            $oldImages = DB::transaction(function () use ($validated, $newImages) {
                $settings = LandingPageSetting::query()->lockForUpdate()->findOrFail(LandingPageSetting::PUBLIC_PAGE_ID);
                $previous = $settings->banners();
                $settings->fill([
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'announcement' => $validated['announcement'] ?? null,
                    'hero_alt' => $validated['hero_alt'] ?? null,
                ]);

                if (isset($newImages[1]) || isset($validated['remove_image'])) {
                    $settings->hero_image = $newImages[1] ?? null;
                }

                $additionalSlides = $settings->hero_slides ?? [];
                foreach ($validated['slides'] ?? [] as $slot => $slide) {
                    $path = $newImages[$slot] ?? (isset($slide['remove']) ? null : $previous[$slot]['path']);
                    $alt = array_key_exists('alt', $slide) ? $slide['alt'] : $previous[$slot]['custom_alt'];
                    $additionalSlides[$slot] = ['path' => $path, 'alt' => $alt];
                }
                $settings->hero_slides = $additionalSlides;
                $settings->save();

                $currentPaths = array_column($settings->banners(), 'path');

                return array_values(array_diff(array_filter(array_column($previous, 'path')), $currentPaths));
            });
        } catch (\Throwable $exception) {
            if ($newImages) {
                $disk->delete(array_values($newImages));
            }

            throw $exception;
        }

        if ($oldImages) {
            $disk->delete($oldImages);
        }

        return redirect()->route('settings.landing.edit')->with('success', 'Landing page sudah diperbarui.');
    }

    public function banner(string $filename)
    {
        $path = 'landing-page/'.$filename;
        $settings = LandingPageSetting::findOrFail(LandingPageSetting::PUBLIC_PAGE_ID);
        abort_unless(in_array($path, array_column($settings->banners(), 'path'), true), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
