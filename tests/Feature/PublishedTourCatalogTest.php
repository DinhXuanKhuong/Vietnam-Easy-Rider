<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Region;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourDay;
use App\Models\TourPublicSlug;
use App\Models\TourStop;
use App\Models\User;
use App\Services\FeaturedTours;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishedTourCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_and_owner_featured_order_apply_to_both_locales_with_safe_fallbacks(): void
    {
        $this->ride('Flexible tour', 'Tour linh hoạt', ['quote_only' => true, 'is_featured' => true]);
        $this->ride('Draft ride', 'Tour nháp', ['status' => PublishStatus::Draft, 'is_featured' => true]);
        $coast = $this->ride('Coast trip', 'Đi biển', ['price_vnd' => 2500000, 'price_usd' => 95]);
        $country = $this->ride('Countryside trip', 'Đi vùng quê', ['duration_days' => 1, 'price_vnd' => 1875000, 'price_usd' => 75]);
        $dalat = $this->ride('Da Lat trip', 'Đi Đà Lạt', ['price_vnd' => 2000000, 'price_usd' => 80, 'distance_km' => 150, 'self_riding' => true]);

        foreach ([
            'buon-ma-thuot-to-da-lat-2-days' => $dalat,
            'buon-ma-thuot-countryside-tour' => $country,
            'buon-ma-thuot-to-nha-trang-2-days' => $coast,
        ] as $slug => $tour) {
            TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => 'en', 'slug' => $slug]);
        }
        $dalat->translations()->where('locale', 'en')->sole()->update(['highlights' => ['Lak Lake', 'Ta Nung Pass']]);
        $stop = TourStop::factory()->for($coast)->create(['position' => 2]);
        $stop->translations()->create(['locale' => Locale::Vietnamese, 'name' => 'Đèo Phượng Hoàng']);
        $stop->translations()->create(['locale' => Locale::English, 'name' => 'Phoenix Pass']);

        foreach ([
            ['/en', '/en/tours', ['Da Lat trip', 'Countryside trip', 'Coast trip'], 'Draft ride'],
            ['/vi', '/vi/tour', ['Đi Đà Lạt', 'Đi vùng quê', 'Đi biển'], 'Tour nháp'],
        ] as [$home, $catalog, $order, $draftTitle]) {
            $this->get($home)->assertOk()->assertSeeTextInOrder(['(4)', ...$order])->assertDontSeeText($draftTitle);
            $this->get($catalog)->assertOk()->assertSeeTextInOrder($order)->assertDontSeeText($draftTitle);
        }
        $this->get('/en')->assertSeeText('Approx. 150 km')->assertSeeText('Self-riding')->assertSeeText('Lak Lake')->assertSeeText('Phoenix Pass');
        $this->get('/vi')->assertSeeText('Đèo Phượng Hoàng')->assertDontSeeText('Phoenix Pass');
        $this->get('/en/tours?sort=price')
            ->assertSeeTextInOrder(['Countryside trip', 'Da Lat trip', 'Coast trip', 'Flexible tour']);
        $this->get('/vi/tour?sort=duration&duration=1')->assertSeeText('Đi vùng quê')->assertDontSeeText('Đi biển');
        $this->get('/en/tours')->assertSeeText('Price on request');

        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        app(FeaturedTours::class)->save($owner, [$coast->id, $dalat->id, $country->id]);

        $this->get('/en')->assertSeeTextInOrder(['Coast trip', 'Da Lat trip', 'Countryside trip']);
        $this->get('/vi/tour')->assertSeeTextInOrder(['Đi biển', 'Đi Đà Lạt', 'Đi vùng quê']);

        $coast->forceFill(['status' => PublishStatus::Archived])->save();
        $this->get('/en')->assertSeeTextInOrder(['Da Lat trip', 'Countryside trip', 'Flexible tour'])->assertDontSeeText('Coast trip');
        $this->get('/vi/tour')->assertSeeTextInOrder(['Đi Đà Lạt', 'Đi vùng quê', 'Tour linh hoạt'])->assertDontSeeText('Đi biển');
        $this->assertDatabaseCount('tours', 5);
    }

    public function test_catalog_filters_by_localized_region_category_duration_and_search(): void
    {
        $region = $this->term(Region::factory()->create(), 'Highlands', 'Tây Nguyên', 'highlands', 'tay-nguyen');
        $category = $this->term(TourCategory::factory()->create(), 'Coffee rides', 'Tour cà phê', 'coffee', 'ca-phe');
        $match = $this->ride('Forest Ride', 'Chuyến đi rừng', [
            'region_id' => $region->id, 'tour_category_id' => $category->id, 'duration_days' => 3,
        ]);
        $this->ride('Forest Day Trip', 'Chuyến đi trong ngày', [
            'region_id' => $region->id, 'tour_category_id' => $category->id, 'duration_days' => 1,
        ]);
        $this->ride('Forest Coast', 'Rừng và biển', ['duration_days' => 3]);
        $this->ride('Forest Draft', 'Bản nháp rừng', ['status' => PublishStatus::Draft, 'region_id' => $region->id]);
        $this->ride('Forest Archived', 'Đã lưu trữ', ['status' => PublishStatus::Archived, 'region_id' => $region->id]);

        $this->get('/en/tours/?region=highlands&category=coffee&duration=2-3&q=Forest')
            ->assertOk()->assertSee('Forest Ride')->assertSee('/en/tours/'.$match->translation(Locale::English)->slug.'/')
            ->assertDontSee('Forest Day Trip')->assertDontSee('Forest Coast')
            ->assertDontSee('Forest Draft')->assertDontSee('Forest Archived');
        $this->get('/vi/tour/?region=tay-nguyen&category=ca-phe&q=Chuyến%20đi%20rừng')
            ->assertOk()->assertSee('Chuyến đi rừng')->assertDontSee('Forest Ride');
        $this->get('/vi/tour/?q=Forest')->assertOk()->assertSee('Chưa có tour phù hợp');
        $this->get('/en/tours/?q[]=Forest&sort[]=price&region[]=highlands&duration=bogus&page[]=2')
            ->assertOk()->assertSee('Forest Ride');
    }

    public function test_compact_filters_count_localized_results_and_match_duration_ranges(): void
    {
        $published = $this->ride('Two-day Da Lat', 'Đà Lạt hai ngày', [
            'duration_days' => 2, 'price_usd' => 80, 'price_vnd' => 2000000, 'quote_only' => false,
        ]);
        $adventure = $this->ride('Da Lat Adventure', 'Phiêu lưu Đà Lạt', [
            'duration_days' => 3, 'max_duration_days' => 4, 'price_usd' => 60, 'price_vnd' => 1500000, 'quote_only' => true,
        ]);
        foreach ([$published, $adventure] as $tour) {
            $tour->translations()->where('locale', 'vi')->update(['end_location' => 'Đà Lạt']);
        }

        foreach ([
            ['/en/tours/', 'Da Lat', 'Two-day Da Lat', 'Da Lat Adventure', 'USD', 'Show 1 tour'],
            ['/vi/tour/', 'Đà Lạt', 'Đà Lạt hai ngày', 'Phiêu lưu Đà Lạt', 'VND', 'Xem 1 tour'],
        ] as [$catalog, $destination, $shortTour, $longTour, $currency, $countLabel]) {
            $query = '?sort=price&destination='.rawurlencode($destination);
            $this->get($catalog.$query)
                ->assertOk()->assertSeeTextInOrder([$shortTour, $longTour])
                ->assertSee($currency)->assertSee('id="catalog-results" tabindex="-1"', false)
                ->assertSee('href="'.$catalog.'?destination='.rawurlencode($destination).'#catalog-results"', false);
            $this->get($catalog.$query.'&duration=2-3&priced_only=1')
                ->assertOk()->assertSeeText($shortTour)->assertDontSeeText($longTour);
            $this->get($catalog.$query.'&duration=4%2B')
                ->assertOk()->assertSeeText($longTour)->assertDontSeeText($shortTour);
            $this->get($catalog.$query.'&duration=4%2B&priced_only=1')
                ->assertOk()->assertDontSeeText($shortTour)->assertDontSeeText($longTour);
            $this->getJson($catalog.$query.'&duration=2-3&priced_only=1&filter_count=1&page=9')
                ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertHeader('Cache-Control', 'no-store, private')->assertExactJson(['count' => 1, 'label' => $countLabel]);
            $this->getJson($catalog.$query.'&duration=4%2B&priced_only=1&filter_count=1')
                ->assertOk()->assertJsonPath('count', 0);
        }
    }

    public function test_catalog_paginates_twelve_with_stable_ties_and_preserves_filters(): void
    {
        for ($number = 1; $number <= 13; $number++) {
            $this->ride(sprintf('Catalog %02d', $number), sprintf('Tour mẫu %02d', $number), ['price_vnd' => 1000000]);
        }
        $this->ride('Catalog 99', 'Tour mẫu 99', ['price_vnd' => 500000, 'duration_days' => 1]);

        $this->get('/en/tours/?q=Catalog&sort=price')
            ->assertOk()->assertSeeInOrder(['Catalog 99', 'Catalog 01', 'Catalog 02', 'Catalog 11'])
            ->assertDontSee('Catalog 12')->assertSee('sort=price&amp;q=Catalog&amp;page=2#catalog-results', false);
        $this->get('/en/tours/?q=Catalog&sort=price&page=2')
            ->assertOk()->assertSeeInOrder(['Catalog 12', 'Catalog 13'])->assertDontSee('Catalog 11');
        $this->get('/en/tours/?q=Catalog&sort=duration')
            ->assertOk()->assertSeeInOrder(['Catalog 99', 'Catalog 01']);
    }

    public function test_category_and_detail_link_current_translations_related_stops_and_tour_id(): void
    {
        $region = Region::factory()->create();
        $category = $this->term(TourCategory::factory()->create(), 'Forest routes', 'Tour đường rừng', 'forest', 'duong-rung');
        $keys = ['tour_category_id' => $category->id, 'region_id' => $region->id];
        $tour = $this->ride('Forest Circuit', 'Vòng quanh rừng', $keys);
        $this->ride('Another Forest Ride', 'Tour rừng khác', $keys);
        $this->ride('Hidden Related Ride', 'Tour ẩn', [...$keys, 'status' => PublishStatus::Archived]);
        $this->ride('Faraway Ride', 'Tour ở xa');
        $day = TourDay::factory()->for($tour)->create();
        $day->translations()->create(['locale' => Locale::Vietnamese, 'title' => 'Ngày qua rừng']);
        $stop = TourStop::factory()->for($tour)->create(['latitude' => '12.123456', 'longitude' => '108.123456']);
        $stop->translations()->create(['locale' => Locale::Vietnamese, 'name' => 'Điểm dừng trong rừng']);

        $this->get('/en/tours/category/forest/')
            ->assertOk()->assertSee('<h1>Forest routes</h1>', false)->assertSee('/vi/tour/danh-muc/duong-rung/')
            ->assertSee('Forest Circuit')->assertDontSee('Faraway Ride');
        $this->get('/vi/tour/danh-muc/duong-rung/')
            ->assertOk()->assertSee('<h1>Tour đường rừng</h1>', false)->assertSee('/en/tours/category/forest/');
        $this->get('/vi/tour/danh-muc/forest/')->assertNotFound();

        $en = '/en/tours/'.$tour->translation(Locale::English)->slug.'/';
        $vi = '/vi/tour/'.$tour->translation(Locale::Vietnamese)->slug.'/';
        $detail = $this->get($vi)->assertOk()->assertSee('<h1>Vòng quanh rừng</h1>', false)
            ->assertSee($en)->assertSee('Ngày qua rừng')->assertSee('/ người / ngày')
            ->assertSee('Điểm dừng trong rừng')->assertSee('query=12.123456%2C108.123456')
            ->assertSee('Tour rừng khác')->assertDontSee('Tour ẩn')->assertDontSee('Tour ở xa')
            ->assertSee('action="/vi/lien-he#inquiry-start" method="get"', false)
            ->assertSee('name="tour-id" value="'.$tour->id.'"', false)
            ->assertDontSee('<iframe', false);
        $this->assertStringNotContainsString('href="'.$vi.'"', $detail->getContent());
        $this->get('/vi/lien-he/?service=tours&tour-id='.$tour->id)->assertOk()
            ->assertSee('Vòng quanh rừng')->assertSee('name="tour_id" value="'.$tour->id.'"', false)
            ->assertSee('data-language-switch href="/en/contact?service=tours&amp;tour-id='.$tour->id.'"', false);
        $this->get('/en/contact?service=tours&tour-slug='.$tour->translation(Locale::English)->slug)->assertOk()
            ->assertSee('Forest Circuit')
            ->assertSee('data-language-switch href="/vi/lien-he?service=tours&amp;tour-id='.$tour->id.'"', false);
    }

    public function test_tour_request_prefills_valid_dates_and_guest_count_in_both_locales(): void
    {
        $tour = $this->ride('Da Lat ride', 'Chuyến đi Đà Lạt');
        $date = now()->addDays(5)->toDateString();
        $params = '?service=tours&tour-id='.$tour->id;
        foreach (['/en/contact/', '/vi/lien-he/'] as $contact) {
            $this->get($contact.$params.'&start_date='.$date.'&party_size=3')
                ->assertOk()
                ->assertSee('name="start_date" type="date" value="'.$date.'"', false)
                ->assertSee('name="party_size" type="number" value="3"', false)
                ->assertSee('start_date='.$date.'&amp;party_size=3', false);
            $this->get($contact.$params.'&start_date[]=invalid&party_size=21')
                ->assertOk()
                ->assertSee('name="start_date" type="date" value=""', false)
                ->assertSee('name="party_size" type="number" value=""', false);
        }

        $tour->forceFill(['status' => PublishStatus::Archived])->save();
        $this->get('/en/contact/'.$params.'&start_date='.$date.'&party_size=3')
            ->assertOk()->assertDontSee('value="'.$date.'"', false);
    }

    public function test_catalog_seo_and_inquiry_preserve_localized_tour_context(): void
    {
        $category = $this->term(TourCategory::factory()->create(), 'Forest routes', 'Tour rừng', 'forest', 'rung');
        $category->translations()->where('locale', 'en')->update([
            'meta_title' => 'Guided forest trips',
            'meta_description' => 'Explore the forest with a local rider.',
        ]);
        $tour = $this->ride('Forest ride', 'Chuyến đi rừng', [
            'tour_category_id' => $category->id, 'price_usd' => 80, 'price_vnd' => 2000000, 'quote_only' => false,
        ]);

        $this->get('/en/tours/category/forest')->assertOk()
            ->assertSee('<title>Guided forest trips |', false)
            ->assertSee('name="description" content="Explore the forest with a local rider."', false)
            ->assertSee('<h1>Forest routes</h1>', false);
        $this->get('/vi/tour/danh-muc/rung')->assertOk()
            ->assertSee('name="description" content="Khám phá Tour rừng từ Buôn Ma Thuột.', false);

        foreach ([
            ['/en', '/tours', '/contact', 'Buon Ma Thuot motorbike tours and prices', 'Forest ride', '$80 USD', 'View itinerary', 'Page 2'],
            ['/vi', '/tour', '/lien-he', 'Lịch trình và giá tour xe máy Buôn Ma Thuột', 'Chuyến đi rừng', '2.000.000', 'Xem lịch trình', 'Trang 2'],
        ] as [$locale, $catalog, $contact, $title, $ride, $price, $action, $page]) {
            $this->get($locale)->assertOk()
                ->assertSee('property="og:image" content="'.url('/site-preview/media/ride-overlook.webp').'"', false)
                ->assertSee('name="destination"', false)->assertSee('name="duration"', false);

            $this->get($locale.$catalog)->assertOk()
                ->assertSee('<title>'.$title.' |', false)
                ->assertSeeTextInOrder([$ride, $price, $action]);
            $this->get($locale.$catalog.'?page=2')->assertOk()
                ->assertSee('<title>'.$title.' ('.$page.') |', false);

            $this->get($locale.$contact.'?service=tours&tour-id='.$tour->id.'&party_size=2')->assertOk()
                ->assertSee('<h2>'.$ride.'</h2>', false)
                ->assertSee('name="party_size" type="number" value="2"', false)
                ->assertSee('name="_token"', false)->assertSee('name="request_id"', false)
                ->assertSee('name="tour_id" value="'.$tour->id.'"', false)
                ->assertSee('name="riding_format"', false)->assertSee('name="pickup"', false);
        }
    }

    private function ride(string $english, string $vietnamese, array $attributes = []): Tour
    {
        $tour = Tour::factory()->create([
            'status' => PublishStatus::Published, 'published_at' => now()->subDay(), 'duration_days' => 2,
            ...$attributes,
        ]);
        foreach (['en' => $english, 'vi' => $vietnamese] as $locale => $title) {
            $slug = 'fixture-'.$tour->id.'-'.$locale;
            $tour->translations()->create([
                'locale' => $locale, 'slug' => $slug, 'title' => $title,
                'excerpt' => $locale === 'en' ? 'A guided motorbike ride' : 'Chuyến đi có hướng dẫn',
                'start_location' => 'Buon Ma Thuot', 'end_location' => 'Da Lat',
            ]);
            if ($tour->status === PublishStatus::Published) {
                TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => $locale, 'slug' => $slug]);
            }
        }

        return $tour;
    }

    private function term(Region|TourCategory $term, string $en, string $vi, string $slugEn, string $slugVi): Region|TourCategory
    {
        $term->translations()->create(['locale' => 'en', 'name' => $en, 'slug' => $slugEn]);
        $term->translations()->create(['locale' => 'vi', 'name' => $vi, 'slug' => $slugVi]);

        return $term;
    }
}
