<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\LessonService;
use App\Support\PublicCache;

class PublicLessons
{
    public static function section(Locale $locale): string
    {
        return $locale === Locale::English ? 'riding-lessons' : 'day-lai-xe';
    }

    public static function url(Locale $locale): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::section($locale)], absolute: false).'/';
    }

    public function published(): ?LessonService
    {
        $cached = app(PublicCache::class)->remember(
            'lessons',
            'published',
            fn (): LessonService|false => LessonService::query()->published()
                ->with(['translations', 'cover.translations'])
                ->first() ?? false,
        );

        return $cached instanceof LessonService ? $cached : null;
    }

    public function invalidate(): void
    {
        app(PublicCache::class)->bump('lessons');
    }
}
