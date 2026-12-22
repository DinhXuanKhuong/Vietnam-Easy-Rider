<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SiteFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_is_default_and_both_languages_render(): void
    {
        $this->get('/')->assertRedirect('/en');
        $enHome = $this->get('/en/')->assertOk()->assertSee('Motorbike tours from Buon Ma Thuot.')
            ->assertSee('src="/site-preview/media/about-easy-rider-archive.png" alt="Archival photo of Easy Rider guides carrying passengers on classic motorbikes"', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $enHtml = $enHome->getContent();
        $this->assertLessThan(
            strpos($enHtml, 'href="/en/tours/"'),
            strpos($enHtml, 'href="/en/about/"'),
            'About navigation link must appear before Tours.',
        );
        $this->get('/en/search/')->assertOk()
            ->assertSee('search-browse-card')
            ->assertSee('browse-chip');
        $this->get('/vi/')->assertOk()->assertSee('Tour xe máy từ Buôn Ma Thuột.')
            ->assertSee('src="/site-preview/media/about-easy-rider-archive.png" alt="Ảnh tư liệu hướng dẫn viên Easy Rider chở du khách trên những chiếc xe máy cổ điển"', false);
        $this->get('/en/tours/buon-ma-thuot-to-hoi-an/')->assertOk()->assertSee('/vi/tour/buon-ma-thuot-di-hoi-an/');
        $this->get('/vi/tour/missing')->assertNotFound();
        $this->get('/fr/')->assertNotFound();
    }

    public function test_local_catalog_directions_and_contact_links(): void
    {
        $page = $this->get('/en/tours')->assertOk()->assertSee('Destination')->assertSee('Duration');
        foreach (['da-lat', 'nha-trang', 'hoi-an', 'mui-ne', 'saigon', 'mekong-delta'] as $destination) {
            $page->assertSee('/en/tours/buon-ma-thuot-to-'.$destination.'/');
            $this->get('/en/tours/buon-ma-thuot-to-'.$destination)->assertOk()->assertSee('Suggested itinerary');
            $this->get('/vi/tour/buon-ma-thuot-di-'.$destination)->assertOk()->assertSee('Lịch trình gợi ý');
        }
        $this->get('/en/tours/buon-ma-thuot-countryside')->assertOk();
        $this->get('/en/contact?service=tours&tour=hoi-an')->assertOk()
            ->assertSee('I’m interested in this route: Buon Ma Thuot to Hoi An.')
            ->assertSee('tel:+84772219890')
            ->assertSee('https://wa.me/84772219890')
            ->assertSee('https://zalo.me/84772219890')
            ->assertSee('WeChat')
            ->assertSee('https://www.instagram.com/vietnam_dalat_easyrider/');
        $this->get('/en/contact?service=tours&tour%5B%5D=unknown')->assertOk()
            ->assertDontSee('I’m interested in this route:');
    }

    public function test_localized_shell_links_to_matching_pages_and_preserves_contact_context(): void
    {
        foreach ([
            'en/motorbike-rental/crf300l' => 'vi/thue-xe/crf300l',
            'en/blog/planning-a-buon-ma-thuot-ride' => 'vi/blog/chuan-bi-chuyen-di-buon-ma-thuot',
            'en/riding-lessons' => 'vi/day-lai-xe',
            'en/about' => 'vi/gioi-thieu',
        ] as $english => $vietnamese) {
            $this->get('/'.$english)->assertOk()->assertSee('<html lang="en">', false)
                ->assertSee('data-language-switch href="/'.$vietnamese.'/"', false)
                ->assertSee('href="#content"', false)
                ->assertSee('<main id="content" tabindex="-1">', false);
            $this->get('/'.$vietnamese)->assertOk()->assertSee('<html lang="vi">', false)
                ->assertSee('data-language-switch href="/'.$english.'/"', false);
        }

        $this->get('/en/contact/?service=tours&tour=da-lat')->assertOk()
            ->assertSee('data-language-switch href="/vi/lien-he?service=tours&amp;tour=da-lat"', false)
            ->assertSee('hreflang="vi" href="/vi/lien-he/"', false);
        $this->get('/vi/lien-he/?service=tours&tour=da-lat')->assertOk()
            ->assertSee('Buôn Ma Thuột đi Đà Lạt')
            ->assertSee('data-language-switch href="/en/contact?service=tours&amp;tour=da-lat"', false);
        $this->get('/vi/lien-he/?service[]=hire&tour[]=da-lat')->assertOk()
            ->assertSee('data-language-switch href="/en/contact"', false);
    }

    public function test_vietnamese_form_validates_in_its_route_language(): void
    {
        $this->from('/vi/lien-he')->post('/vi/inquiries', [])->assertRedirect('/vi/lien-he')
            ->assertSessionHasErrors(['email' => 'Vui lòng nhập Email.']);
        $this->assertSame('en', app()->getLocale());
    }

    public function test_sample_tour_uses_owner_branding_and_bilingual_itinerary(): void
    {
        $this->get('/en/tours/buon-ma-thuot-to-da-lat')->assertOk()
            ->assertSee('/site-preview/media/vietnam-easy-rider-logo.png')
            ->assertSee('2 days, 1 night')
            ->assertSee('Dray Nur / Dray Sap')
            ->assertSee('Tour rate')
            ->assertSee('USD 75 / person / day')
            ->assertSee('Hotel accommodation')
            ->assertSee('Admission fees for sightseeing stops')
            ->assertSee('at least 10 days before departure')
            ->assertSee('No deposit or advance payment is required.')
            ->assertDontSee('2.000.000')
            ->assertDontSee('a quote for your dates');

        $this->get('/vi/tour/buon-ma-thuot-di-da-lat')->assertOk()
            ->assertSee('2 ngày, 1 đêm')
            ->assertSee('Tà Nung')
            ->assertSee('Giá tour')
            ->assertSee('2.000.000 ₫ / người / ngày')
            ->assertSee('Phòng khách sạn')
            ->assertSee('Vé vào cửa các điểm tham quan')
            ->assertSee('ít nhất 10 ngày so với ngày khởi hành')
            ->assertSee('Không cần đặt cọc hoặc thanh toán trước.')
            ->assertDontSee('USD 75');

        $this->get('/en/tours/buon-ma-thuot-to-nha-trang')->assertOk()
            ->assertDontSee('Tour rate')
            ->assertDontSee('No deposit or advance payment is required.');
    }

    public function test_contact_contains_csrf_and_persists_each_request_once(): void
    {
        $this->get('/vi/lien-he/?service=hire')->assertOk()
            ->assertSee('name="_token"', false)->assertSee('Gửi yêu cầu');
        $form = $this->inquiryData();

        $this->post('/vi/inquiries', $form)->assertRedirect('/vi/lien-he')->assertSessionHas('inquiry_received');
        $this->post('/vi/inquiries', $form)->assertRedirect('/vi/lien-he');
        $this->get('/vi/lien-he')->assertOk()->assertSee('Yêu cầu của bạn đã được tiếp nhận.');
        $this->assertDatabaseCount('inquiries', 1);
        $this->assertDatabaseHas('inquiries', [
            'request_id' => $form['request_id'],
            'locale' => 'vi',
            'email' => $form['email'],
            'service' => 'hire',
        ]);
    }

    public function test_invalid_service_email_and_missing_consent_are_rejected(): void
    {
        $this->from('/en/contact')->post('/en/inquiries', [
            ...$this->inquiryData(),
            'service' => 'invalid',
            'email' => 'invalid',
            'consent' => '',
        ])->assertRedirect('/en/contact')->assertSessionHasErrors(['service', 'email', 'consent']);
        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_only_admins_can_read_inquiries_in_filament(): void
    {
        $this->post('/en/inquiries', $this->inquiryData())->assertRedirect('/en/contact');
        $this->get('/admin/inquiries')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/inquiries')->assertForbidden();
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($owner)->get('/admin/inquiries')->assertOk()->assertSee(Inquiry::firstOrFail()->email);
    }

    private function inquiryData(): array
    {
        return [
            'request_id' => (string) Str::uuid(),
            'service' => 'hire',
            'name' => 'Sample Rider',
            'email' => 'rider@example.test',
            'message' => 'I would like to plan a trip.',
            'consent' => '1',
        ];
    }
}
