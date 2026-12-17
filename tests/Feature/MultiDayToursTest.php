<?php

namespace Tests\Feature;

use App\Actions\ManageTourDraft;
use App\Enums\AdminRole;
use App\Enums\Locale;
use App\Models\Tour;
use App\Models\User;
use App\Services\PublicTours;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiDayToursTest extends TestCase
{
    use RefreshDatabase;

    public function test_collection_import_publishes_bilingual_quote_only_routes_and_preserves_admin_edits(): void
    {
        Storage::fake('media');
        config(['seo.allow_indexing' => true]);
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner, 'is_admin' => true]);
        $options = ['--owner' => $owner->email, '--multi-day-collection' => true];
        $this->artisan('content:load-approved', $options)->expectsOutputToContain('Published 7')->assertSuccessful();

        $tours = Tour::query()->published()->with(['translations', 'days.translations'])->get();
        $this->assertCount(7, $tours);
        foreach ($tours as $tour) {
            $english = $tour->translation(Locale::English);
            $vietnamese = $tour->translation(Locale::Vietnamese);
            $url = PublicTours::url(Locale::English, $english->slug);
            $alternate = PublicTours::url(Locale::Vietnamese, $vietnamese->slug);

            $this->assertSame('Buon Ma Thuot', $english->start_location);
            $this->assertNull($tour->price_vnd);
            $this->assertSame($tour->duration_days + 1, $tour->max_duration_days);
            $this->assertCount($tour->duration_days, $tour->days);
            $this->assertTrue($tour->days->every(fn ($day) => $day->media_id !== null));
            $this->get($url)->assertOk()
                ->assertSee($english->title)->assertSee('Price on request')
                ->assertSee('Custom itinerary')->assertSee('Get a quote')
                ->assertSee('Route map')->assertSee('www.google.com/maps/dir/')
                ->assertSee('Estimated riding time')->assertSee('Optional day '.$tour->max_duration_days)
                ->assertSee('<details class="itinerary-day"', false)
                ->assertSeeInOrder(['id="tour-booking"', 'class="photo tour-detail-cover"'], false)
                ->assertDontSee('To be confirmed')
                ->assertDontSee('Estimated tour total')
                ->assertSee('tour-id='.$tour->id)->assertSee('ride=self-riding')->assertSee($alternate)
                ->assertDontSee('"@type":"Offer"', false);
            $this->get($alternate)->assertOk()->assertSee($vietnamese->title)->assertSee($url);
            $this->get('/sitemap.xml')->assertOk()->assertSee(rtrim($url, '/'))->assertSee(rtrim($alternate, '/'));
        }

        $this->get('/en/tours/?destination=Mang%20Den&duration=4%2B&format=self-riding')
            ->assertOk()->assertSee('Central Highlands Discovery')->assertDontSee('Buon Ma Thuot to Hue')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/en/tours/?max_price=100')->assertOk()->assertDontSee('Central Highlands Discovery');

        $first = $tours->first();
        $this->get('/en/contact/?service=tours&tour-id='.$first->id.'&ride=self-riding')->assertOk()
            ->assertSee('value="self_riding" selected', false);
        $this->get('/en/contact/?service=tours&tour-id='.$first->id.'&ride[]=self-riding')->assertOk()
            ->assertDontSee('value="self_riding" selected', false);
        $draft = app(ManageTourDraft::class);
        $data = $draft->formData($first);
        $data['price_usd'] = 80;
        $data['price_vnd'] = 2000000;
        $data['quote_only'] = false;
        $draft->updatePublished($owner, $first, $data);
        $this->artisan('content:load-approved', $options)->expectsOutputToContain('Published 0')->assertSuccessful();
        $this->assertSame(80, $first->fresh()->price_usd);

        $this->get('/en/tours/?min_price=80&max_price=80')->assertOk()
            ->assertSee($data['en']['title'])->assertSee('$80 USD');
        $this->get('/vi/tour/?min_price=2000000&max_price=2000000')->assertOk()
            ->assertSee($data['vi']['title']);
    }
}
