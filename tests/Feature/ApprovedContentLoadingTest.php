<?php

namespace Tests\Feature;

use App\Actions\LessonServicePublication;
use App\Actions\PagePublication;
use App\Actions\RentalPublication;
use App\Actions\TourPublication;
use App\Enums\AdminRole;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\Faq;
use App\Models\LessonService;
use App\Models\Media;
use App\Models\Page;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\Tour;
use App\Models\TourPublicSlug;
use App\Models\User;
use App\Services\LaunchContentAudit;
use App\Services\SiteSettings;
use Database\Seeders\LocalFixtureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovedContentLoadingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
    }

    public function test_da_lat_review_import_is_source_labelled_and_idempotent(): void
    {
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $arguments = ['--owner' => $owner->email, '--da-lat-reviews' => true];

        $this->artisan('content:load-approved', $arguments)->expectsOutput('Published 3 new Da Lat review excerpts.')->assertSuccessful();
        $this->artisan('content:load-approved', $arguments)->expectsOutput('Published 0 new Da Lat review excerpts.')->assertSuccessful();

        $this->assertDatabaseCount('reviews', 3);
        $this->assertDatabaseHas('reviews', [
            'display_name' => 'Rachel', 'branch' => 'da_lat', 'rating' => null, 'tour_id' => null,
        ]);
        $this->assertSame('2025-02-23', Review::query()->where('display_name', 'Rachel')->firstOrFail()->reviewed_on->toDateString());
        $this->get('/en/reviews')->assertOk()->assertSee('Rachel')->assertSee('#comment-13');
        $this->get('/vi/danh-gia')->assertOk()->assertSee('Đội ngũ gốc Đà Lạt')->assertSee('23 tháng 2');
    }

    public function test_purge_fixtures_removes_local_fixture_markers_without_touching_real_data(): void
    {
        $this->seed(LocalFixtureSeeder::class);

        $realReview = Review::query()->create([
            'display_name' => 'Minh N.',
            'rating' => 5,
            'source_label' => 'Google Maps',
            'source_url' => 'https://maps.google.com/?cid=999999',
            'reviewed_on' => now()->subDays(3)->toDateString(),
            'sort_order' => 20,
            'is_featured' => true,
        ]);
        $realReview->forceFill(['is_visible' => true])->save();
        $realReview->translations()->create(['locale' => Locale::English->value, 'quote' => 'Great ride.']);
        $realReview->translations()->create(['locale' => Locale::Vietnamese->value, 'quote' => 'Chuyến đi rất hay.']);

        $this->artisan('content:purge-fixtures', ['--dry-run' => true])
            ->expectsOutputToContain('[DRY RUN] Would remove 1 fixture review(s)')
            ->assertExitCode(0);

        $this->assertDatabaseHas('reviews', ['display_name' => 'Alex M. (Fixture)']);

        $this->artisan('content:purge-fixtures')
            ->expectsOutputToContain('Removed 1 fixture review(s)')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('reviews', ['display_name' => 'Alex M. (Fixture)']);
        $this->assertDatabaseHas('reviews', ['display_name' => 'Minh N.']);

        $contact = SiteSetting::query()->where('key', 'contact')->firstOrFail()->value;
        $this->assertSame('', $contact['email']);

        $cta = SiteSetting::query()->where('key', 'cta')->firstOrFail()->value;
        $this->assertSame('', $cta['booking_note_en']);
        $this->assertSame('', $cta['booking_note_vi']);
    }

    public function test_load_approved_content_is_idempotent_publishes_approved_tour_and_keeps_unapproved_drafts_private(): void
    {
        $owner = User::factory()->create([
            'admin_role' => AdminRole::Owner,
            'is_admin' => true,
            'email' => 'owner@vietnameasyrider.vn',
        ]);

        // Seed fixture first to verify purge + load workflow
        $this->seed(LocalFixtureSeeder::class);
        $this->artisan('content:purge-fixtures')->assertExitCode(0);
        Page::query()->whereIn('page_key', [PageKey::Terms->value, PageKey::Privacy->value])
            ->update(['status' => PublishStatus::Draft->value, 'published_at' => null]);

        $this->artisan('content:load-approved', ['--owner' => $owner->email])
            ->assertExitCode(0);

        $mediaCountAfterFirstRun = Media::query()->count();
        $tourCountAfterFirstRun = Tour::query()->count();
        $rentalCountAfterFirstRun = Rental::query()->count();
        $faqCountAfterFirstRun = Faq::query()->count();
        $articleCountAfterFirstRun = Article::query()->count();

        // Re-run to verify strict idempotency
        $this->artisan('content:load-approved', ['--owner' => $owner->email])
            ->assertExitCode(0);

        $this->assertSame($mediaCountAfterFirstRun, Media::query()->count());
        $this->assertSame($tourCountAfterFirstRun, Tour::query()->count());
        $this->assertSame($rentalCountAfterFirstRun, Rental::query()->count());
        $this->assertSame($faqCountAfterFirstRun, Faq::query()->count());
        $this->assertSame($articleCountAfterFirstRun, Article::query()->count());

        $this->assertSame(3, Tour::query()->published()->count());
        $this->assertSame(1, Tour::query()->where('status', PublishStatus::Draft->value)->count());
        $this->assertSame(2, Rental::query()->published()->count());
        $this->assertSame(0, Rental::query()->where('status', PublishStatus::Draft->value)->count());
        $this->assertSame(1, LessonService::query()->published()->count());
        $this->assertSame(0, LessonService::query()->where('status', PublishStatus::Draft->value)->count());
        $this->assertSame(1, Article::query()->published()->count());
        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseHas('reviews', [
            'display_name' => 'Tim Kusche',
            'source_url' => 'https://maps.app.goo.gl/vRnAvnJg5rNQ6oYc7',
            'is_visible' => true,
        ]);

        // Public EN & VI routes for Owner-approved content return 200 with zero fixture markers
        $enHome = $this->get('/en')->assertOk();
        $this->assertSame(1, substr_count($enHome->getContent(), '/site-preview/media/about-easy-rider-archive.png'));
        $enHome->assertSee('Vietnam Easy Rider')
            ->assertSeeInOrder(['Our story', 'Read our full story', 'Unhurried Pace, Transparent Booking', 'Meet the Easy Rider team'])
            ->assertSee('+84 772 219 890')
            ->assertSee('https://wa.me/84772219890')
            ->assertSee('$80 USD')
            ->assertSee('$50 USD / day')
            ->assertDontSee('Local fixture data')
            ->assertDontSee('.test');

        $this->get('/vi')->assertOk()
            ->assertSee('Buôn Ma Thuột')
            ->assertSee('2.000.000')
            ->assertSee('1.300.000 ₫ / ngày')
            ->assertSeeInOrder(['Câu chuyện của chúng tôi', 'Đọc toàn bộ câu chuyện', 'Gặp đội ngũ Easy Rider'])
            ->assertDontSee('Dữ liệu mẫu local');

        $this->get('/en/tours/buon-ma-thuot-to-da-lat-2-days')->assertOk()
            ->assertSee('<h1>Buon Ma Thuot to Da Lat</h1>', false)
            ->assertSee('<strong class="tabular">2 days / 1 night</strong>', false)
            ->assertSee('$80 USD / person / day')
            ->assertSee('Fuel for the tour')
            ->assertSee('Dray Nur Waterfall')
            ->assertSee('Lak Lake');

        $this->get('/vi/tour/buon-ma-thuot-di-da-lat-2-ngay')->assertOk()
            ->assertSee('<h1>Buôn Ma Thuột đi Đà Lạt</h1>', false)
            ->assertSee('2.000.000 ₫ / người / ngày')
            ->assertSee('Thác Dray Nur');

        $countryside = Tour::query()->whereRelation('translations', 'slug', 'buon-ma-thuot-countryside-tour')->sole();
        $this->assertSame(1, $countryside->duration_days);
        $this->assertSame(0, $countryside->duration_nights);
        $this->get('/en/tours/buon-ma-thuot-countryside-tour')->assertOk()
            ->assertSee('<h1>Buon Ma Thuot Countryside Tour</h1>', false)
            ->assertSee('<strong class="tabular">1 day</strong>', false)
            ->assertSee('$75 USD / person / day')->assertSee('Dray Nur')->assertSee('Lak Lake')
            ->assertSee('/vi/tour/tour-ngoai-o-buon-ma-thuot/')
            ->assertSee('action="/en/contact#inquiry-start" method="get"', false)
            ->assertSee('name="tour-id" value="'.$countryside->id.'"', false);
        $this->get('/vi/tour/tour-ngoai-o-buon-ma-thuot')->assertOk()
            ->assertSee('<h1>Tour Ngoại Ô Buôn Ma Thuột</h1>', false)
            ->assertSee('2.000.000 ₫ / người / ngày')->assertSee('Xăng xe trong suốt hành trình');
        $this->get('/en/tours/?duration=1')->assertOk()
            ->assertSee('Buon Ma Thuot Countryside Tour')->assertDontSee('<h2>Buon Ma Thuot to Da Lat</h2>', false);
        $this->get('/vi/tour/danh-muc/tour-trong-ngay/')->assertOk()->assertSee('Tour Ngoại Ô Buôn Ma Thuột');

        foreach (['en', 'vi'] as $locale) {
            $this->get('/'.$locale)->assertOk()
                ->assertSee('name="destination"', false)
                ->assertDontSee('data-destination-guides', false)
                ->assertDontSee('id="guide-team"', false)
                ->assertDontSeeText(__('site.home.destinations_heading', locale: $locale))
                ->assertDontSeeText(__('site.home.reasons_heading', locale: $locale))
                ->assertSee('src="/site-preview/media/motorbike-riding-lessons.webp"', false)
                ->assertSee('alt="'.__('lessons.photo_alt', locale: $locale).'"', false)
                ->assertSeeTextInOrder([
                    $locale === 'en' ? 'Motorbike Riding Lessons in Buon Ma Thuot' : 'Dạy Lái Xe Máy Tại Buôn Ma Thuột',
                    $locale === 'en' ? '$50 USD / day' : '1.300.000 ₫ / ngày',
                    __('lessons.intro', locale: $locale),
                    __('site.home.lessons_cta', locale: $locale),
                    __('site.home.articles_heading', locale: $locale),
                    __('site.reviews.featured_da_lat', locale: $locale),
                    __('site.home.riding_heading', locale: $locale),
                    __('site.home.faq_heading', locale: $locale),
                ])
                ->assertSee('?format=easy-rider', false)
                ->assertSee('?format=self-riding', false);
        }

        // Published rentals & riding lessons show USD on EN and VND on VI
        $this->get('/en/motorbike-rental/')->assertOk()
            ->assertSee('Honda CRF300L Dual-Sport Rental')
            ->assertSee('$30 USD / day');
        $this->get('/vi/thue-xe/')->assertOk()
            ->assertSee('Thuê Xe Địa Hình Honda CRF300L')
            ->assertSee('800.000 ₫ / ngày');
        $this->get('/en/riding-lessons/')->assertOk()
            ->assertSee('Motorbike Riding Lessons in Buon Ma Thuot')
            ->assertSee('$50 USD / day');
        $this->get('/vi/day-lai-xe/')->assertOk()
            ->assertSee('Dạy Lái Xe Máy Tại Buôn Ma Thuột')
            ->assertSee('1.300.000 ₫ / ngày');

        $this->get('/en/blog/')->assertOk()
            ->assertSee('How to prepare for an Easy Rider tour from Buon Ma Thuot')
            ->assertSee('<footer class="site-footer">', false)
            ->assertSee('footer-grid')
            ->assertSee('footer-bottom');

        foreach ([
            ['/en/about', '/en/tours/', '/en/motorbike-rental/', '/en/contact/'],
            ['/vi/gioi-thieu', '/vi/tour/', '/vi/thue-xe/', '/vi/lien-he/'],
        ] as [$about, $tours, $rentals, $contact]) {
            $this->get($about)->assertOk()->assertSeeInOrder([
                'class="story-card prose-content about-story"', 'id="guide-team"', 'class="about-cta-bar"',
                'href="'.$tours.'"', 'href="'.$rentals.'"', 'href="'.$contact.'"',
            ], false);
        }

        // About uses the full page grid while legal text keeps the narrower reading width.
        $css = file_get_contents(public_path('site-preview/style.css'));
        $this->assertStringContainsString('.story-card, .story-card.prose-content', (string) $css);
        $this->assertStringContainsString('.story-card.about-story', (string) $css);
        $this->assertStringContainsString('padding-block: 1.75rem 1.5rem', (string) $css);

        // Draft tours do NOT leak to public visitors
        $this->get('/en/tours/buon-ma-thuot-to-nha-trang-2-days')->assertNotFound();
        $this->get('/en/tours/buon-ma-thuot-to-hoi-an-4-days')->assertOk()
            ->assertSee('$80 USD / person / day')->assertSee('Overnight accommodation')->assertSee('Fuel');
        $this->get('/vi/tour/buon-ma-thuot-di-hoi-an-4-ngay')->assertOk()
            ->assertSee('2.000.000 ₫ / người / ngày')->assertSee('Chỗ nghỉ qua đêm')->assertSee('Xăng xe');
        $this->get('/en/blog/planning-buon-ma-thuot-to-da-lat-motorbike-ride')->assertOk()
            ->assertSee('Pack a small bag');
        $this->get('/vi/blog/kinh-nghiem-di-xe-may-buon-ma-thuot-da-lat')->assertOk()
            ->assertSee('Mang hành lý gọn nhẹ');

        $this->get('/en/reviews')->assertOk()->assertSee('Tim Kusche')->assertSee('Google Maps · Vietnam Easy Rider');
        $this->get('/vi/danh-gia')->assertOk()->assertSee('chuyến Easy Rider được thiết kế riêng cùng Xuân');
        $terms = Page::query()->where('page_key', PageKey::Terms->value)->firstOrFail();
        $privacy = Page::query()->where('page_key', PageKey::Privacy->value)->firstOrFail();
        $this->assertSame(PublishStatus::Draft, $terms->status);
        $this->assertSame(PublishStatus::Draft, $privacy->status);
        $this->assertStringContainsString('Reply to the email we sent', $terms->translation(Locale::English)->body);
        $this->assertStringContainsString('365 ngày', $privacy->translation(Locale::Vietnamese)->body);

        $this->get('/en/faq')->assertOk()->assertSee('$80 USD / person / day')
            ->assertSee('Estimated tour total: $160 USD per person')
            ->assertSee('Fuel for the tour')->assertDontSee('$75 USD');
        $this->get('/vi/faq')->assertOk()->assertSee('2.000.000 ₫ / người / ngày')
            ->assertSee('Tổng chi phí tour dự kiến: 4.000.000 ₫ / người')->assertSee('Xăng xe');
        $this->get('/en')->assertOk()->assertSee('Estimated tour total: $160 USD per person');
        $this->get('/vi')->assertOk()->assertSee('Tổng chi phí tour dự kiến: 4.000.000 ₫ / người');

        $dalat = Tour::query()->whereRelation('translations', 'slug', 'buon-ma-thuot-to-da-lat-2-days')->sole();
        $tourEn = '/en/tours/buon-ma-thuot-to-da-lat-2-days';
        $tourVi = '/vi/tour/buon-ma-thuot-di-da-lat-2-ngay';
        $this->get($tourEn)->assertOk()->assertSee('>$160 USD</strong>', false);
        $this->get($tourEn.'?party_size=2')->assertOk()
            ->assertSee('>$320 USD</strong>', false)->assertSee('2 guests × 2 days × $80 USD')
            ->assertSee('href="'.$tourVi.'/?party_size=2"', false);
        $this->get($tourVi.'?party_size=2')->assertOk()->assertSee('>8.000.000 ₫</strong>', false);
        foreach (['-2', '1.5', '21'] as $invalid) {
            $this->get($tourEn.'?party_size='.$invalid)->assertOk()->assertSee('>$160 USD</strong>', false);
        }
        $inquiryUrl = '/en/contact?service=tours&tour-id='.$dalat->id.'&party_size=2';
        $this->get($inquiryUrl.'&total=1&days=90')->assertOk()->assertSee('>$320 USD</strong>', false);

        $dalat->forceFill(['price_usd' => 90, 'price_vnd' => 2300000])->save();
        $this->get('/en/faq')->assertOk()->assertSee('$90 USD / person / day')
            ->assertSee('Estimated tour total: $180 USD per person')->assertDontSee('$80 USD');
        $this->get('/vi')->assertOk()->assertSee('Tổng chi phí tour dự kiến: 4.600.000 ₫ / người');
        $this->get($inquiryUrl)->assertOk()->assertSee('>$360 USD</strong>', false);
        $dalat->forceFill(['duration_days' => 1, 'duration_nights' => 0])->save();
        $this->get($tourEn.'?party_size=2')->assertOk()->assertSee('>$180 USD</strong>', false);
        $dalat->forceFill(['max_duration_days' => 2])->save();
        $this->get($tourEn)->assertOk()->assertDontSee('data-tour-estimate', false);

        $dalat->forceFill(['quote_only' => true, 'price_usd' => null, 'price_vnd' => null])->save();
        $this->get('/en/faq')->assertOk()->assertSee('Price on request')->assertDontSee('Estimated tour total');

        $dalat->forceFill(['status' => PublishStatus::Archived])->save();
        $this->get('/en/faq')->assertOk()->assertDontSee('What is included in the Buon Ma Thuot to Da Lat 2-day tour?');
        $this->get('/vi')->assertOk()->assertDontSee('Tour Buôn Ma Thuột – Đà Lạt 2 ngày 1 đêm bao gồm những gì?');

    }

    public function test_approved_price_migration_updates_existing_bilingual_pages_without_changing_quote_only_tours(): void
    {
        $tour = Tour::factory()->create(['status' => PublishStatus::Published, 'published_at' => now()->subHour(), 'price_usd' => 75, 'price_vnd' => 2000000]);
        $tour->translations()->create([
            'locale' => Locale::English,
            'slug' => 'buon-ma-thuot-to-da-lat-2-days',
            'title' => 'Two-day test tour',
            'included' => ['Hotel stay', 'Entrance fees'],
            'meta_description' => 'Test rate $75 USD / person / day.',
        ]);
        $tour->translations()->create([
            'locale' => Locale::Vietnamese,
            'slug' => 'buon-ma-thuot-di-da-lat-2-ngay',
            'title' => 'Tour thử hai ngày',
            'included' => ['Khách sạn', 'Vé tham quan', 'Xăng xe'],
        ]);
        $rental = Rental::factory()->published()->create(['price_usd' => 50, 'price_vnd' => 1300000]);
        $rental->translations()->create(['locale' => Locale::English, 'slug' => 'honda-crf300l', 'title' => 'Test CRF300L']);
        $rental->translations()->create(['locale' => Locale::Vietnamese, 'slug' => 'thue-xe-honda-crf300l', 'title' => 'Xe thử CRF300L']);
        foreach ($tour->translations as $translation) {
            TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => $translation->locale, 'slug' => $translation->slug]);
        }
        foreach ($rental->translations as $translation) {
            RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => $translation->locale, 'slug' => $translation->slug]);
        }
        $quote = Tour::factory()->create(['status' => PublishStatus::Published, 'published_at' => now()->subHour(), 'quote_only' => true]);

        $this->get('/en/motorbike-rental/honda-crf300l')->assertOk()->assertSee('$50 USD / day');

        $migration = require database_path('migrations/2026_12_15_140000_update_approved_dalat_and_crf300l_prices.php');
        $migration->up();
        $migration->up();

        $this->get('/en/motorbike-rental/honda-crf300l')->assertOk()
            ->assertSee('$30 USD / day')->assertSee('"price":30', false)->assertDontSee('estimated conversion');
        $this->get('/vi/thue-xe/thue-xe-honda-crf300l')->assertOk()
            ->assertSee('800.000 ₫ / ngày')->assertSee('"price":800000', false);
        $this->get('/en/tours/buon-ma-thuot-to-da-lat-2-days')->assertOk()
            ->assertSee('$80 USD / person / day')->assertSee('Fuel for the tour')->assertDontSee('$75 USD');
        $this->get('/vi/tour/buon-ma-thuot-di-da-lat-2-ngay')->assertOk()
            ->assertSee('2.000.000 ₫ / người / ngày')->assertSee('Xăng xe');

        $this->assertTrue($quote->refresh()->quote_only);
        $this->assertSame(['Khách sạn', 'Vé tham quan', 'Xăng xe'], $tour->refresh()->translation(Locale::Vietnamese)->included);
        $this->assertSame(['Hotel stay', 'Entrance fees', 'Fuel for the tour'], $tour->translation(Locale::English)->included);
    }

    public function test_buon_ma_thuot_routes_only_load_preserves_existing_tour_and_unrelated_content(): void
    {
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $this->seed(LocalFixtureSeeder::class);
        $originalContact = SiteSetting::query()->where('key', 'contact')->value('value');

        $arguments = ['--owner' => $owner->email, '--bmt-routes-only' => true];
        $this->artisan('content:load-approved', $arguments)->assertExitCode(0);
        $daLat = Tour::query()->whereRelation('translations', 'slug', 'buon-ma-thuot-to-da-lat-2-days')->sole();
        $daLat->translations()->where('locale', Locale::English->value)->update(['title' => 'Old display title']);

        $this->artisan('content:load-approved', $arguments)->assertExitCode(0);

        $this->assertSame('Buon Ma Thuot to Da Lat', $daLat->fresh()->translation(Locale::English)->title);
        $this->assertSame(2, Tour::query()->published()->count());
        $this->assertDatabaseCount('tours', 2);
        $this->assertDatabaseCount('rentals', 0);
        $this->assertDatabaseCount('articles', 0);
        $this->assertSame($originalContact, SiteSetting::query()->where('key', 'contact')->value('value'));
    }

    public function test_launch_audit_fails_on_fixtures_passes_default_after_approved_load_and_passes_strict_after_owner_signoff(): void
    {
        $owner = User::factory()->create([
            'admin_role' => AdminRole::Owner,
            'is_admin' => true,
            'email' => 'owner@vietnameasyrider.vn',
        ]);

        // 1. With LocalFixtureSeeder active, audit MUST fail (blocking fixture leaks)
        $this->seed(LocalFixtureSeeder::class);
        $this->artisan('content:audit-launch')->assertExitCode(1);

        // 2. After purge + load-approved, default audit passes (0 blocking, 0 SEO warnings),
        //    while --strict fails because Owner sign-off targets (§9.3) remain pending
        $this->artisan('content:purge-fixtures')->assertExitCode(0);
        Page::query()->whereIn('page_key', [PageKey::Terms->value, PageKey::Privacy->value])
            ->update(['status' => PublishStatus::Draft->value, 'published_at' => null]);
        $this->artisan('content:load-approved', ['--owner' => $owner->email])->assertExitCode(0);

        $report = app(LaunchContentAudit::class)->run();
        $this->assertTrue($report['passed'], implode("\n", $report['blocking']));
        $this->assertSame([], $report['seo_warnings']);
        $this->assertNotEmpty($report['pending_owner']);

        $this->artisan('content:audit-launch')->assertExitCode(0);
        $this->artisan('content:audit-launch', ['--strict' => true])->assertExitCode(1);

        // 3. Simulate Owner confirming official email, prices, legal pages, and adding 1 verified review
        $contact = SiteSetting::query()->where('key', 'contact')->firstOrFail();
        $contactValue = $contact->value;
        $contactValue['email'] = 'booking@vietnameasyrider.vn';
        $contact->forceFill(['value' => $contactValue])->save();
        app(SiteSettings::class)->invalidate();

        $tourPub = app(TourPublication::class);
        foreach (Tour::query()->where('status', PublishStatus::Draft->value)->get() as $draftTour) {
            $draftTour->update(['price_vnd' => 2500000]);
            $tourPub->publish($owner, $draftTour);
        }

        $rentalPub = app(RentalPublication::class);
        foreach (Rental::query()->where('status', PublishStatus::Draft->value)->get() as $draftRental) {
            $draftRental->update(['price_vnd' => 350000]);
            $rentalPub->publish($owner, $draftRental);
        }

        $lesson = LessonService::query()->firstOrFail();
        if ($lesson->status !== PublishStatus::Published) {
            $lesson->update(['price_vnd' => 1300000, 'price_usd' => 50]);
            app(LessonServicePublication::class)->publish($owner, $lesson);
        }

        $pagePub = app(PagePublication::class);
        foreach ([PageKey::Terms, PageKey::Privacy] as $legalKey) {
            $page = Page::query()->where('page_key', $legalKey->value)->firstOrFail();
            if ($page->status !== PublishStatus::Published) {
                $pagePub->publish($owner, $page);
            }
        }

        $verifiedReview = Review::query()->create([
            'display_name' => 'Sarah T.',
            'rating' => 5,
            'source_label' => 'Google Maps',
            'source_url' => 'https://maps.google.com/?cid=123456789',
            'reviewed_on' => now()->subDays(5)->toDateString(),
            'sort_order' => 10,
            'is_featured' => true,
        ]);
        $verifiedReview->forceFill(['is_visible' => true])->save();
        $verifiedReview->translations()->create(['locale' => Locale::English->value, 'quote' => 'Unforgettable ride from Buon Ma Thuot to Da Lat.']);
        $verifiedReview->translations()->create(['locale' => Locale::Vietnamese->value, 'quote' => 'Hành trình khó quên từ Buôn Ma Thuột đến Đà Lạt.']);

        $strictReport = app(LaunchContentAudit::class)->run();
        $this->assertTrue($strictReport['strict_passed'], json_encode($strictReport, JSON_PRETTY_PRINT));
        $this->artisan('content:audit-launch', ['--strict' => true])->assertExitCode(0);
    }
}
