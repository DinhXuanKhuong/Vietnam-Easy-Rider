<?php

namespace Tests\Feature;

use App\Actions\ManageRedirect;
use App\Actions\TourPublication;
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
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SeoDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_seo_head_renders_self_canonical_reciprocal_hreflang_og_and_json_ld_on_both_locales_and_respects_indexing_rules(): void
    {
        config([
            'app.url' => 'https://vietnameasyrider.example',
            'seo.allow_indexing' => true,
        ]);

        $owner = User::factory()->create(['name' => 'SEO Owner', 'admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        [$tour, $rental, $lesson, $article] = $this->seedPublishedBilingualSite($owner);

        // 1. Home EN & VI: self-canonical, reciprocal hreflang + x-default -> EN, OG, Organization + WebSite JSON-LD.
        $homeEn = $this->get('/en/?utm_source=facebook&fbclid=abc123')->assertOk();
        $homeEn
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<link rel="canonical" href="https://vietnameasyrider.example/en">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="https://vietnameasyrider.example/en">', false)
            ->assertSee('<link rel="alternate" hreflang="vi" href="https://vietnameasyrider.example/vi">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="https://vietnameasyrider.example/en">', false)
            ->assertSee('<meta property="og:locale" content="en_US">', false)
            ->assertSee('<meta name="twitter:card"', false);
        $homeSchemas = $this->extractJsonLd($homeEn->getContent());
        $homeTypes = array_column($homeSchemas, '@type');
        $this->assertContains('Organization', $homeTypes);
        $this->assertContains('WebSite', $homeTypes);

        $homeVi = $this->get('/vi/')->assertOk();
        $homeVi
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('<link rel="canonical" href="https://vietnameasyrider.example/vi">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="https://vietnameasyrider.example/en">', false)
            ->assertSee('<link rel="alternate" hreflang="vi" href="https://vietnameasyrider.example/vi">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="https://vietnameasyrider.example/en">', false)
            ->assertSee('<meta property="og:locale" content="vi_VN">', false);

        // 2. Tour detail EN & VI: self-canonical (never EN->VI), reciprocal hreflang, TouristTrip + Offer + BreadcrumbList.
        $tourEn = $this->get('/en/tours/highland-loop/?utm_campaign=spring')->assertOk();
        $tourEn
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('<link rel="canonical" href="https://vietnameasyrider.example/en/tours/highland-loop">', false)
            ->assertSee('<link rel="alternate" hreflang="vi" href="https://vietnameasyrider.example/vi/tour/vong-cung-tay-nguyen">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="https://vietnameasyrider.example/en/tours/highland-loop">', false);
        $tourSchemas = $this->extractJsonLd($tourEn->getContent());
        $trip = collect($tourSchemas)->firstWhere('@type', 'TouristTrip');
        $this->assertNotNull($trip);
        $this->assertSame('USD', $trip['offers']['priceCurrency'] ?? null);
        $this->assertSame(123, $trip['offers']['price'] ?? null);
        $this->assertNotNull(collect($tourSchemas)->firstWhere('@type', 'BreadcrumbList'));

        // 3. Rental (VI -> VND Offer) & Lesson (EN -> USD Offer) detail: Service schema.
        $rentalVi = $this->get('/vi/thue-xe/honda-xr150l/')->assertOk();
        $rentalVi
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('<link rel="canonical" href="https://vietnameasyrider.example/vi/thue-xe/honda-xr150l">', false);
        $rentalService = collect($this->extractJsonLd($rentalVi->getContent()))->firstWhere('@type', 'Service');
        $this->assertNotNull($rentalService);
        $this->assertSame('VND', $rentalService['offers']['priceCurrency'] ?? null);
        $this->assertSame(350000, $rentalService['offers']['price'] ?? null);

        $lessonEn = $this->get('/en/riding-lessons/')->assertOk();
        $lessonService = collect($this->extractJsonLd($lessonEn->getContent()))->firstWhere('@type', 'Service');
        $this->assertNotNull($lessonService);
        $this->assertSame('USD', $lessonService['offers']['priceCurrency'] ?? null);

        // 4. Article detail: Article JSON-LD & og:type=article.
        $articleEn = $this->get('/en/blog/packing-guide/')->assertOk();
        $articleEn->assertSee('<meta property="og:type" content="article">', false);
        $articleSchema = collect($this->extractJsonLd($articleEn->getContent()))->firstWhere('@type', 'Article');
        $this->assertNotNull($articleSchema);
        $this->assertSame('Packing Guide', $articleSchema['headline'] ?? null);

        // 5. Pagination self-canonical: page 2 keeps ?page=2 instead of canonicalizing to page 1.
        $this->get('/en/tours/?page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://vietnameasyrider.example/en/tours?page=2">', false);

        // 6. Search, filtered catalog, filtered FAQ, private preview, and /admin/login MUST be noindex even when allow_indexing=true.
        $this->get('/en/search/?q=highland')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get('/en/tours/?duration=2-3')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get('/en/faq/?group=general')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get('/admin/login')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $previewUrl = URL::temporarySignedRoute('filament.admin.tours.preview', now()->addMinutes(30), [
            'tour' => $tour,
            'locale' => 'en',
        ]);
        $this->actingAs($owner)
            ->get($previewUrl)
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertDontSee('<link rel="canonical"', false);
    }

    public function test_legacy_vietnamese_faq_redirects_to_the_current_page_and_preserves_filters(): void
    {
        $this->get('/vi/cau-hoi-thuong-gap')->assertStatus(301)->assertRedirect('/vi/faq');
        $this->get('/vi/cau-hoi-thuong-gap?group=tours')
            ->assertStatus(301)->assertRedirect('/vi/faq?group=tours');
        $this->get('/vi/faq')->assertOk();
        $this->get('/vi/faq?group=tours')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_sitemap_includes_only_published_indexable_bilingual_urls_with_lastmod_and_invalidates_immediately(): void
    {
        config(['app.url' => 'https://vietnameasyrider.example']);

        $owner = User::factory()->create(['name' => 'Sitemap Owner', 'admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        [$tour] = $this->seedPublishedBilingualSite($owner);

        // Create a draft tour and archived rental that MUST NOT appear in /sitemap.xml.
        $region = Region::query()->firstOrFail();
        $category = TourCategory::query()->firstOrFail();
        $draftTour = Tour::query()->create([
            'region_id' => $region->id,
            'tour_category_id' => $category->id,
            'duration_days' => 2,
        ]);
        $draftTour->translations()->create(['locale' => 'en', 'slug' => 'secret-draft-route', 'title' => 'Draft Route', 'excerpt' => 'Draft', 'body' => 'Body']);
        $draftTour->translations()->create(['locale' => 'vi', 'slug' => 'tuyen-nhap-bi-mat', 'title' => 'Tuyến nháp', 'excerpt' => 'Nháp', 'body' => 'Body']);

        $archivedRental = Rental::query()->create(['price_vnd' => 250000]);
        $archivedRental->forceFill(['status' => PublishStatus::Archived])->save();
        $archivedRental->translations()->create(['locale' => 'en', 'slug' => 'archived-bike', 'title' => 'Archived Bike', 'excerpt' => 'Old', 'body' => 'Body']);
        $archivedRental->translations()->create(['locale' => 'vi', 'slug' => 'xe-luu-tru', 'title' => 'Xe lưu trữ', 'excerpt' => 'Cũ', 'body' => 'Body']);

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = $response->getContent();
        $parsed = simplexml_load_string($xml);
        $this->assertNotFalse($parsed, 'Sitemap must be valid XML.');
        $locations = [];
        foreach ($parsed->url as $entry) {
            $locations[] = (string) $entry->loc;
            $this->assertFalse(str_ends_with((string) $entry->loc, '/'));
        }

        // Published EN + VI URLs and xhtml:link alternates + lastmod present.
        $this->assertContains('https://vietnameasyrider.example/en', $locations);
        $this->assertContains('https://vietnameasyrider.example/vi', $locations);
        $this->assertStringContainsString('https://vietnameasyrider.example/en/tours/highland-loop', $xml);
        $this->assertStringContainsString('https://vietnameasyrider.example/vi/tour/vong-cung-tay-nguyen', $xml);
        $this->assertStringContainsString('https://vietnameasyrider.example/en/motorbike-rental/honda-xr150l', $xml);
        $this->assertStringContainsString('https://vietnameasyrider.example/vi/thue-xe/honda-xr150l', $xml);
        $this->assertStringContainsString('https://vietnameasyrider.example/en/riding-lessons', $xml);
        $this->assertStringContainsString('https://vietnameasyrider.example/en/blog/packing-guide', $xml);
        $this->assertStringContainsString('hreflang="x-default"', $xml);
        $this->assertStringContainsString('<lastmod>', $xml);

        // Strictly excluded: draft, archived, admin, preview, search, credits.
        $this->assertStringNotContainsString('secret-draft-route', $xml);
        $this->assertStringNotContainsString('archived-bike', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertStringNotContainsString('preview', $xml);
        $this->assertStringNotContainsString('/en/search', $xml);
        $this->assertStringNotContainsString('/vi/tim-kiem', $xml);
        $this->assertStringNotContainsString('/credits.html', $xml);

        // Archive published tour -> sitemap cache invalidates immediately (<= 60s requirement).
        app(TourPublication::class)->archive($owner, $tour);

        $afterArchive = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString('highland-loop', $afterArchive);
        $this->assertStringNotContainsString('vong-cung-tay-nguyen', $afterArchive);
    }

    public function test_robots_txt_staging_auth_canonical_host_https_and_loop_free_301_redirects(): void
    {
        config(['app.url' => 'https://vietnameasyrider.example']);

        // 1. /robots.txt blocks crawling when allow_indexing=false (staging/testing), allows + declares sitemap when true.
        config(['seo.allow_indexing' => false]);
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee("User-agent: *\nDisallow: /", false);

        config(['seo.allow_indexing' => true]);
        $robotsProd = $this->get('/robots.txt')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString("Allow: /\n", $robotsProd);
        $this->assertStringContainsString("Disallow: /admin\n", $robotsProd);
        $this->assertStringContainsString('Sitemap: https://vietnameasyrider.example/sitemap.xml', $robotsProd);
        $this->assertStringNotContainsString('Disallow: /en/search', $robotsProd);

        // 2. Staging HTTP Basic Auth protects routes (with noindex) while /up stays open.
        config([
            'seo.staging_basic_auth_user' => 'staging-user',
            'seo.staging_basic_auth_password' => 'staging-pass',
        ]);
        $this->get('/en/')->assertUnauthorized()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/up')->assertOk();
        $this->withBasicAuth('staging-user', 'staging-pass')->get('/robots.txt')->assertOk();
        config(['seo.staging_basic_auth_user' => null, 'seo.staging_basic_auth_password' => null]);

        // 3. Canonical host HTTPS 301 redirect when enforced.
        config(['seo.enforce_canonical_host' => true]);
        $this->get('http://www.vietnameasyrider.example/en/tours')
            ->assertRedirect('https://vietnameasyrider.example/en/tours')
            ->assertStatus(301);
        config(['seo.enforce_canonical_host' => false]);

        // 4. Managed 301 redirects: Owner-only, internal targets only, loop/chain prevention, and 404 on missing paths.
        $owner = User::factory()->create(['name' => 'Redirect Owner', 'admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $editor = User::factory()->create(['name' => 'Redirect Editor', 'admin_role' => AdminRole::Editor]);

        try {
            app(ManageRedirect::class)->save($editor, [
                'old_path' => '/en/old-route',
                'target_path' => '/en/tours/',
            ]);
            $this->fail('Editor must not create redirects.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // Reject external target, admin target, and self-redirect.
        foreach ([
            ['old_path' => '/en/ext', 'target_path' => 'https://evil.example/phish'],
            ['old_path' => '/en/adm', 'target_path' => '/admin/inquiries'],
            ['old_path' => '/en/self', 'target_path' => '/en/self/'],
        ] as $invalid) {
            try {
                app(ManageRedirect::class)->save($owner, $invalid);
                $this->fail('Invalid redirect should be rejected.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        // Create valid internal 301 redirect.
        app(ManageRedirect::class)->save($owner, [
            'locale' => 'en',
            'old_path' => '/en/legacy-highland/',
            'target_path' => '/en/tours/highland-loop',
            'active' => true,
        ]);

        // Prevent redirect loop (B -> A) and chain (C -> A or B -> C).
        foreach ([
            ['old_path' => '/en/tours/highland-loop', 'target_path' => '/en/legacy-highland/'],
            ['old_path' => '/en/another-old', 'target_path' => '/en/legacy-highland/'],
        ] as $loopOrChain) {
            try {
                app(ManageRedirect::class)->save($owner, $loopOrChain);
                $this->fail('Redirect loop or chain must be rejected.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        // Active redirect serves 301 and unknown path returns 404.
        $this->get('/en/legacy-highland')
            ->assertRedirect('/en/tours/highland-loop/')
            ->assertStatus(301);

        $this->get('/en/does-not-exist-anywhere')->assertNotFound();
    }

    /** @return array{0: Tour, 1: Rental, 2: LessonService, 3: Article} */
    private function seedPublishedBilingualSite(User $author): array
    {
        $home = Page::query()->create(['page_key' => PageKey::Home]);
        $home->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subDay()])->save();
        $home->translations()->create(['locale' => 'en', 'title' => 'Vietnam Easy Rider', 'summary' => 'Central Highlands motorbike tours', 'body' => '<p>Welcome</p>']);
        $home->translations()->create(['locale' => 'vi', 'title' => 'Vietnam Easy Rider', 'summary' => 'Tour xe máy Tây Nguyên', 'body' => '<p>Chào mừng</p>']);

        $about = Page::query()->create(['page_key' => PageKey::About]);
        $about->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subDay()])->save();
        $about->translations()->create(['locale' => 'en', 'title' => 'About Us', 'summary' => 'Local guides', 'body' => '<p>About</p>']);
        $about->translations()->create(['locale' => 'vi', 'title' => 'Giới thiệu', 'summary' => 'Hướng dẫn viên bản địa', 'body' => '<p>Giới thiệu</p>']);

        $region = Region::query()->create();
        $region->translations()->create(['locale' => 'en', 'slug' => 'central-highlands', 'name' => 'Central Highlands']);
        $region->translations()->create(['locale' => 'vi', 'slug' => 'tay-nguyen', 'name' => 'Tây Nguyên']);

        $category = TourCategory::query()->create();
        $category->translations()->create(['locale' => 'en', 'slug' => 'multi-day', 'name' => 'Multi-day Tours']);
        $category->translations()->create(['locale' => 'vi', 'slug' => 'tour-nhieu-ngay', 'name' => 'Tour nhiều ngày']);

        $tour = Tour::query()->create([
            'region_id' => $region->id,
            'tour_category_id' => $category->id,
            'duration_days' => 3,
            'duration_nights' => 2,
            'price_vnd' => 3200000,
        ]);
        $tour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $tour->translations()->create(['locale' => 'en', 'slug' => 'highland-loop', 'title' => 'Highland Loop', 'excerpt' => 'Three days across highlands', 'body' => 'Body']);
        $tour->translations()->create(['locale' => 'vi', 'slug' => 'vong-cung-tay-nguyen', 'title' => 'Vòng cung Tây Nguyên', 'excerpt' => 'Ba ngày khám phá Tây Nguyên', 'body' => 'Nội dung']);
        TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => 'en', 'slug' => 'highland-loop']);
        TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => 'vi', 'slug' => 'vong-cung-tay-nguyen']);

        $rental = Rental::query()->create(['price_vnd' => 350000]);
        $rental->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $rental->translations()->create(['locale' => 'en', 'slug' => 'honda-xr150l', 'title' => 'Honda XR150L', 'excerpt' => 'Dual-sport bike', 'body' => 'Body']);
        $rental->translations()->create(['locale' => 'vi', 'slug' => 'honda-xr150l', 'title' => 'Honda XR150L', 'excerpt' => 'Xe côn tay địa hình', 'body' => 'Nội dung']);
        RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => 'en', 'slug' => 'honda-xr150l']);
        RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => 'vi', 'slug' => 'honda-xr150l']);

        $lesson = LessonService::query()->create(['price_vnd' => 500000]);
        $lesson->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $lesson->translations()->create(['locale' => 'en', 'title' => 'Riding Lessons', 'body' => 'Details', 'price_unit_label' => 'session']);
        $lesson->translations()->create(['locale' => 'vi', 'title' => 'Dạy lái xe', 'body' => 'Chi tiết', 'price_unit_label' => 'buổi']);

        $articleCategory = ArticleCategory::query()->create();
        $articleCategory->translations()->create(['locale' => 'en', 'slug' => 'guides', 'name' => 'Guides']);
        $articleCategory->translations()->create(['locale' => 'vi', 'slug' => 'cam-nang', 'name' => 'Cẩm nang']);

        $article = Article::query()->create([
            'article_category_id' => $articleCategory->id,
            'author_id' => $author->id,
        ]);
        $article->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $article->translations()->create(['locale' => 'en', 'slug' => 'packing-guide', 'title' => 'Packing Guide', 'excerpt' => 'What to bring', 'body' => '<p>Bring rain gear.</p>']);
        $article->translations()->create(['locale' => 'vi', 'slug' => 'huong-dan-hanh-ly', 'title' => 'Hướng dẫn hành lý', 'excerpt' => 'Cần mang gì', 'body' => '<p>Mang áo mưa.</p>']);
        ArticlePublicSlug::query()->create(['article_id' => $article->id, 'locale' => 'en', 'slug' => 'packing-guide']);
        ArticlePublicSlug::query()->create(['article_id' => $article->id, 'locale' => 'vi', 'slug' => 'huong-dan-hanh-ly']);

        $review = Review::query()->create(['rating' => 5, 'display_name' => 'Sam Rider']);
        $review->forceFill(['is_visible' => true])->save();
        $review->translations()->create(['locale' => 'en', 'quote' => 'Unforgettable trip.']);
        $review->translations()->create(['locale' => 'vi', 'quote' => 'Trải nghiệm đáng nhớ.']);

        $faq = Faq::query()->create(['group' => FaqGroup::General]);
        $faq->forceFill(['is_visible' => true])->save();
        $faq->translations()->create(['locale' => 'en', 'question' => 'Do I need a licence?', 'answer' => 'Yes.']);
        $faq->translations()->create(['locale' => 'vi', 'question' => 'Có cần bằng lái không?', 'answer' => 'Có.']);

        return [$tour, $rental, $lesson, $article];
    }

    /** @return list<array<string, mixed>> */
    private function extractJsonLd(string $html): array
    {
        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
        $decoded = [];
        foreach ($matches[1] ?? [] as $raw) {
            $decoded[] = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
        }

        return $decoded;
    }
}
