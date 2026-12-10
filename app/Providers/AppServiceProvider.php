<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleCategoryTranslation;
use App\Models\ArticleTranslation;
use App\Models\Faq;
use App\Models\FaqTranslation;
use App\Models\LessonService;
use App\Models\LessonServiceTranslation;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Redirect;
use App\Models\Rental;
use App\Models\RentalTranslation;
use App\Models\Review;
use App\Models\ReviewTranslation;
use App\Models\SiteSetting;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourCategoryTranslation;
use App\Models\TourTranslation;
use App\Support\PublicCache;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn (): Password => Password::min(12));

        $map = [
            Tour::class => 'tours',
            TourTranslation::class => 'tours',
            TourCategory::class => 'tours',
            TourCategoryTranslation::class => 'tours',
            Rental::class => 'rentals',
            RentalTranslation::class => 'rentals',
            LessonService::class => 'lessons',
            LessonServiceTranslation::class => 'lessons',
            Article::class => 'articles',
            ArticleTranslation::class => 'articles',
            ArticleCategory::class => 'articles',
            ArticleCategoryTranslation::class => 'articles',
            Page::class => 'pages',
            PageTranslation::class => 'pages',
            Faq::class => 'faqs',
            FaqTranslation::class => 'faqs',
            Review::class => 'reviews',
            ReviewTranslation::class => 'reviews',
            SiteSetting::class => 'settings',
            Redirect::class => 'redirects',
        ];

        foreach ($map as $modelClass => $namespace) {
            $modelClass::saved(static fn () => app(PublicCache::class)->bumpAfterCommit($namespace));
            $modelClass::deleted(static fn () => app(PublicCache::class)->bumpAfterCommit($namespace));
        }
    }
}
