<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\Article;
use App\Models\ArticlePublicSlug;
use App\Services\PublicArticles;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ArticlePageController
{
    public function preview(Article $article, Locale $locale): Response
    {
        Gate::authorize('view', $article);

        return $this->render($article, $locale, preview: true);
    }

    public function show(Locale $locale, string $slug): ?Response
    {
        $match = ArticlePublicSlug::query()->where('locale', $locale->value)->where('slug', $slug)->first();
        if (! $match) {
            return null;
        }

        $article = $match->article()->published()->with('translations')->firstOrFail();
        $canonical = $article->translation($locale);
        abort_unless($canonical, 404);

        if ($canonical->slug !== $slug) {
            return redirect(PublicArticles::url($locale, $canonical->slug), 301)
                ->header('Cache-Control', 'no-store');
        }

        return $this->render($article, $locale, preview: false);
    }

    private function render(Article $article, Locale $locale, bool $preview): Response
    {
        $article->loadMissing(['translations', 'cover.translations', 'category.translations', 'author']);
        $translation = $article->translation($locale);
        $alternate = $locale->alternate();
        $alternateTranslation = $article->translation($alternate);
        $articles = app(PublicArticles::class);

        return response()->view('site.article-detail', [
            'article' => $article,
            'language' => $locale,
            'translation' => $translation,
            'categoryTranslation' => $article->category?->translation($locale),
            'preview' => $preview,
            'pageTitle' => $translation?->meta_title ?: ($translation?->title ?? __('articles.untitled', locale: $locale->value)),
            'pageDescription' => $translation?->meta_description ?: ($translation?->excerpt ?? ''),
            'alternateUrl' => $preview
                ? URL::temporarySignedRoute('filament.admin.articles.preview', now()->addMinutes(30), ['article' => $article, 'locale' => $alternate->value])
                : ($alternateTranslation ? PublicArticles::url($alternate, $alternateTranslation->slug) : PublicArticles::indexUrl($alternate)),
            'relatedTours' => $preview ? collect() : $articles->relatedTours($article, $locale),
            'relatedRentals' => $preview ? collect() : $articles->relatedRentals($article, $locale),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'public, no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
