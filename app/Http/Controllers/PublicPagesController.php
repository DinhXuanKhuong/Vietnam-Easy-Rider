<?php

namespace App\Http\Controllers;

use App\Enums\FaqGroup;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Models\SiteSetting;
use App\Services\PublicPages;
use App\Services\PublicSearch;
use App\Services\SiteSettings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicPagesController
{
    public function home(Locale $language, PublicPages $pages, SiteSettings $siteSettings): ?Response
    {
        if (! $pages->hasLiveHomeContent()) {
            return null;
        }

        $settings = $siteSettings->all();
        $data = $pages->homeData($language);
        $homePage = $data['homePage'];
        $locale = $language->value;
        $alternate = $language->alternate();

        $title = $homePage?->meta_title
            ?: ($homePage?->title ?: (($settings['hero']['headline_'.$locale] ?? null) ?: __('site.home.title')));
        $description = $homePage?->meta_description
            ?: ($homePage?->summary ?: (($settings['hero']['subheadline_'.$locale] ?? null) ?: __('site.home.description')));

        return $this->render('site.home', $language, $settings, $pages, [
            'currentSection' => 'home',
            'pageTitle' => $title,
            'pageDescription' => $description,
            'alternateUrl' => PublicPages::homeUrl($alternate),
            'alternateHreflangUrl' => PublicPages::homeUrl($alternate),
            ...$data,
        ]);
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

        return $this->render('site.contact', $language, $settings, $pages, [
            'currentSection' => 'contact',
            'pageTitle' => $translation?->meta_title ?: ($translation?->title ?: __('site.contact.title')),
            'pageDescription' => $translation?->meta_description ?: ($translation?->summary ?: __('site.contact.description')),
            'alternateUrl' => $contactContext['alternateContactUrl'],
            'alternateHreflangUrl' => PublicPages::pageUrl($alternate, PageKey::Contact),
            'translation' => $translation,
            ...$contactContext,
        ]);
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

        return $this->render('site.reviews', $language, $settings, $pages, [
            'currentSection' => 'reviews',
            'pageTitle' => __('site.reviews.title'),
            'pageDescription' => __('site.reviews.description'),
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

        return $this->render('site.faq', $language, $settings, $pages, [
            'currentSection' => 'faq',
            'pageTitle' => __('site.faq.title'),
            'pageDescription' => __('site.faq.description'),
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

        return $this->render('site.search', $language, $settings, $pages, [
            'currentSection' => 'search',
            'pageTitle' => $query !== '' ? __('site.search.title_with_query', ['query' => $query]) : __('site.search.title'),
            'pageDescription' => __('site.search.description'),
            'alternateUrl' => PublicPages::searchUrl($alternate, $query !== '' ? $query : null, $type),
            'alternateHreflangUrl' => PublicPages::searchUrl($alternate),
            'query' => $query,
            'type' => $type,
            'groups' => $results['groups'],
            'total' => $results['total'],
        ]);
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

        return $this->render('site.page-detail', $language, $settings, $pages, [
            'currentSection' => $section,
            'pageKey' => $key,
            'translation' => $translation,
            'pageTitle' => $translation?->meta_title ?: ($translation?->title ?: __('site.pages.'.$key->value.'.title')),
            'pageDescription' => $translation?->meta_description ?: ($translation?->summary ?: __('site.pages.'.$key->value.'.description')),
            'alternateUrl' => PublicPages::pageUrl($alternate, $key),
            'alternateHreflangUrl' => PublicPages::pageUrl($alternate, $key),
        ]);
    }

    private function render(string $view, Locale $language, array $settings, PublicPages $pages, array $data): Response
    {
        return response()->view($view, [
            'language' => $language,
            'siteSettings' => $settings,
            'logoMedia' => $pages->siteMedia($settings['brand']['logo_media_id'] ?? null),
            ...$data,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
