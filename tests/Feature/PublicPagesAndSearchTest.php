<?php

namespace Tests\Feature;

use App\Actions\ManageReview;
use App\Actions\ManageSiteSettings;
use App\Actions\StoreMedia;
use App\Enums\AdminRole;
use App\Enums\FaqGroup;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Faq;
use App\Models\LessonService;
use App\Models\Page;
use App\Models\Region;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourPublicSlug;
use App\Models\User;
use App\Services\SiteSettings;
use App\Support\SeoHead;
use Database\Seeders\LocalFixtureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PublicPagesAndSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_prioritizes_published_featured_rentals_in_both_locales(): void
    {
        foreach ([
            ['honda-air-blade', 'Honda Air Blade 125cc', PublishStatus::Published],
            ['another-rental', 'Another rental', PublishStatus::Published],
            ['suzuki-en', 'Suzuki EN 150cc', PublishStatus::Published],
            ['honda-crf300l', 'Honda CRF300L', PublishStatus::Published],
            ['a-draft-rental', 'Draft rental', PublishStatus::Draft],
        ] as [$slug, $title, $status]) {
            $rental = Rental::factory()->create(['status' => $status, 'published_at' => now()->subHour()]);
            RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => 'en', 'slug' => $slug]);
            foreach (['en', 'vi'] as $locale) {
                $rental->translations()->create([
                    'locale' => $locale,
                    'slug' => $slug.'-updated',
                    'title' => $title,
                ]);
            }
        }

        foreach (['/en', '/vi'] as $url) {
            $this->get($url)->assertOk()
                ->assertSeeTextInOrder(['(4)', 'Honda CRF300L', 'Suzuki EN 150cc', 'Honda Air Blade 125cc'])
                ->assertDontSeeText('Another rental')
                ->assertDontSeeText('Draft rental')
                ->assertSee('<link rel="icon" href="/favicon-192x192.png" type="image/png" sizes="192x192">', false);
        }

        $rentalId = RentalPublicSlug::query()->where('slug', 'suzuki-en')->value('rental_id');
        Rental::query()->findOrFail($rentalId)->forceFill(['status' => PublishStatus::Archived])->save();

        $this->get('/en')->assertOk()
            ->assertSeeTextInOrder(['Honda CRF300L', 'Honda Air Blade 125cc', 'Another rental'])
            ->assertDontSeeText('Suzuki EN 150cc');

        $favicon = getimagesize(public_path('favicon-192x192.png'));
        $this->assertSame([192, 192, IMAGETYPE_PNG], array_slice($favicon, 0, 3));
    }

    public function test_legacy_address_is_updated_in_contact_and_footer_with_other_settings_preserved(): void
    {
        $contact = SiteSetting::query()->create([
            'key' => 'contact',
            'value' => [
                'address_en' => 'Buon Ma Thuot, Dak Lak, Vietnam',
                'address_vi' => 'Buôn Ma Thuột, Đắk Lắk, Việt Nam',
                'email' => 'booking@example.test',
            ],
        ]);

        $this->get('/en/contact')->assertOk()->assertSeeText('Buon Ma Thuot, Dak Lak, Vietnam');

        $migration = require database_path('migrations/2026_12_15_110000_update_buon_ma_thuot_contact_address.php');
        $migration->up();

        foreach ([
            '/en/contact' => '218 Hung Vuong St, Buon Ma Thuot, Dak Lak, Vietnam',
            '/vi/lien-he' => '218 Hùng Vương, Buôn Ma Thuột, Đắk Lắk, Việt Nam',
        ] as $url => $address) {
            $response = $this->get($url)->assertOk();
            $this->assertSame(2, substr_count($response->getContent(), $address));
        }

        $this->assertSame('booking@example.test', $contact->refresh()->value['email']);
        $contact->update(['value' => array_replace($contact->value, ['address_en' => 'Owner-edited address'])]);
        $migration->up();

        $this->assertSame('Owner-edited address', $contact->refresh()->value['address_en']);
    }

    public function test_contact_directions_use_the_localized_address_and_rental_conversions_are_labeled(): void
    {
        SiteSetting::query()->create([
            'key' => 'contact',
            'value' => ['address_en' => 'Example Street, Buon Ma Thuot', 'address_vi' => 'Đường mẫu, Buôn Ma Thuột'],
        ]);

        foreach ([
            ['/en/contact', 'Example Street, Buon Ma Thuot', 'Directions on Google Maps'],
            ['/vi/lien-he', 'Đường mẫu, Buôn Ma Thuột', 'Chỉ đường trên Google Maps'],
        ] as [$url, $address, $label]) {
            $this->get($url)->assertOk()->assertSee($label)
                ->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination='.rawurlencode($address), false);
        }

        $rental = Rental::factory()->published()->create(['price_usd' => null, 'price_vnd' => 800000]);
        $rental->translations()->create(['locale' => 'en', 'slug' => 'example-bike', 'title' => 'Example bike']);
        $rental->translations()->create(['locale' => 'vi', 'slug' => 'xe-mau', 'title' => 'Xe mẫu']);
        foreach ($rental->translations as $translation) {
            RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => $translation->locale, 'slug' => $translation->slug]);
        }
        SiteSetting::query()->create(['key' => 'currency', 'value' => ['vnd_per_usd' => 26667]]);
        app(SiteSettings::class)->invalidate();

        $this->get('/en/motorbike-rental/example-bike')->assertOk()->assertSee('≈ $30 USD / day')->assertSee('Estimated conversion');
        $this->get('/vi/thue-xe/xe-mau')->assertOk()->assertSee('800.000 ₫ / ngày')->assertDontSee('estimated conversion');
    }

    public function test_business_address_edits_reach_legal_pages_footer_contact_and_schema(): void
    {
        $this->seed(LocalFixtureSeeder::class);
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $cases = [
            'en' => ['terms', 'privacy', 'contact', '218 Hung Vuong St, Buon Ma Thuot Ward, Vietnam', 'Test street, Buon Ma Thuot'],
            'vi' => ['dieu-khoan', 'chinh-sach-bao-mat', 'lien-he', '218 đường Hùng Vương, phường Buôn Ma Thuột, Việt Nam', 'Đường thử, Buôn Ma Thuột'],
        ];

        foreach ($cases as $locale => [$terms, $privacy, $contact, $oldAddress]) {
            $prefix = $locale === 'en'
                ? 'Buon Ma Thuot Easy Rider operates this website from '
                : 'Buon Ma Thuot Easy Rider vận hành website tại ';
            foreach ([
                PageKey::Terms->value => 'Buon Ma Thuot Easy Rider, ',
                PageKey::Privacy->value => $prefix,
            ] as $pageKey => $intro) {
                Page::query()->where('page_key', $pageKey)->sole()->translations()
                    ->where('locale', $locale)->sole()->update([
                        'body' => '<p>'.$intro.$oldAddress.'.</p><p>365 / 10</p>',
                    ]);
            }
            $this->get("/$locale/$terms")->assertOk()->assertSeeText($oldAddress);
            $this->get("/$locale/$privacy")->assertOk()->assertSeeText($oldAddress);
        }

        $migration = require database_path('migrations/2026_12_17_000003_remove_duplicated_business_addresses_from_legal_pages.php');
        $migration->up();
        $migration->up();

        app(ManageSiteSettings::class)->save($owner, [
            'contact' => ['address_en' => $cases['en'][4], 'address_vi' => $cases['vi'][4]],
        ]);

        foreach ($cases as $locale => [$terms, $privacy, $contact, $oldAddress, $address]) {
            $maps = 'https://www.google.com/maps/dir/?api=1&amp;destination='.rawurlencode($address);
            foreach ([$terms, $privacy] as $page) {
                $response = $this->get("/$locale/$page")->assertOk()
                    ->assertDontSeeText($oldAddress)->assertSeeText('365 / 10');
                $this->assertSame(2, substr_count($response->getContent(), $maps));
            }
            $response = $this->get("/$locale/$contact")->assertOk();
            $this->assertSame(2, substr_count($response->getContent(), $maps));
            $this->get("/$locale")->assertOk()->assertSee($maps, false)
                ->assertSee('"address":"'.$address.'"', false);
        }
    }

    public function test_all_public_routes_render_in_both_locales_with_navigation_and_empty_states(): void
    {
        // Empty-DB routes (Terms, Privacy, Reviews, FAQ, Search) render clean localized empty states.
        $emptyRoutes = [
            '/en/terms/' => '/vi/dieu-khoan/',
            '/en/privacy/' => '/vi/chinh-sach-bao-mat/',
            '/en/reviews/' => '/vi/danh-gia/',
            '/en/faq/' => '/vi/faq/',
            '/en/search/' => '/vi/tim-kiem/',
        ];

        foreach ($emptyRoutes as $enUrl => $viUrl) {
            $this->get($enUrl)
                ->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertSee('<html lang="en">', false)
                ->assertSee('data-language-switch href="'.$viUrl.'"', false)
                ->assertSee('href="#content"', false)
                ->assertSee('<main id="content" tabindex="-1">', false)
                ->assertSee('<details class="mobile">', false);

            $this->get($viUrl)
                ->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertSee('<html lang="vi">', false)
                ->assertSee('data-language-switch href="'.$enUrl.'"', false)
                ->assertSee('<details class="mobile">', false);
        }

        // Seed fixture data and verify all core routes (including dynamic Home, About, Contact).
        $this->seed(LocalFixtureSeeder::class);

        $allRoutes = [
            '/en/' => '/vi/',
            '/en/about/' => '/vi/gioi-thieu/',
            '/en/contact/' => '/vi/lien-he/',
            '/en/terms/' => '/vi/dieu-khoan/',
            '/en/privacy/' => '/vi/chinh-sach-bao-mat/',
            '/en/reviews/' => '/vi/danh-gia/',
            '/en/faq/' => '/vi/faq/',
            '/en/search/' => '/vi/tim-kiem/',
        ];

        foreach ($allRoutes as $enUrl => $viUrl) {
            $enResponse = $this->get($enUrl)
                ->assertOk()
                ->assertSee('<html lang="en">', false)
                ->assertSee('/en/reviews/')
                ->assertSee('/en/faq/')
                ->assertSee('/en/terms/')
                ->assertSee('/en/privacy/')
                ->assertSee('/en/search/');

            $viResponse = $this->get($viUrl)
                ->assertOk()
                ->assertSee('<html lang="vi">', false)
                ->assertSee('/vi/danh-gia/')
                ->assertSee('/vi/faq/')
                ->assertSee('/vi/dieu-khoan/')
                ->assertSee('/vi/chinh-sach-bao-mat/')
                ->assertSee('/vi/tim-kiem/');

            if ($enUrl !== '/en/search/') {
                $enResponse->assertSee('hreflang="vi" href="'.SeoHead::absoluteUrl($viUrl).'"', false);
                $viResponse->assertSee('hreflang="en" href="'.SeoHead::absoluteUrl($enUrl).'"', false);
            } else {
                $enResponse->assertSee('data-language-switch href="'.$viUrl.'"', false);
                $viResponse->assertSee('data-language-switch href="'.$enUrl.'"', false);
            }
        }
    }

    public function test_home_renders_live_settings_site_media_and_only_published_or_visible_content(): void
    {
        Storage::fake('media');
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);

        $heroMedia = app(StoreMedia::class)->handle(
            $owner,
            UploadedFile::fake()->image('hero.jpg', 1200, 800),
            ['en' => 'Central Highlands road', 'vi' => 'Đường đèo Tây Nguyên'],
        );
        $privateMedia = app(StoreMedia::class)->handle(
            $owner,
            UploadedFile::fake()->image('private.jpg', 800, 600),
            ['en' => 'Private photo', 'vi' => 'Ảnh nội bộ'],
        );

        app(ManageSiteSettings::class)->save($owner, [
            'brand' => ['site_name' => 'Vietnam Easy Rider'],
            'hero' => [
                'headline_en' => 'Live Highlands Hero EN',
                'headline_vi' => 'Tiêu đề Tây Nguyên VI',
                'image_media_id' => $heroMedia->id,
            ],
        ]);

        // Published tour vs draft tour.
        $region = Region::query()->create();
        $category = TourCategory::query()->create();
        $publishedTour = Tour::query()->create(['region_id' => $region->id, 'tour_category_id' => $category->id, 'duration_days' => 2, 'price_vnd' => 2000000]);
        $publishedTour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $publishedTour->translations()->create(['locale' => 'en', 'slug' => 'highlands-loop', 'title' => 'Published Highlands Loop', 'end_location' => 'Da Lat', 'excerpt' => 'Public tour summary', 'body' => 'Body']);
        $publishedTour->translations()->create(['locale' => 'vi', 'slug' => 'vong-tay-nguyen', 'title' => 'Tour Tây Nguyên Công Khai', 'end_location' => 'Đà Lạt', 'excerpt' => 'Tóm tắt tour', 'body' => 'Nội dung']);

        $draftTour = Tour::query()->create(['region_id' => $region->id, 'tour_category_id' => $category->id, 'duration_days' => 3, 'price_vnd' => 3000000]);
        $draftTour->translations()->create(['locale' => 'en', 'slug' => 'secret-draft-tour', 'title' => 'Secret Draft Tour', 'end_location' => 'Secret Destination', 'excerpt' => 'Hidden', 'body' => 'Hidden']);

        // Visible vs hidden review.
        $visibleReview = Review::factory()->visible()->create([
            'display_name' => 'Public Rider',
            'branch' => 'buon_ma_thuot',
            'source_url' => 'https://maps.google.com/?cid=555',
            'consent_reference' => 'INTERNAL-CONSENT-TOKEN-999',
        ]);
        $visibleReview->translations()->create(['locale' => 'en', 'quote' => 'Visible review quote.']);
        $visibleReview->translations()->create(['locale' => 'vi', 'quote' => 'Đánh giá hiển thị công khai.']);

        $hiddenReview = Review::factory()->create(['display_name' => 'Hidden Rider', 'is_visible' => false]);
        $hiddenReview->translations()->create(['locale' => 'en', 'quote' => 'Hidden review quote.']);

        // Hero media is publicly served via /media/site; unattached media stays 404.
        $heroSize = max(array_keys($heroMedia->variants));
        $privateSize = max(array_keys($privateMedia->variants));
        $this->get('/media/site/'.$heroMedia->public_id.'/'.$heroSize)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
        $this->get('/media/site/'.$privateMedia->public_id.'/'.$privateSize)->assertNotFound();

        $this->get('/en/')
            ->assertOk()
            ->assertSee('Live Highlands Hero EN')
            ->assertSee('/media/site/'.$heroMedia->public_id.'/'.$heroSize)
            ->assertSee('Published Highlands Loop')
            ->assertSee('<option value="Da Lat">Da Lat</option>', false)
            ->assertSee('action="/en/tours/"', false)
            ->assertDontSee('data-destination-guides', false)
            ->assertDontSee('Secret Destination')
            ->assertSee('Public Rider')
            ->assertSee('Visible review quote.')
            ->assertDontSee('Secret Draft Tour')
            ->assertDontSee('Hidden Rider')
            ->assertDontSee('INTERNAL-CONSENT-TOKEN-999');

        $this->get('/vi/')
            ->assertOk()
            ->assertSee('Tiêu đề Tây Nguyên VI')
            ->assertSee('<option value="Đà Lạt">Đà Lạt</option>', false)
            ->assertSee('action="/vi/tour/"', false)
            ->assertSee('Tour Tây Nguyên Công Khai')
            ->assertSee('Đánh giá hiển thị công khai.');
    }

    public function test_branch_reviews_and_guide_sections_show_only_relevant_content(): void
    {
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $manager = app(ManageReview::class);
        $tour = Tour::query()->create([
            'region_id' => Region::query()->create()->id,
            'tour_category_id' => TourCategory::query()->create()->id,
            'duration_days' => 2,
        ]);
        $tour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        foreach (['en' => 'test-review-route', 'vi' => 'tuyen-kiem-thu'] as $locale => $slug) {
            $tour->translations()->create(['locale' => $locale, 'slug' => $slug, 'title' => 'Test ride']);
            TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => $locale, 'slug' => $slug]);
        }

        $this->get('/en')->assertOk()->assertDontSee('Meet your riders')
            ->assertDontSee('featured-guest-reviews', false);
        $this->get('/en/tours/test-review-route')->assertOk()->assertDontSee('tour-guest-reviews', false);

        $manager->save($owner, [
            'display_name' => 'Da Lat fixture',
            'source_url' => Review::DA_LAT_MAP,
            'branch' => 'buon_ma_thuot',
            'is_visible' => true,
            'sort_order' => 10,
            'en' => ['quote' => 'Da Lat-only review fixture.'],
            'vi' => ['quote' => 'Đánh giá thử từ Đà Lạt.'],
        ]);
        $this->get('/en')->assertOk()->assertSee('Reviews from our Da Lat team')->assertSee('Da Lat-only review fixture.');
        $this->get('/vi/tour/tuyen-kiem-thu')->assertOk()->assertDontSee('Đánh giá thử từ Đà Lạt.');

        foreach ([1, 2] as $index) {
            $manager->save($owner, [
                'display_name' => 'Tour test guest '.$index,
                'source_url' => 'https://example.test/verified/'.$index,
                'branch' => 'buon_ma_thuot',
                'tour_id' => $tour->id,
                'is_visible' => true,
                'sort_order' => 10,
                'en' => ['quote' => 'Specific route review '.$index],
                'vi' => ['quote' => 'Đánh giá đúng tuyến '.$index],
            ]);
        }
        $this->get('/en')->assertOk()->assertSee('Reviews from Buon Ma Thuot')
            ->assertSee('Specific route review 1')->assertDontSee('Da Lat-only review fixture.');
        $this->get('/vi/tour/tuyen-kiem-thu')->assertOk()->assertSee('Đánh giá đúng tuyến 1')
            ->assertSee('Đánh giá đúng tuyến 2')->assertDontSee('Đánh giá thử từ Đà Lạt.');
        $this->get('/en/reviews')->assertOk()->assertSee('Da Lat-only review fixture.')
            ->assertSee('Specific route review 1');
    }

    public function test_brand_pages_reviews_and_faq_enforce_visibility_privacy_and_sanitization(): void
    {
        // Draft terms page must NOT leak; published terms renders sanitized HTML.
        $terms = Page::factory()->create(['page_key' => PageKey::Terms->value, 'status' => PublishStatus::Draft->value]);
        $terms->translations()->create([
            'locale' => 'en',
            'title' => 'Draft Terms Title',
            'body' => '<p>Draft secret terms</p>',
        ]);
        $this->get('/en/terms/')
            ->assertOk()
            ->assertDontSee('Draft secret terms');

        $terms->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subMinute()])->save();
        $terms->translations()->updateOrCreate(
            ['locale' => 'en'],
            ['title' => 'Published Terms', 'body' => '<h2>Rules</h2><p>Safe text</p><script>alert(1)</script>'],
        );
        $this->get('/en/terms/')
            ->assertOk()
            ->assertSee('Published Terms')
            ->assertSee('<h2>Rules</h2>', false)
            ->assertDontSee('<script>', false);

        // Contact with SiteSettings renders live channels, CSRF form, and preserves service query.
        SiteSetting::query()->create([
            'key' => 'contact',
            'value' => [
                'phone' => '+84 900 111 222',
                'email' => 'team@vietnameasyrider.test',
                'whatsapp_url' => 'https://wa.me/84900111222',
            ],
        ]);
        app(SiteSettings::class)->invalidate();
        $this->get('/en/contact/?service=hire')
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('team@vietnameasyrider.test')
            ->assertSee('https://wa.me/84900111222')
            ->assertSee('data-language-switch href="/vi/lien-he?service=hire"', false);

        // Reviews page never leaks internal consent_reference or hidden reviews.
        $publicReview = Review::factory()->visible()->create([
            'display_name' => 'Maya L.',
            'source_url' => 'https://maps.google.com/?cid=777',
            'consent_reference' => 'PRIVATE-CONSENT-CODE-XYZ',
        ]);
        $publicReview->translations()->create(['locale' => 'en', 'quote' => 'Amazing coastal ride.']);
        $hiddenReview = Review::factory()->create(['display_name' => 'Private Guest', 'is_visible' => false]);
        $hiddenReview->translations()->create(['locale' => 'en', 'quote' => 'Do not show this.']);

        $this->get('/en/reviews/')
            ->assertOk()
            ->assertSee('Maya L.')
            ->assertSee('Amazing coastal ride.')
            ->assertSee('https://maps.google.com/?cid=777')
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertDontSee('PRIVATE-CONSENT-CODE-XYZ')
            ->assertDontSee('Private Guest')
            ->assertDontSee('Do not show this.');

        // FAQ group filtering and invalid group safety.
        $tourFaq = Faq::factory()->visible()->create(['group' => FaqGroup::Tours->value, 'sort_order' => 1]);
        $tourFaq->translations()->create(['locale' => 'en', 'question' => 'Tour helmet included?', 'answer' => 'Yes, helmets are included.']);
        $bookingFaq = Faq::factory()->visible()->create(['group' => FaqGroup::Booking->value, 'sort_order' => 2]);
        $bookingFaq->translations()->create(['locale' => 'en', 'question' => 'Booking deposit?', 'answer' => 'No deposit required.']);
        $hiddenFaq = Faq::factory()->create(['group' => FaqGroup::Tours->value, 'is_visible' => false]);
        $hiddenFaq->translations()->create(['locale' => 'en', 'question' => 'Hidden FAQ?', 'answer' => 'Hidden answer.']);

        $this->get('/en/faq/?group=tours')
            ->assertOk()
            ->assertSee('Tour helmet included?')
            ->assertDontSee('Booking deposit?')
            ->assertDontSee('Hidden FAQ?');

        $this->get('/en/faq/?group=not-a-valid-group')
            ->assertOk()
            ->assertSee('Tour helmet included?')
            ->assertSee('Booking deposit?')
            ->assertDontSee('Hidden FAQ?');
    }

    public function test_internal_search_is_parameterized_capped_at_100_chars_and_returns_only_published_content(): void
    {
        $region = Region::query()->create();
        $tourCategory = TourCategory::query()->create();
        $pubTour = Tour::query()->create(['region_id' => $region->id, 'tour_category_id' => $tourCategory->id, 'duration_days' => 2, 'price_vnd' => 2000000]);
        $pubTour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $pubTour->translations()->create(['locale' => 'en', 'slug' => 'lak-lake-escape', 'title' => 'Lak Lake Escape Tour', 'excerpt' => 'UniqueKeyword tour', 'body' => 'Body']);
        $pubTour->translations()->create(['locale' => 'vi', 'slug' => 'ho-lak', 'title' => 'Tour Hồ Lắk', 'excerpt' => 'TuKhoaDuyNhat tour', 'body' => 'Nội dung']);

        $draftTour = Tour::query()->create(['region_id' => $region->id, 'tour_category_id' => $tourCategory->id, 'duration_days' => 1, 'price_vnd' => 1000000]);
        $draftTour->translations()->create(['locale' => 'en', 'slug' => 'draft-lak', 'title' => 'Draft UniqueKeyword Tour', 'excerpt' => 'UniqueKeyword', 'body' => 'Draft']);

        $futureTour = Tour::query()->create(['region_id' => $region->id, 'tour_category_id' => $tourCategory->id, 'duration_days' => 1, 'price_vnd' => 1000000]);
        $futureTour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->addDay()])->save();
        $futureTour->translations()->create(['locale' => 'en', 'slug' => 'future-lak', 'title' => 'Future UniqueKeyword Tour', 'excerpt' => 'UniqueKeyword', 'body' => 'Future']);

        $rental = Rental::query()->create(['price_vnd' => 350000]);
        $rental->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $rental->translations()->create(['locale' => 'en', 'slug' => 'crf-unique', 'title' => 'Honda CRF UniqueKeyword', 'excerpt' => 'Offroad bike', 'body' => 'Body']);

        $lesson = LessonService::query()->create(['price_vnd' => 500000]);
        $lesson->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $lesson->translations()->create(['locale' => 'en', 'title' => 'Clutch UniqueKeyword Lesson', 'body' => 'Manual gears']);

        $artCat = ArticleCategory::query()->create();
        $article = Article::query()->create(['article_category_id' => $artCat->id]);
        $article->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $article->translations()->create(['locale' => 'en', 'slug' => 'packing-unique', 'title' => 'Packing UniqueKeyword Guide', 'excerpt' => 'Rain gear', 'body' => '<p>Body</p>']);

        $page = Page::factory()->published()->create(['page_key' => PageKey::About->value]);
        $page->translations()->create(['locale' => 'en', 'title' => 'About UniqueKeyword Team', 'summary' => 'Local riders', 'body' => '<p>Body</p>']);

        $faq = Faq::factory()->visible()->create(['group' => FaqGroup::General->value]);
        $faq->translations()->create(['locale' => 'en', 'question' => 'UniqueKeyword FAQ?', 'answer' => 'Yes.']);

        $hiddenFaq = Faq::factory()->create(['group' => FaqGroup::General->value, 'is_visible' => false]);
        $hiddenFaq->translations()->create(['locale' => 'en', 'question' => 'Hidden UniqueKeyword FAQ?', 'answer' => 'No.']);

        // English search returns only published/visible English items.
        $this->get('/en/search/?q=UniqueKeyword')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Lak Lake Escape Tour')
            ->assertSee('/en/tours/lak-lake-escape/')
            ->assertSee('Honda CRF UniqueKeyword')
            ->assertSee('/en/motorbike-rental/crf-unique/')
            ->assertSee('Clutch UniqueKeyword Lesson')
            ->assertSee('/en/riding-lessons/')
            ->assertSee('Packing UniqueKeyword Guide')
            ->assertSee('/en/blog/packing-unique/')
            ->assertSee('About UniqueKeyword Team')
            ->assertSee('/en/about/')
            ->assertSee('UniqueKeyword FAQ?')
            ->assertDontSee('Draft UniqueKeyword Tour')
            ->assertDontSee('Future UniqueKeyword Tour')
            ->assertDontSee('Hidden UniqueKeyword FAQ?')
            ->assertDontSee('Tour Hồ Lắk');

        // Type filter limits results cleanly.
        $this->get('/en/search/?q=UniqueKeyword&type=tours')
            ->assertOk()
            ->assertSee('Lak Lake Escape Tour')
            ->assertDontSee('Honda CRF UniqueKeyword');

        // Vietnamese search returns Vietnamese published items.
        $this->get('/vi/tim-kiem/?q=TuKhoaDuyNhat')
            ->assertOk()
            ->assertSee('Tour Hồ Lắk')
            ->assertSee('/vi/tour/ho-lak/')
            ->assertDontSee('Lak Lake Escape Tour');

        // Query > 100 chars is truncated to 100 chars without 500.
        $longQuery = str_repeat('a', 140);
        $this->get('/en/search/?q='.$longQuery)
            ->assertOk()
            ->assertSee('value="'.str_repeat('a', 100).'"', false);

        // Malicious / invalid inputs never 500 or leak drafts.
        $this->get('/en/search/?q[]=array&type=invalid')->assertOk();
        $this->get('/en/search/?q='.urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertDontSee('Draft UniqueKeyword Tour');
        $this->get('/en/search/?q=%25')
            ->assertOk()
            ->assertDontSee('Lak Lake Escape Tour');
    }

    public function test_search_and_tour_catalog_match_bilingual_aliases_and_rank_route_fields(): void
    {
        $createTour = function (string $slug, string $english, string $vietnamese, array $attributes = [], array $copy = []): Tour {
            $tour = Tour::factory()->create([...$attributes, 'status' => PublishStatus::Published, 'published_at' => now()->subHour()]);
            $tour->translations()->create(['locale' => 'en', 'slug' => $slug, 'title' => $english, ...$copy]);
            $tour->translations()->create(['locale' => 'vi', 'slug' => $slug.'-vi', 'title' => $vietnamese]);

            return $tour;
        };
        $createTour('mention', 'Other itinerary', 'Hành trình khác', ['is_featured' => true], ['body' => 'You could continue to Da Lat.']);
        $dalat = $createTour('da-lat', 'Buon Ma Thuot to Da Lat', 'Buôn Ma Thuột đi Đà Lạt');
        $createTour('ho-chi-minh', 'Buon Ma Thuot to Ho Chi Minh City', 'Buôn Ma Thuột đến TP. Hồ Chí Minh');
        $createTour('hoi-an', 'Buon Ma Thuot to Hoi An', 'Buôn Ma Thuột đi Hội An');
        $draft = $createTour('draft-route', 'Da Lat secret draft', 'Đà Lạt bản nháp riêng');
        $draft->forceFill(['status' => PublishStatus::Draft])->save();

        $crf = Rental::factory()->published()->create();
        $crf->translations()->create(['locale' => 'en', 'slug' => 'honda-crf300l', 'title' => 'Honda CRF300L']);
        $crf->translations()->create(['locale' => 'vi', 'slug' => 'thue-xe-honda-crf300l', 'title' => 'Thuê xe Honda CRF300L']);

        foreach ([
            ['/en/search/', '/en/tours/', '/en/motorbike-rental/honda-crf300l/'],
            ['/vi/tim-kiem/', '/vi/tour/', '/vi/thue-xe/thue-xe-honda-crf300l/'],
        ] as [$search, $catalog, $bikeUrl]) {
            foreach (['Dalat', 'Da Lat', 'Đà-Lạt', 'DA   LAT', 'Daalt', 'Dallat'] as $query) {
                $this->get($search.'?q='.urlencode($query).'&type=tours')
                    ->assertOk()->assertSee($catalog.($search === '/en/search/' ? 'da-lat/' : 'da-lat-vi/'))
                    ->assertDontSee('draft-route');
            }

            foreach (['Saigon' => 'ho-chi-minh', 'Sài Gòn' => 'ho-chi-minh', 'Saigom' => 'ho-chi-minh', 'HCMC' => 'ho-chi-minh', 'Hoian' => 'hoi-an', 'Hio An' => 'hoi-an'] as $query => $slug) {
                $suffix = $search === '/en/search/' ? '' : '-vi';
                $this->get($catalog.'?q='.urlencode($query))->assertOk()->assertSee($catalog.$slug.$suffix.'/');
            }

            foreach (['CRF 300', 'CRF300', 'CRF-300L', 'CFR 300'] as $query) {
                $this->get($search.'?q='.urlencode($query).'&type=rentals')->assertOk()->assertSee($bikeUrl);
            }

            foreach (['Ban Me Thuot', 'Buon Ma Thuat', 'Buon Ma Thuoot'] as $query) {
                $this->get($search.'?q='.urlencode($query).'&type=tours')->assertOk()->assertSee($catalog)
                    ->assertSee('id="search-results"', false)->assertDontSee('draft-route');
                $this->get($catalog.'?q='.urlencode($query))->assertOk()->assertDontSee('draft-route');
            }
            $this->get($search.'?q=CRF+350&type=rentals')->assertOk()->assertDontSee('id="search-results"', false);
            $this->get($search.'?q=zzzzzzzzz')->assertOk()->assertSee('CRF300L')->assertDontSee('id="search-results"', false);
        }

        $this->get('/en/search/?q=Dalat&type=tours')
            ->assertOk()->assertSeeInOrder(['Buon Ma Thuot to Da Lat', 'Other itinerary']);
        $this->get('/en/search/?q=CRF+300&type=rentals')
            ->assertOk()->assertSee('1 result found');

        $dalat->translations()->where('locale', 'vi')->firstOrFail()->update(['title' => 'Đường Đồi Thông']);
        $this->get('/vi/tim-kiem/?q=duong+doi+thong&type=tours')->assertOk()->assertSee('Đường Đồi Thông');
    }

    public function test_local_fixture_seeder_is_idempotent_in_testing_and_blocked_in_production(): void
    {
        $this->seed(LocalFixtureSeeder::class);
        $this->seed(LocalFixtureSeeder::class);

        $this->assertSame(5, Page::query()->count());
        $this->assertSame(6, SiteSetting::query()->count());
        $this->assertSame(2, Faq::query()->count());
        $this->assertSame(1, Review::query()->count());
        $this->assertSame(0, User::query()->count());

        $previous = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->expectException(RuntimeException::class);
            (new LocalFixtureSeeder)->run();
        } finally {
            $this->app['env'] = $previous;
        }
    }
}
