<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SiteSettings
{
    public const CACHE_KEY = 'site.settings';

    /** @var list<string> */
    public const ALLOWED_KEYS = [
        'brand',
        'contact',
        'cta',
        'hero',
        'footer',
        'currency',
    ];

    /** @return array<string, array<string, mixed>> */
    public static function defaults(): array
    {
        return [
            'brand' => [
                'site_name' => 'Vietnam Easy Rider',
                'tagline_en' => '',
                'tagline_vi' => '',
                'logo_media_id' => null,
            ],
            'contact' => [
                'phone' => '',
                'email' => '',
                'address_en' => '',
                'address_vi' => '',
                'whatsapp_url' => '',
                'zalo_url' => '',
                'instagram_url' => '',
                'facebook_url' => '',
            ],
            'cta' => [
                'primary_label_en' => '',
                'primary_label_vi' => '',
                'secondary_label_en' => '',
                'secondary_label_vi' => '',
                'booking_note_en' => '',
                'booking_note_vi' => '',
            ],
            'hero' => [
                'eyebrow_en' => '',
                'eyebrow_vi' => '',
                'headline_en' => '',
                'headline_vi' => '',
                'subheadline_en' => '',
                'subheadline_vi' => '',
                'image_media_id' => null,
            ],
            'footer' => [
                'about_en' => '',
                'about_vi' => '',
                'copyright_en' => '',
                'copyright_vi' => '',
            ],
            'currency' => [
                'show_usd_reference' => false,
                'vnd_per_usd' => null,
            ],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 30, fn (): array => $this->loadFromDatabase());
        } catch (Throwable $error) {
            report($error);

            return $this->loadFromDatabase();
        }
    }

    /** @return array<string, mixed> */
    public function group(string $key): array
    {
        return $this->all()[$key] ?? [];
    }

    /** @return list<int> */
    public function publicMediaIds(): array
    {
        $settings = $this->all();
        $ids = [];

        foreach ([
            $settings['brand']['logo_media_id'] ?? null,
            $settings['hero']['image_media_id'] ?? null,
        ] as $id) {
            if (is_int($id) && $id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    public function invalidate(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $error) {
            report($error);
        }

        app(SitemapGenerator::class)->invalidate();
    }

    /** @return array<string, array<string, mixed>> */
    private function loadFromDatabase(): array
    {
        $defaults = self::defaults();
        $stored = SiteSetting::query()
            ->whereIn('key', self::ALLOWED_KEYS)
            ->get()
            ->keyBy('key');

        $result = [];
        foreach (self::ALLOWED_KEYS as $group) {
            $groupDefaults = $defaults[$group];
            $raw = $stored->get($group)?->value;
            $filtered = is_array($raw) ? Arr::only($raw, array_keys($groupDefaults)) : [];
            $result[$group] = array_merge($groupDefaults, $filtered);
        }

        return $result;
    }
}
