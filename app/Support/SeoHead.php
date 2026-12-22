<?php

namespace App\Support;

use App\Enums\Locale;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Media;
use App\Models\Tour;
use App\Models\TourTranslation;
use App\Services\PublicArticles;
use App\Services\PublicPages;
use App\Services\PublicTours;
use App\Services\SiteSettings;
use Symfony\Component\HttpFoundation\Response;

class SeoHead
{
    public function __construct(private readonly SiteSettings $siteSettings) {}

    public static function absoluteUrl(string $pathOrUrl): string
    {
        if (str_starts_with($pathOrUrl, 'http://') || str_starts_with($pathOrUrl, 'https://')) {
            return $pathOrUrl;
        }

        $base = rtrim((string) config('app.url', 'http://localhost'), '/');
        $path = '/'.ltrim($pathOrUrl, '/');
        $pathLength = strcspn($path, '?#');
        // Match public/.htaccess, which redirects app paths ending in a slash.
        $canonicalPath = rtrim(substr($path, 0, $pathLength), '/') ?: '/';

        return $base.$canonicalPath.substr($path, $pathLength);
    }

    public static function applyRobotsHeader(Response $response, bool $indexable): Response
    {
        if (! $indexable || ! config('seo.allow_indexing')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } else {
            $response->headers->remove('X-Robots-Tag');
        }

        return $response;
    }

    /**
     * @param  array{
     *     locale: Locale,
     *     title: string,
     *     description?: ?string,
     *     canonicalPath?: ?string,
     *     alternates?: array<string, string>,
     *     indexable?: bool,
     *     preview?: bool,
     *     ogType?: string,
     *     ogImage?: ?string,
     *     schemas?: list<array<string, mixed>>,
     *     page?: int
     * }  $input
     * @return array<string, mixed>
     */
    public function build(array $input): array
    {
        /** @var Locale $locale */
        $locale = $input['locale'];
        $settings = $this->siteSettings->all();
        $brandName = ($settings['brand']['site_name'] ?? null) ?: 'Vietnam Easy Rider';

        $preview = (bool) ($input['preview'] ?? false);
        $indexable = ! $preview && (bool) ($input['indexable'] ?? true);
        $page = max(1, (int) ($input['page'] ?? 1));

        $title = trim((string) ($input['title'] ?? $brandName));
        if ($page > 1) {
            $title .= $locale === Locale::Vietnamese ? " (Trang {$page})" : " (Page {$page})";
        }
        $fullTitle = str_contains($title, $brandName) ? $title : $title.' | '.$brandName;
        $description = trim((string) ($input['description'] ?? ''));

        $robots = ($indexable && config('seo.allow_indexing')) ? 'index, follow' : 'noindex, nofollow';

        $canonical = null;
        if (! $preview && filled($input['canonicalPath'] ?? null)) {
            $canonical = self::absoluteUrl((string) $input['canonicalPath']);
            if ($page >= 2) {
                $canonical .= '?page='.$page;
            }
        }

        $hreflangs = [];
        $alternates = $input['alternates'] ?? [];
        if (! $preview && $indexable && $page === 1 && isset($alternates['en'], $alternates['vi'])) {
            $enUrl = self::absoluteUrl((string) $alternates['en']);
            $viUrl = self::absoluteUrl((string) $alternates['vi']);
            $hreflangs = [
                'en' => $enUrl,
                'vi' => $viUrl,
                'x-default' => $enUrl,
            ];
        }

        $ogImage = $this->resolveOgImage($input['ogImage'] ?? null);
        $ogType = (string) ($input['ogType'] ?? 'website');

        $serializedSchemas = [];
        if (! $preview) {
            foreach ($input['schemas'] ?? [] as $schema) {
                if (is_array($schema) && $schema !== []) {
                    $serializedSchemas[] = json_encode(
                        $schema,
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
                    );
                }
            }
        }

        return [
            'title' => $fullTitle,
            'description' => $description,
            'robots' => $robots,
            'indexable' => $indexable,
            'canonical' => $canonical,
            'hreflangs' => $hreflangs,
            'og' => [
                'type' => $ogType,
                'site_name' => $brandName,
                'locale' => $locale === Locale::Vietnamese ? 'vi_VN' : 'en_US',
                'title' => $fullTitle,
                'description' => $description,
                'url' => $canonical,
                'image' => $ogImage,
            ],
            'twitter' => [
                'card' => $ogImage !== null ? 'summary_large_image' : 'summary',
                'title' => $fullTitle,
                'description' => $description,
                'image' => $ogImage,
            ],
            'schemas' => $serializedSchemas,
        ];
    }

    public function mediaAbsoluteUrl(?Media $media, string $routeName): ?string
    {
        if (! $media || $media->variants === []) {
            return null;
        }

        $sizes = array_keys($media->variants);
        rsort($sizes);

        $path = route($routeName, ['image' => $media->public_id, 'size' => $sizes[0]], absolute: false);

        return self::absoluteUrl($path);
    }

    /** @return array<string, mixed> */
    public function organizationSchema(Locale $locale): array
    {
        $settings = $this->siteSettings->all();
        $brandName = ($settings['brand']['site_name'] ?? null) ?: 'Vietnam Easy Rider';
        $contact = $settings['contact'] ?? [];

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $brandName,
            'url' => self::absoluteUrl(PublicPages::homeUrl(Locale::English)),
            'logo' => $this->siteImage($settings['brand']['logo_media_id'] ?? null)
                ?? self::absoluteUrl('/site-preview/media/vietnam-easy-rider-logo.png'),
        ];

