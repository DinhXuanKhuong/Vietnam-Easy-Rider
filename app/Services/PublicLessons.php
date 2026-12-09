<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\LessonService;
use Illuminate\Support\Facades\Cache;
use Throwable;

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
        $id = $this->publishedId();
        if (! $id) {
            return null;
        }

        return LessonService::query()->published()
            ->with(['translations', 'cover.translations'])
            ->find($id);
    }

    private function publishedId(): ?int
    {
        try {
            $id = Cache::remember('lessons.service.id', 30, fn (): int => (int) (LessonService::query()->published()->value('id') ?? 0));

            return $id > 0 ? $id : null;
        } catch (Throwable $error) {
            report($error);

            return LessonService::query()->published()->value('id');
        }
    }

    public function invalidate(): void
    {
        try {
            Cache::forget('lessons.service.id');
        } catch (Throwable $error) {
            report($error);
        }

        app(SitemapGenerator::class)->invalidate();
    }
}
