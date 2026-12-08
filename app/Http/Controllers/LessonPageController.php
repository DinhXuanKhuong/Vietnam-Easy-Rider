<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\LessonService;
use App\Services\PublicLessons;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class LessonPageController
{
    public function preview(LessonService $lessonService, Locale $locale): Response
    {
        Gate::authorize('view', $lessonService);

        return $this->render($lessonService, $locale, preview: true);
    }

    public function show(Locale $locale, PublicLessons $lessons): ?Response
    {
        $lessonService = $lessons->published();
        if (! $lessonService || ! $lessonService->translation($locale)) {
            return null;
        }

        return $this->render($lessonService, $locale, preview: false);
    }

    private function render(LessonService $lessonService, Locale $locale, bool $preview): Response
    {
        $lessonService->loadMissing(['translations', 'cover.translations']);
        $translation = $lessonService->translation($locale);
        $alternate = $locale->alternate();

        return response()->view('site.lesson-detail', [
            'lesson' => $lessonService,
            'language' => $locale,
            'translation' => $translation,
            'preview' => $preview,
            'pageTitle' => $translation?->meta_title ?: ($translation?->title ?? __('lessons.untitled', locale: $locale->value)),
            'pageDescription' => $translation?->meta_description ?: __('lessons.intro', locale: $locale->value),
            'alternateUrl' => $preview
                ? URL::temporarySignedRoute('filament.admin.lessons.preview', now()->addMinutes(30), ['lessonService' => $lessonService, 'locale' => $alternate->value])
                : PublicLessons::url($alternate),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'public, no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