        $phone = is_string($contact['phone'] ?? null) ? trim($contact['phone']) : '';
        if ($phone !== '') {
            $schema['telephone'] = $phone;
        }

        $email = NotificationRecipients::sanitizeEmail(is_string($contact['email'] ?? null) ? $contact['email'] : null);
        if ($email !== null) {
            $schema['email'] = $email;
        }

        $address = app(DirectContactLinks::class)->forContext($locale)['address'];
        if ($address !== null) {
            $schema['address'] = $address;
        }

        $sameAs = array_values(array_filter([
            is_string($contact['instagram_url'] ?? null) && str_starts_with($contact['instagram_url'], 'https://') ? $contact['instagram_url'] : null,
            is_string($contact['facebook_url'] ?? null) && str_starts_with($contact['facebook_url'], 'https://') ? $contact['facebook_url'] : null,
        ]));
        if ($sameAs !== []) {
            $schema['sameAs'] = $sameAs;
        }

        return $schema;
    }

    /** @return array<string, mixed> */
    public function websiteSchema(Locale $locale): array
    {
        $settings = $this->siteSettings->all();
        $brandName = ($settings['brand']['site_name'] ?? null) ?: 'Vietnam Easy Rider';

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $brandName,
            'url' => self::absoluteUrl(PublicPages::homeUrl($locale)),
            'inLanguage' => $locale->value,
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public function breadcrumbSchema(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $index => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => self::absoluteUrl($item['url']),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    /** @return array<string, mixed> */
    public function tourSchema(Tour $tour, TourTranslation $translation, Locale $locale, ?string $imageUrl): array
    {
        $settings = $this->siteSettings->all();
        $brandName = ($settings['brand']['site_name'] ?? null) ?: 'Vietnam Easy Rider';

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $translation->title,
            'description' => $translation->meta_description ?: ($translation->excerpt ?: $translation->title),
            'url' => self::absoluteUrl(PublicTours::url($locale, $translation->slug)),
            'inLanguage' => $locale->value,
            'provider' => [
                '@type' => 'Organization',
                'name' => $brandName,
                'url' => self::absoluteUrl(PublicPages::homeUrl($locale)),
            ],
        ];

        if ($imageUrl !== null) {
            $schema['image'] = $imageUrl;
        }

        $offer = $tour->quote_only ? null : app(PriceFormatter::class)->schemaOffer($locale, $tour->price_usd, $tour->price_vnd, $schema['url']);
        if ($offer !== null) {
            $schema['offers'] = $offer;
        }

        return $schema;
    }

    /** @return array<string, mixed> */
    public function serviceSchema(
        string $name,
        ?string $description,
        string $path,
        Locale $locale,
        ?int $priceVnd,
        ?string $imageUrl,
        int|float|null $priceUsd = null,
    ): array {
        $settings = $this->siteSettings->all();
        $brandName = ($settings['brand']['site_name'] ?? null) ?: 'Vietnam Easy Rider';
        $url = self::absoluteUrl($path);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $name,
            'description' => $description ?: $name,
            'url' => $url,
            'areaServed' => 'Vietnam',
            'provider' => [
                '@type' => 'Organization',
                'name' => $brandName,
                'url' => self::absoluteUrl(PublicPages::homeUrl($locale)),
            ],
        ];

        if ($imageUrl !== null) {
            $schema['image'] = $imageUrl;
        }

        $offer = app(PriceFormatter::class)->schemaOffer($locale, $priceUsd, $priceVnd, $url);
        if ($offer !== null) {
            $schema['offers'] = $offer;
        }

        return $schema;
    }

    /** @return array<string, mixed> */
    public function articleSchema(Article $article, ArticleTranslation $translation, Locale $locale, ?string $imageUrl): array
    {
        $settings = $this->siteSettings->all();
        $brandName = ($settings['brand']['site_name'] ?? null) ?: 'Vietnam Easy Rider';
        $url = self::absoluteUrl(PublicArticles::url($locale, $translation->slug));

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $translation->title,
            'description' => $translation->meta_description ?: ($translation->excerpt ?: $translation->title),
            'inLanguage' => $locale->value,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $url,
            ],
            'author' => [
                '@type' => 'Person',
                'name' => $article->authorDisplayName(),
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $brandName,
                'url' => self::absoluteUrl(PublicPages::homeUrl($locale)),
            ],
        ];

        if ($article->published_at) {
            $schema['datePublished'] = $article->published_at->toIso8601String();
        }
        if ($article->updated_at) {
            $schema['dateModified'] = $article->updated_at->toIso8601String();
        }
        if ($imageUrl !== null) {
            $schema['image'] = $imageUrl;
        }

        return $schema;
    }

    private function resolveOgImage(?string $override): ?string
    {
        if (is_string($override) && trim($override) !== '') {
            return self::absoluteUrl(trim($override));
        }

        $settings = $this->siteSettings->all();

        return $this->siteImage($settings['hero']['image_media_id'] ?? null)
            ?? $this->siteImage($settings['brand']['logo_media_id'] ?? null)
            ?? self::absoluteUrl('/site-preview/media/vietnam-easy-rider-logo.png');
    }

    private function siteImage(mixed $id): ?string
    {
        return $this->mediaAbsoluteUrl(app(PublicPages::class)->siteMedia($id), 'media.site.show');
    }
}
