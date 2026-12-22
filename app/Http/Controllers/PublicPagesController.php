<?php

namespace App\Http\Controllers;

use App\Enums\FaqGroup;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Models\SiteSetting;
use App\Services\PublicArticles;
use App\Services\PublicPages;
use App\Services\PublicSearch;
use App\Services\PublicTours;
use App\Services\SiteSettings;
use App\Support\SearchText;
use App\Support\SeoHead;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicPagesController
{
    public function home(Locale $language, PublicPages $pages, SiteSettings $siteSettings): Response
    {
        $settings = $siteSettings->all();
        $data = $pages->homeData($language);
        $homePage = $data['homePage'];
        $locale = $language->value;
        $alternate = $language->alternate();

        $title = $homePage?->meta_title
            ?: ($homePage?->title ?: (($settings['hero']['headline_'.$locale] ?? null) ?: __('site.home.title')));
        $description = $homePage?->meta_description
            ?: ($homePage?->summary ?: (($settings['hero']['subheadline_'.$locale] ?? null) ?: __('site.home.description')));

        $seoHead = app(SeoHead::class);
        $seo = $seoHead->build([
            'locale' => $language,
            'title' => $title,
            'description' => $description,
            'canonicalPath' => PublicPages::homeUrl($language),
            'ogImage' => $seoHead->mediaAbsoluteUrl($data['heroMedia'], 'media.site.show') ?? PublicPages::HOME_HERO_IMAGE,
            'alternates' => [
                Locale::English->value => PublicPages::homeUrl(Locale::English),
                Locale::Vietnamese->value => PublicPages::homeUrl(Locale::Vietnamese),
            ],
            'indexable' => true,
            'schemas' => [
                $seoHead->organizationSchema($language),
                $seoHead->websiteSchema($language),
            ],
        ]);

        return $this->render('site.home', $language, $settings, $pages, [
            'currentSection' => 'home',
            'pageTitle' => $title,
            'pageDescription' => $description,
            'seo' => $seo,
            'alternateUrl' => PublicPages::homeUrl($alternate),
            'alternateHreflangUrl' => PublicPages::homeUrl($alternate),
            'destinationGuides' => app(PublicArticles::class)->destinationGuides($language),
            'destinationLinks' => app(PublicArticles::class)->destinationLinksByTour($language),
            ...$data,
        ]);
    }

    public function planner(Locale $language, PublicPages $pages, SiteSettings $siteSettings): Response
    {
        $title = __('planner.title');
        $description = __('planner.intro');
        $alternate = $language->alternate();

        return $this->render('site.tour-planner', $language, $siteSettings->all(), $pages, [
            'currentSection' => 'tours',
            'pageTitle' => $title,
            'pageDescription' => $description,
            'alternateUrl' => PublicTours::plannerUrl($alternate),
            'seo' => app(SeoHead::class)->build([
                'locale' => $language,
                'title' => $title,
                'description' => $description,
                'canonicalPath' => PublicTours::plannerUrl($language),
                'indexable' => false,
            ]),
        ], 'private, no-store');
    }

    public function about(Locale $language, PublicPages $pages, SiteSettings $siteSettings): ?Response
    {
        $translation = $pages->page($language, PageKey::About);
        if (! $translation) {
            return null;
        }

        return $this->renderStaticPage($language, PageKey::About, $translation, $pages, $siteSettings, 'about');
    }

    public function contact(Locale $language, array $contactContext, PublicPages $pages, SiteSettings $siteSettings): ?Response
    {
        $translation = $pages->page($language, PageKey::Contact);
        if (! $translation && ! SiteSetting::query()->where('key', 'contact')->exists()) {
            return null;
        }

        $settings = $siteSettings->all();
        $alternate = $language->alternate();
        $title = $translation?->meta_title ?: ($translation?->title ?: __('site.contact.title'));
        $description = $translation?->meta_description ?: ($translation?->summary ?: __('site.contact.description'));
        $seoHead = app(SeoHead::class);
        $seo = $seoHead->build([
            'locale' => $language,
            'title' => $title,
            'description' => $description,
            'canonicalPath' => PublicPages::pageUrl($language, PageKey::Contact),
            'alternates' => [
                Locale::English->value => PublicPages::pageUrl(Locale::English, PageKey::Contact),
                Locale::Vietnamese->value => PublicPages::pageUrl(Locale::Vietnamese, PageKey::Contact),
            ],
            'indexable' => true,
            'schemas' => [
                $seoHead->breadcrumbSchema([
                    ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($language)],
                    ['name' => $title, 'url' => PublicPages::pageUrl($language, PageKey::Contact)],
                ]),
            ],
        ]);

        return $this->render('site.contact', $language, $settings, $pages, [
            'currentSection' => 'contact',
            'pageTitle' => $title,
            'pageDescription' => $description,
            'seo' => $seo,
            'alternateUrl' => $contactContext['alternateContactUrl'],
            'alternateHreflangUrl' => PublicPages::pageUrl($alternate, PageKey::Contact),
            'translation' => $translation,
            ...$contactContext,
        ], 'private, no-store');
    }

    public function terms(Locale $language, PublicPages $pages, SiteSettings $siteSettings): Response
    {
        $translation = $pages->page($language, PageKey::Terms);

        return $this->renderStaticPage($language, PageKey::Terms, $translation, $pages, $siteSettings, 'terms');
    }

    public function privacy(Locale $language, PublicPages $pages, SiteSettings $siteSettings): Response
    {
        $translation = $pages->page($language, PageKey::Privacy);

        return $this->renderStaticPage($language, PageKey::Privacy, $translation, $pages, $siteSettings, 'privacy');
    }

    public function reviews(Locale $language, PublicPages $pages, SiteSettings $siteSettings): Response
    {
        $settings = $siteSettings->all();
        $alternate = $language->alternate();
        $results = $pages->reviews($language)->withPath(PublicPages::reviewsUrl($language));
        $seoHead = app(SeoHead::class);
        $title = __('site.reviews.title');
        $description = __('site.reviews.description');
        $seo = $seoHead->build([
            'locale' => $language,
            'title' => $title,
            'description' => $description,
            'canonicalPath' => PublicPages::reviewsUrl($language),
            'alternates' => [
                Locale::English->value => PublicPages::reviewsUrl(Locale::English),
                Locale::Vietnamese->value => PublicPages::reviewsUrl(Locale::Vietnamese),
            ],
            'indexable' => true,
            'page' => $results->currentPage(),
            'schemas' => [
                $seoHead->breadcrumbSchema([
                    ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($language)],
                    ['name' => $title, 'url' => PublicPages::reviewsUrl($language)],
                ]),
            ],
        ]);

        return $this->render('site.reviews', $language, $settings, $pages, [
            'currentSection' => 'reviews',
            'pageTitle' => $title,
            'pageDescription' => $description,
            'seo' => $seo,
            'alternateUrl' => PublicPages::reviewsUrl($alternate),
            'alternateHreflangUrl' => PublicPages::reviewsUrl($alternate),
            'results' => $results,
        ]);
    }

    public function faq(Request $request, Locale $language, PublicPages $pages, SiteSettings $siteSettings): Response
    {
        $settings = $siteSettings->all();
        $alternate = $language->alternate();
        $rawGroup = $request->query('group');
        $activeGroup = is_string($rawGroup) ? FaqGroup::tryFrom($rawGroup) : null;
        $seoHead = app(SeoHead::class);
        $title = __('site.faq.title');
        $description = __('site.faq.description');
        $seo = $seoHead->build([
            'locale' => $language,
            'title' => $title,
            'description' => $description,
            'canonicalPath' => PublicPages::faqUrl($language),
            'alternates' => $activeGroup === null ? [
                Locale::English->value => PublicPages::faqUrl(Locale::English),
                Locale::Vietnamese->value => PublicPages::faqUrl(Locale::Vietnamese),
            ] : [],
            'indexable' => $activeGroup === null,
            'schemas' => [
                $seoHead->breadcrumbSchema([
                    ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($language)],
                    ['name' => $title, 'url' => PublicPages::faqUrl($language)],
                ]),
            ],
        ]);

        return $this->render('site.faq', $language, $settings, $pages, [
            'currentSection' => 'faq',
            'pageTitle' => $title,
            'pageDescription' => $description,
            'seo' => $seo,
            'alternateUrl' => PublicPages::faqUrl($alternate, $activeGroup),
            'alternateHreflangUrl' => PublicPages::faqUrl($alternate),
            'activeGroup' => $activeGroup,
            'groups' => $pages->faqGroups($language),
            'items' => $pages->faqs($language, $activeGroup),
        ]);
    }

    public function search(Request $request, Locale $language, PublicPages $pages, PublicSearch $search, SiteSettings $siteSettings): Response
    {
        $settings = $siteSettings->all();
        $alternate = $language->alternate();
        $query = $search->normalizeQuery($request->query('q'));
        $type = $search->normalizeType($request->query('type'));
        $results = $search->search($language, $query, $type);
        $title = $query !== '' ? __('site.search.title_with_query', ['query' => $query]) : __('site.search.title');
        $description = __('site.search.description');
        $seo = app(SeoHead::class)->build([
            'locale' => $language,
            'title' => $title,
            'description' => $description,
            'canonicalPath' => PublicPages::searchUrl($language),
            'indexable' => false,
        ]);

        return $this->render('site.search', $language, $settings, $pages, [
            'currentSection' => 'search',
            'pageTitle' => $title,
            'pageDescription' => $description,
            'seo' => $seo,
            'alternateUrl' => PublicPages::searchUrl($alternate, $query !== '' ? $query : null, $type),
            'alternateHreflangUrl' => PublicPages::searchUrl($alternate),
            'query' => $query,
            'type' => $type,
            'groups' => $results['groups'],
            'total' => $results['total'],
            'suggestions' => $results['total'] === 0 && SearchText::normalize($query) !== '' ? $search->suggestions($language) : [],
        ], 'private, no-store');
    }

    private function renderStaticPage(
        Locale $language,
        PageKey $key,
        mixed $translation,
        PublicPages $pages,
        SiteSettings $siteSettings,
        string $section,
    ): Response {
        $settings = $siteSettings->all();
        $alternate = $language->alternate();
        $title = $translation?->meta_title ?: ($translation?->title ?: __('site.pages.'.$key->value.'.title'));
        $description = $translation?->meta_description ?: ($translation?->summary ?: __('site.pages.'.$key->value.'.description'));
        $seoHead = app(SeoHead::class);
        $seo = $seoHead->build([
            'locale' => $language,
            'title' => $title,
            'description' => $description,
            'canonicalPath' => PublicPages::pageUrl($language, $key),
            'alternates' => [
                Locale::English->value => PublicPages::pageUrl(Locale::English, $key),
                Locale::Vietnamese->value => PublicPages::pageUrl(Locale::Vietnamese, $key),
            ],
            'indexable' => true,
            'schemas' => [
                $seoHead->breadcrumbSchema([
                    ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($language)],
                    ['name' => $title, 'url' => PublicPages::pageUrl($language, $key)],
                ]),
            ],
        ]);

        return $this->render('site.page-detail', $language, $settings, $pages, [
            'currentSection' => $section,
            'pageKey' => $key,
            'translation' => $translation,
            'pageTitle' => $title,
            'pageDescription' => $description,
            'seo' => $seo,
            'alternateUrl' => PublicPages::pageUrl($alternate, $key),
            'alternateHreflangUrl' => PublicPages::pageUrl($alternate, $key),
        ]);
    }

    private function render(string $view, Locale $language, array $settings, PublicPages $pages, array $data, string $cacheControl = 'public, no-cache'): Response
    {
        $response = response()->view($view, [
            'language' => $language,
            'siteSettings' => $settings,
            'logoMedia' => $pages->siteMedia($settings['brand']['logo_media_id'] ?? null),
            ...$data,
        ])->header('Cache-Control', $cacheControl);

        $indexable = (bool) ($data['seo']['indexable'] ?? false);

        return SeoHead::applyRobotsHeader($response, $indexable);
    }
}
