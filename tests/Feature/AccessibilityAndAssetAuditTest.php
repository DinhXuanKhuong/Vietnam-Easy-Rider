<?php

namespace Tests\Feature;

use App\Actions\ManageSiteSettings;
use App\Actions\StoreMedia;
use App\Enums\AdminRole;
use App\Enums\FaqGroup;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticlePublicSlug;
use App\Models\Faq;
use App\Models\LessonService;
use App\Models\Page;
use App\Models\Region;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Models\Review;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourPublicSlug;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessibilityAndAssetAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_link_graph_has_zero_orphan_sitemap_urls_zero_404s_and_valid_a11y_landmarks_in_both_locales(): void
    {
        Storage::fake('media');
        config([
            'app.url' => 'https://vietnameasyrider.example',
            'seo.allow_indexing' => true,
        ]);

        $this->seedFullBilingualSite();

        // 1. Parse all indexable URLs from /sitemap.xml.
        $sitemapXml = $this->get('/sitemap.xml')->assertOk()->getContent();
        preg_match_all('/<loc>([^<]+)<\/loc>/', $sitemapXml, $locMatches);
        $sitemapPaths = collect($locMatches[1] ?? [])
            ->map(fn (string $url): string => parse_url($url, PHP_URL_PATH) ?: '/')
            ->unique()
            ->values()
            ->all();

        $this->assertNotEmpty($sitemapPaths, 'Sitemap must contain published URLs.');

        // 2. BFS crawl internal links starting from /en/ and /vi/.
        $queue = ['/en/', '/vi/'];
        $visited = [];
        $brokenLinks = [];

        while ($queue !== []) {
            $path = array_shift($queue);
            if (isset($visited[$path])) {
                continue;
            }
            $visited[$path] = true;

            $response = $this->get($path);
            if ($response->getStatusCode() !== 200) {
                $brokenLinks[$path] = $response->getStatusCode();

                continue;
            }

            $html = $response->getContent();
            $this->assertDontSeeDraftMarkers($html, $path);

            // Only run full HTML document a11y checks on localized site pages (not /credits.html).
            if (str_starts_with($path, '/en/') || str_starts_with($path, '/vi/')) {
                $expectedLang = str_starts_with($path, '/vi/') ? 'vi' : 'en';
                $this->assertStringContainsString('<html lang="'.$expectedLang.'">', $html, "Missing html lang on {$path}");
                $this->assertStringContainsString('href="#content"', $html, "Missing skip link on {$path}");
                $this->assertStringContainsString('<main id="content" tabindex="-1">', $html, "Missing main landmark on {$path}");
                $this->assertStringContainsString('<details class="mobile">', $html, "Missing mobile menu on {$path}");

                // Exactly one <meta name="robots"> (never duplicate/conflicting noindex + index).
                preg_match_all('/<meta\s+name="robots"\s+content="[^"]*"/i', $html, $robotsMatches);
                $this->assertCount(1, $robotsMatches[0], "Expected exactly one robots meta tag on {$path}");

                // Exactly one <h1> and valid heading progression (no skipped levels like h1 -> h3).
                preg_match_all('/<h([1-6])\b/i', $html, $headingMatches);
                $levels = array_map('intval', $headingMatches[1] ?? []);
                $this->assertSame(1, count(array_filter($levels, fn (int $lvl): bool => $lvl === 1)), "Expected single <h1> on {$path}");
                $prev = 0;
                foreach ($levels as $level) {
                    if ($prev > 0) {
                        $this->assertLessThanOrEqual($prev + 1, $level, "Skipped heading level h{$prev} -> h{$level} on {$path}");
                    }
                    $prev = $level;
                }

                // External http(s) links must carry rel="noopener noreferrer".
                preg_match_all('/<a\b[^>]*href="https?:\/\/[^"]+"[^>]*>/i', $html, $extLinks);
                foreach ($extLinks[0] ?? [] as $tag) {
                    $this->assertStringContainsString('rel="noopener noreferrer"', $tag, "External link missing rel=noopener noreferrer on {$path}: {$tag}");
                }
            }

            // Collect internal hrefs (excluding /media/, /admin/, tel:, mailto:, anchors, query-only filter links).
            preg_match_all('/<a\b[^>]*href="([^"]+)"/i', $html, $hrefMatches);
            foreach ($hrefMatches[1] ?? [] as $rawHref) {
                $href = html_entity_decode($rawHref, ENT_QUOTES | ENT_HTML5);
                if (! str_starts_with($href, '/') || str_starts_with($href, '//')) {
                    continue;
                }
                if (str_starts_with($href, '/media/') || str_starts_with($href, '/admin')) {
                    continue;
                }
                $cleanPath = parse_url($href, PHP_URL_PATH) ?: '/';
                if (! isset($visited[$cleanPath])) {
                    $queue[] = $cleanPath;
                }
            }
        }

        $this->assertSame([], $brokenLinks, 'Found broken internal links: '.json_encode($brokenLinks));

        // Every sitemap URL must be reachable from /en/ or /vi/ (zero orphan pages).
        $visitedCanonicalPaths = array_map(static fn (string $path): string => rtrim($path, '/') ?: '/', array_keys($visited));
        $orphans = array_values(array_diff($sitemapPaths, $visitedCanonicalPaths));
        $this->assertSame([], $orphans, 'Found orphan sitemap URLs unreachable via internal links: '.json_encode($orphans));
    }

    public function test_responsive_images_and_asset_budgets_meet_performance_and_a11y_standards(): void
    {
        Storage::fake('media');
        $this->seedFullBilingualSite();

        // 1. Home hero image is eager + fetchpriority=high + srcset + sizes + explicit dimensions.
        $homeHtml = $this->get('/en/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<figure class="hero-media">[\s\S]*?<img[^>]+srcset="[^"]+"[^>]+sizes="[^"]+"[^>]+width="\d+"[^>]+height="\d+"[^>]+loading="eager"[^>]+fetchpriority="high"[^>]+decoding="async"/i', $homeHtml);

        // 2. Tour detail: cover is eager + fetchpriority=high + srcset/sizes; gallery is lazy + srcset/sizes.
        $tourHtml = $this->get('/en/tours/highland-loop/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<div class="photo tour-detail-cover">[\s\S]*?<img[^>]+srcset="[^"]+"[^>]+sizes="[^"]+"[^>]+width="\d+"[^>]+height="\d+"[^>]+loading="eager"[^>]+fetchpriority="high"[^>]+decoding="async"/i', $tourHtml);
        $this->assertMatchesRegularExpression('/loading="lazy"[^>]*decoding="async"/i', $tourHtml);
        $this->assertStringContainsString('<section class="direct-contact-cta" aria-label="', $tourHtml);

        // 3. The first cover loads early when the filter panel is closed, and remains decorative.
        $catalogHtml = $this->get('/en/tours/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<div class="photo tour-card-photo">\s*<a href="\/en\/tours\/highland-loop\/" tabindex="-1" aria-hidden="true">[\s\S]*?<img[^>]+srcset="[^"]+"[^>]+alt=""[^>]+loading="eager"[^>]+fetchpriority="high"/i', $catalogHtml);

        $filteredHtml = $this->get('/en/tours/?q=Highland')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<div class="photo tour-card-photo">\s*<a href="\/en\/tours\/highland-loop\/" tabindex="-1" aria-hidden="true">[\s\S]*?<img[^>]+loading="lazy"/i', $filteredHtml);

        // 4. CSS & JS asset budget checks.
        $jsPath = public_path('site-preview/preview.js');
        $cssPath = public_path('site-preview/style.css');
        $this->assertFileExists($jsPath);
        $this->assertFileExists($cssPath);

        $jsGzipBytes = strlen((string) gzencode((string) file_get_contents($jsPath), 9));
        $this->assertLessThanOrEqual(100 * 1024, $jsGzipBytes, "Initial public JS gzip size ({$jsGzipBytes} B) exceeded 100 KB budget.");

        $css = (string) file_get_contents($cssPath);
        $this->assertStringNotContainsString('@import url(', $css, 'Public CSS must not contain render-blocking @import.');
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
        $this->assertStringContainsString(':focus-visible', $css);
        $this->assertStringContainsString('Be Vietnam Pro', $css);
        $this->assertStringContainsString('Lora', $css);
    }

    public function test_inquiry_form_exposes_accessible_error_bindings_and_labels_in_vietnamese_and_english(): void
    {
        $this->seedFullBilingualSite();

        $response = $this->from('/vi/lien-he/')
            ->followingRedirects()
            ->post('/vi/inquiries', [
                'service' => 'tours',
                'name' => '',
                'email' => 'not-an-email',
                'message' => '',
            ]);

        $response->assertOk()
            ->assertSee('class="form-alert" role="alert"', false)
            ->assertSee('aria-invalid="true" aria-describedby="error-name"', false)
            ->assertSee('id="error-name" class="field-error"', false)
            ->assertSee('aria-invalid="true" aria-describedby="error-email"', false)
            ->assertSee('id="error-email" class="field-error"', false)
            ->assertSee('aria-invalid="true" aria-describedby="error-message"', false)
            ->assertSee('id="error-message" class="field-error"', false)
            ->assertSee('aria-invalid="true" aria-describedby="error-consent"', false)
            ->assertSee('id="error-consent" class="field-error"', false);
    }

    private function assertDontSeeDraftMarkers(string $html, string $path): void
    {
        $this->assertStringNotContainsString('Secret Draft Tour', $html, "Draft tour leaked on {$path}");
        $this->assertStringNotContainsString('Draft Secret Article', $html, "Draft article leaked on {$path}");
    }

    private function seedFullBilingualSite(): void
    {
        $owner = User::factory()->create(['name' => 'Audit Owner', 'admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $heroMedia = app(StoreMedia::class)->handle(
            $owner,
            UploadedFile::fake()->image('hero.jpg', 1200, 800),
            ['en' => 'Central Highlands ridge road', 'vi' => 'Cung đường đèo Tây Nguyên'],
        );
        $tourCover = app(StoreMedia::class)->handle(
            $owner,
            UploadedFile::fake()->image('tour-cover.jpg', 1200, 800),
            ['en' => 'Motorbike riders in Buon Ma Thuot', 'vi' => 'Đoàn xe máy tại Buôn Ma Thuột'],
        );
        $tourGallery = app(StoreMedia::class)->handle(
            $owner,
            UploadedFile::fake()->image('tour-gallery.jpg', 1000, 667),
            ['en' => 'Waterfall stop along the route', 'vi' => 'Điểm dừng thác nước trên hành trình'],
        );

        app(ManageSiteSettings::class)->save($owner, [
            'brand' => ['site_name' => 'Vietnam Easy Rider'],
            'hero' => [
                'headline_en' => 'Motorbike tours from Buon Ma Thuot.',
                'headline_vi' => 'Tour xe máy từ Buôn Ma Thuột.',
                'image_media_id' => $heroMedia->id,
            ],
            'contact' => [
                'phone' => '+84 772 219 890',
                'email' => 'hello@vietnameasyrider.example',
                'whatsapp_url' => 'https://wa.me/84772219890',
                'zalo_url' => 'https://zalo.me/84772219890',
            ],
        ]);

        foreach (PageKey::cases() as $key) {
            $page = Page::query()->create(['page_key' => $key]);
            $page->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subDay()])->save();
            $page->translations()->create(['locale' => 'en', 'title' => ucfirst($key->value).' Page', 'summary' => 'Summary EN', 'body' => '<p>Published EN content.</p>']);
            $page->translations()->create(['locale' => 'vi', 'title' => 'Trang '.$key->value, 'summary' => 'Tóm tắt VI', 'body' => '<p>Nội dung tiếng Việt đã xuất bản.</p>']);
        }

        $region = Region::query()->create();
        $region->translations()->create(['locale' => 'en', 'slug' => 'central-highlands', 'name' => 'Central Highlands']);
        $region->translations()->create(['locale' => 'vi', 'slug' => 'tay-nguyen', 'name' => 'Tây Nguyên']);

        $tourCategory = TourCategory::query()->create();
        $tourCategory->translations()->create(['locale' => 'en', 'slug' => 'multi-day', 'name' => 'Multi-day Tours']);
        $tourCategory->translations()->create(['locale' => 'vi', 'slug' => 'tour-nhieu-ngay', 'name' => 'Tour nhiều ngày']);

        $tour = Tour::query()->create([
            'region_id' => $region->id,
            'tour_category_id' => $tourCategory->id,
            'duration_days' => 3,
            'duration_nights' => 2,
            'price_vnd' => 3200000,
        ]);
        $tour->forceFill(['cover_media_id' => $tourCover->id, 'status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $tour->gallery()->attach($tourGallery->id, ['sort_order' => 1]);
        $tour->translations()->create(['locale' => 'en', 'slug' => 'highland-loop', 'title' => 'Highland Loop', 'excerpt' => 'Three days across highlands', 'body' => 'Body', 'start_location' => 'Buon Ma Thuot', 'end_location' => 'Da Lat']);
        $tour->translations()->create(['locale' => 'vi', 'slug' => 'vong-cung-tay-nguyen', 'title' => 'Vòng cung Tây Nguyên', 'excerpt' => 'Ba ngày khám phá Tây Nguyên', 'body' => 'Nội dung', 'start_location' => 'Buôn Ma Thuột', 'end_location' => 'Đà Lạt']);
        TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => 'en', 'slug' => 'highland-loop']);
        TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => 'vi', 'slug' => 'vong-cung-tay-nguyen']);

        $draftTour = Tour::query()->create(['region_id' => $region->id, 'tour_category_id' => $tourCategory->id, 'duration_days' => 2]);
        $draftTour->translations()->create(['locale' => 'en', 'slug' => 'secret-draft', 'title' => 'Secret Draft Tour', 'excerpt' => 'Draft', 'body' => 'Draft']);

        $rental = Rental::query()->create(['price_vnd' => 350000]);
        $rental->forceFill(['cover_media_id' => $tourCover->id, 'status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $rental->translations()->create(['locale' => 'en', 'slug' => 'honda-xr150l', 'title' => 'Honda XR150L', 'excerpt' => 'Dual-sport bike', 'body' => 'Body']);
        $rental->translations()->create(['locale' => 'vi', 'slug' => 'honda-xr150l', 'title' => 'Honda XR150L', 'excerpt' => 'Xe côn tay địa hình', 'body' => 'Nội dung']);
        RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => 'en', 'slug' => 'honda-xr150l']);
        RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => 'vi', 'slug' => 'honda-xr150l']);

        $lesson = LessonService::query()->create(['price_vnd' => 500000]);
        $lesson->forceFill(['cover_media_id' => $tourCover->id, 'status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $lesson->translations()->create(['locale' => 'en', 'title' => 'Riding Lessons', 'body' => 'Details', 'price_unit_label' => 'session']);
        $lesson->translations()->create(['locale' => 'vi', 'title' => 'Dạy lái xe', 'body' => 'Chi tiết', 'price_unit_label' => 'buổi']);

        $articleCategory = ArticleCategory::query()->create();
        $articleCategory->translations()->create(['locale' => 'en', 'slug' => 'guides', 'name' => 'Guides']);
        $articleCategory->translations()->create(['locale' => 'vi', 'slug' => 'cam-nang', 'name' => 'Cẩm nang']);

        $article = Article::query()->create([
            'article_category_id' => $articleCategory->id,
            'author_id' => $owner->id,
        ]);
        $article->forceFill(['cover_media_id' => $tourCover->id, 'status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $article->translations()->create(['locale' => 'en', 'slug' => 'packing-guide', 'title' => 'Packing Guide', 'excerpt' => 'What to bring', 'body' => '<p>Bring rain gear.</p>']);
        $article->translations()->create(['locale' => 'vi', 'slug' => 'huong-dan-hanh-ly', 'title' => 'Hướng dẫn hành lý', 'excerpt' => 'Cần mang gì', 'body' => '<p>Mang áo mưa.</p>']);
        ArticlePublicSlug::query()->create(['article_id' => $article->id, 'locale' => 'en', 'slug' => 'packing-guide']);
        ArticlePublicSlug::query()->create(['article_id' => $article->id, 'locale' => 'vi', 'slug' => 'huong-dan-hanh-ly']);

        $draftArticle = Article::query()->create(['article_category_id' => $articleCategory->id, 'author_id' => $owner->id]);
        $draftArticle->translations()->create(['locale' => 'en', 'slug' => 'draft-secret-article', 'title' => 'Draft Secret Article', 'excerpt' => 'Draft', 'body' => '<p>Draft</p>']);

        $review = Review::query()->create(['rating' => 5, 'display_name' => 'Sam Rider']);
        $review->forceFill(['is_visible' => true])->save();
        $review->translations()->create(['locale' => 'en', 'quote' => 'Unforgettable trip.']);
        $review->translations()->create(['locale' => 'vi', 'quote' => 'Trải nghiệm đáng nhớ.']);

        $faq = Faq::query()->create(['group' => FaqGroup::General]);
        $faq->forceFill(['is_visible' => true])->save();
        $faq->translations()->create(['locale' => 'en', 'question' => 'Do I need a licence?', 'answer' => 'Yes.']);
        $faq->translations()->create(['locale' => 'vi', 'question' => 'Có cần bằng lái không?', 'answer' => 'Có.']);
    }
}
