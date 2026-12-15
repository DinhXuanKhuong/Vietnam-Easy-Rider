<?php

namespace Tests\Feature;

use App\Actions\ManageFaq;
use App\Actions\ManageSiteSettings;
use App\Actions\StoreMedia;
use App\Actions\TourPublication;
use App\Enums\AdminRole;
use App\Enums\FaqGroup;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Region;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourPublicSlug;
use App\Models\User;
use App\Support\PublicCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class PerformanceCacheAndQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_file_cache_namespace_reduces_warm_queries_invalidates_after_commit_and_never_flushes_unrelated_keys(): void
    {
        Storage::fake('media');
        config([
            'cache.default' => 'file',
            'performance.public_cache_ttl' => 45,
            'seo.allow_indexing' => true,
        ]);

        // Unrelated sentinel key proves Cache::flush() is never used during invalidation.
        Cache::put('unrelated.app.sentinel', 'keep-me', 300);

        $owner = User::factory()->create(['name' => 'Cache Owner', 'admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $cover = app(StoreMedia::class)->handle(
            $owner,
            UploadedFile::fake()->image('cover.jpg', 1200, 800),
            ['en' => 'Highlands road', 'vi' => 'Đường đèo Tây Nguyên'],
        );

        app(ManageSiteSettings::class)->save($owner, [
            'brand' => ['site_name' => 'Vietnam Easy Rider'],
            'hero' => ['headline_en' => 'Cached Hero EN', 'headline_vi' => 'Tiêu đề VI', 'image_media_id' => $cover->id],
        ]);

        $region = Region::query()->create();
        $region->translations()->create(['locale' => 'en', 'slug' => 'central-highlands', 'name' => 'Central Highlands']);
        $region->translations()->create(['locale' => 'vi', 'slug' => 'tay-nguyen', 'name' => 'Tây Nguyên']);

        $category = TourCategory::query()->create();
        $category->translations()->create(['locale' => 'en', 'slug' => 'multi-day', 'name' => 'Multi-day Tours']);
        $category->translations()->create(['locale' => 'vi', 'slug' => 'tour-nhieu-ngay', 'name' => 'Tour nhiều ngày']);

        $tour = Tour::query()->create([
            'region_id' => $region->id,
            'tour_category_id' => $category->id,
            'duration_days' => 2,
            'duration_nights' => 1,
            'price_vnd' => 2200000,
        ]);
        $tour->forceFill(['cover_media_id' => $cover->id, 'status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $tour->translations()->create(['locale' => 'en', 'slug' => 'highland-cache-tour', 'title' => 'Highland Cache Tour', 'excerpt' => 'Cached tour', 'body' => 'Body']);
        $tour->translations()->create(['locale' => 'vi', 'slug' => 'tour-tay-nguyen-cache', 'title' => 'Tour Tây Nguyên Cache', 'excerpt' => 'Tour cache', 'body' => 'Nội dung']);
        TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => 'en', 'slug' => 'highland-cache-tour']);
        TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => 'vi', 'slug' => 'tour-tay-nguyen-cache']);

        app(ManageFaq::class)->save($owner, [
            'group' => FaqGroup::General->value,
            'sort_order' => 1,
            'is_visible' => true,
            'en' => ['question' => 'Helmet included?', 'answer' => 'Yes.'],
            'vi' => ['question' => 'Có mũ bảo hiểm không?', 'answer' => 'Có.'],
        ]);

        // 1. Cold vs Warm query count on /en/ (Home), /en/tours/, /en/faq/, /sitemap.xml.
        $coldHomeQueries = $this->countQueries(fn () => $this->get('/en/')->assertOk()->assertSee('Highland Cache Tour'));
        $warmHomeQueries = $this->countQueries(fn () => $this->get('/en/')->assertOk()->assertSee('Highland Cache Tour'));
        $this->assertLessThan($coldHomeQueries, $warmHomeQueries, 'Warm Home request must execute fewer DB queries than cold request.');
        $this->assertLessThanOrEqual(3, $warmHomeQueries, "Warm Home request executed {$warmHomeQueries} queries (expected <= 3).");

        $coldCatalogQueries = $this->countQueries(fn () => $this->get('/en/tours/')->assertOk()->assertSee('Highland Cache Tour'));
        $warmCatalogQueries = $this->countQueries(fn () => $this->get('/en/tours/')->assertOk()->assertSee('Highland Cache Tour'));
        $this->assertLessThan($coldCatalogQueries, $warmCatalogQueries, 'Warm Tour catalog must execute fewer DB queries than cold request.');
        $this->assertLessThanOrEqual(3, $warmCatalogQueries, "Warm Tour catalog executed {$warmCatalogQueries} queries (expected <= 3).");

        $coldSitemapQueries = $this->countQueries(fn () => $this->get('/sitemap.xml')->assertOk()->assertSee('highland-cache-tour'));
        $warmSitemapQueries = $this->countQueries(fn () => $this->get('/sitemap.xml')->assertOk()->assertSee('highland-cache-tour'));
        $this->assertGreaterThan(0, $coldSitemapQueries);
        $this->assertSame(0, $warmSitemapQueries, 'Warm /sitemap.xml must serve from file cache with 0 DB queries.');

        // 2. Archiving a tour bumps 'tours' (+ cascaded 'home' and 'sitemap') immediately after commit.
        $versionBefore = app(PublicCache::class)->version('tours');
        app(TourPublication::class)->archive($owner, $tour);
        $this->assertGreaterThan($versionBefore, app(PublicCache::class)->version('tours'));

        // Propagation is immediate (<< 60s budget) across Home, Tour detail, and Sitemap.
        $this->get('/en/')->assertOk()->assertDontSee('Highland Cache Tour');
        $this->get('/en/tours/highland-cache-tour/')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('highland-cache-tour');

        // 3. Unrelated cache key survived all namespace invalidations (Cache::flush() never called).
        $this->assertSame('keep-me', Cache::get('unrelated.app.sentinel'));
    }

    public function test_csrf_session_admin_search_and_preview_responses_are_strictly_protected_from_shared_cache(): void
    {
        $owner = User::factory()->create(['name' => 'Header Owner', 'admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $contactPage = Page::query()->create(['page_key' => PageKey::Contact]);
        $contactPage->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subDay()])->save();
        $contactPage->translations()->create(['locale' => 'en', 'title' => 'Contact', 'summary' => 'Reach out', 'body' => '<p>Hello</p>']);
        $contactPage->translations()->create(['locale' => 'vi', 'title' => 'Liên hệ', 'summary' => 'Gửi yêu cầu', 'body' => '<p>Xin chào</p>']);

        $region = Region::query()->create();
        $category = TourCategory::query()->create();
        $draftTour = Tour::query()->create(['region_id' => $region->id, 'tour_category_id' => $category->id, 'duration_days' => 2]);
        $draftTour->translations()->create(['locale' => 'en', 'slug' => 'draft-preview', 'title' => 'Draft Preview', 'excerpt' => 'Draft', 'body' => 'Body']);

        // Contact pages (CSRF + session flash), Search, Admin login, and Signed Preview MUST emit private + no-store.
        foreach (['/en/contact/', '/vi/lien-he/', '/en/search/?q=test', '/admin/login'] as $path) {
            $cacheControl = (string) $this->get($path)->assertOk()->headers->get('Cache-Control');
            $this->assertStringContainsString('private', $cacheControl, "Missing private Cache-Control on {$path}");
            $this->assertStringContainsString('no-store', $cacheControl, "Missing no-store Cache-Control on {$path}");
        }

        // Inquiry POST redirect MUST also carry private, no-store.
        $postResponse = $this->post('/en/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => 'general',
            'name' => 'Cache Guard Rider',
            'email' => 'guard@example.test',
            'message' => 'Checking cache headers.',
            'consent' => '1',
        ]);
        $postResponse->assertRedirect('/en/contact');
        $postCacheControl = (string) $postResponse->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $postCacheControl);
        $this->assertStringContainsString('no-store', $postCacheControl);

        // Signed draft preview MUST carry private, no-store.
        $previewUrl = URL::temporarySignedRoute('filament.admin.tours.preview', now()->addMinutes(30), [
            'tour' => $draftTour,
            'locale' => 'en',
        ]);
        $previewCacheControl = (string) $this->actingAs($owner)->get($previewUrl)->assertOk()->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $previewCacheControl);
        $this->assertStringContainsString('no-store', $previewCacheControl);
    }

    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $callback();

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
    }
}
