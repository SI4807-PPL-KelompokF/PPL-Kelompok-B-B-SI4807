<?php

namespace App\Services;

class LandingContentService
{
    /**
     * Daftar slide foto fasilitas laboratorium dan gedung kampus pada Hero Section.
     */
    public function heroSlides(): array
    {
        return array_map(
            fn (array $slide): array => [
                'src' => asset($slide['path']),
                'alt' => $slide['alt'],
            ],
            config('landing.hero_slides', [])
        );
    }

    /**
     * Daftar tahapan Alur Standar Pengujian Sampel (5 tahap).
     */
    public function flowSteps(): array
    {
        return config('landing.flow_steps', []);
    }

    /**
     * Daftar katalog instrumen laboratorium lintas rumpun keilmuan.
     */
    public function catalogInstruments(): array
    {
        return array_map(
            function (array $item): array {
                $fallbackPath = $item['fallback_path'];
                unset($item['fallback_path']);
                $item['fallback'] = asset($fallbackPath);

                return $item;
            },
            config('landing.catalog_instruments', [])
        );
    }

    /**
     * Daftar Pertanyaan Umum (FAQ) pada halaman beranda.
     */
    public function faqs(): array
    {
        return config('landing.faqs', []);
    }

    /**
     * Daftar label instrumen pada pita berjalan (marquee ribbon) di bagian CTA.
     */
    public function ribbonInstruments(): array
    {
        return config('landing.ribbon_instruments', []);
    }
}
