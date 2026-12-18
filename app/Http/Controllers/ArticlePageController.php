<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\Article;
use App\Models\ArticlePublicSlug;
use App\Services\PublicArticles;
use App\Services\PublicPages;
use App\Support\SeoHead;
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

        $seoHead = app(SeoHead::class);
        $pageTitle = $translation?->meta_title ?: ($translation?->title ?? __('articles.untitled', locale: $locale->value));
        $pageDescription = $translation?->meta_description ?: ($translation?->excerpt ?? '');
        $ogImage = $preview ? null : $seoHead->mediaAbsoluteUrl($article->cover, 'media.articles.show');

        $alternates = [];
        if (! $preview && $translation && $alternateTranslation) {
            $alternates[$locale->value] = PublicArticles::url($locale, $translation->slug);
            $alternates[$alternate->value] = PublicArticles::url($alternate, $alternateTranslation->slug);
        }

        $schemas = [];
        if (! $preview && $translation) {
            $schemas[] = $seoHead->breadcrumbSchema([
                ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($locale)],
                ['name' => __('site.nav.blog', [], $locale->value), 'url' => PublicArticles::indexUrl($locale)],
                ['name' => $translation->title, 'url' => PublicArticles::url($locale, $translation->slug)],
            ]);
            $schemas[] = $seoHead->articleSchema($article, $translation, $locale, $ogImage);
        }

        $seo = $seoHead->build([
            'locale' => $locale,
            'title' => $pageTitle,
            'description' => $pageDescription,
            'canonicalPath' => (! $preview && $translation) ? PublicArticles::url($locale, $translation->slug) : null,
            'alternates' => $alternates,
            'indexable' => ! $preview,
            'preview' => $preview,
            'ogType' => 'article',
            'ogImage' => $ogImage,
            'schemas' => $schemas,
        ]);

        $view = $article->destination_key === null ? 'site.article-detail' : 'site.destination-guide';
        $response = response()->view($view, [
            'currentSection' => 'blog',
            'article' => $article,
            'language' => $locale,
            'translation' => $translation,
            'categoryTranslation' => $article->category?->translation($locale),
            'preview' => $preview,
            'pageTitle' => $pageTitle,
            'pageDescription' => $pageDescription,
            'seo' => $seo,
            'alternateUrl' => $preview
                ? URL::temporarySignedRoute('filament.admin.articles.preview', now()->addMinutes(30), ['article' => $article, 'locale' => $alternate->value])
                : ($alternateTranslation ? PublicArticles::url($alternate, $alternateTranslation->slug) : PublicArticles::indexUrl($alternate)),
            'relatedTours' => $preview ? collect() : $articles->relatedTours($article, $locale),
            'destinationLinks' => $preview || $article->destination_key !== null ? collect() : $articles->destinationLinksByTour($locale),
            'relatedRentals' => $preview ? collect() : $articles->relatedRentals($article, $locale),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'public, no-cache');

        return SeoHead::applyRobotsHeader($response, ! $preview);
    }
}
