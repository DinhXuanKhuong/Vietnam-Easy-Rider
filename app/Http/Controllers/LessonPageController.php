<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\LessonService;
use App\Services\PublicLessons;
use App\Services\PublicPages;
use App\Support\SeoHead;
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

        $seoHead = app(SeoHead::class);
        $pageTitle = $translation?->meta_title ?: ($translation?->title ?? __('lessons.untitled', locale: $locale->value));
        $pageDescription = $translation?->meta_description ?: __('lessons.intro', locale: $locale->value);
        $ogImage = $preview ? null : $seoHead->mediaAbsoluteUrl($lessonService->cover, 'media.lessons.show');
        $alternateTranslation = $lessonService->translation($alternate);

        $alternates = [];
        if (! $preview && $translation && $alternateTranslation) {
            $alternates[$locale->value] = PublicLessons::url($locale);
            $alternates[$alternate->value] = PublicLessons::url($alternate);
        }

        $schemas = [];
        if (! $preview && $translation) {
            $path = PublicLessons::url($locale);
            $schemas[] = $seoHead->breadcrumbSchema([
                ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($locale)],
                ['name' => $translation->title, 'url' => $path],
            ]);
            $schemas[] = $seoHead->serviceSchema($translation->title, $pageDescription, $path, $locale, $lessonService->price_vnd, $ogImage, $lessonService->price_usd);
        }

        $seo = $seoHead->build([
            'locale' => $locale,
            'title' => $pageTitle,
            'description' => $pageDescription,
            'canonicalPath' => ! $preview ? PublicLessons::url($locale) : null,
            'alternates' => $alternates,
            'indexable' => ! $preview,
            'preview' => $preview,
            'ogImage' => $ogImage,
            'schemas' => $schemas,
        ]);

        $response = response()->view('site.lesson-detail', [
            'currentSection' => 'lessons',
            'lesson' => $lessonService,
            'language' => $locale,
            'translation' => $translation,
            'preview' => $preview,
            'pageTitle' => $pageTitle,
            'pageDescription' => $pageDescription,
            'seo' => $seo,
            'alternateUrl' => $preview
                ? URL::temporarySignedRoute('filament.admin.lessons.preview', now()->addMinutes(30), ['lessonService' => $lessonService, 'locale' => $alternate->value])
                : PublicLessons::url($alternate),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'public, no-cache');

        return SeoHead::applyRobotsHeader($response, ! $preview);
    }
}
