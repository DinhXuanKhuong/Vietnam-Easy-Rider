<?php

namespace Tests\Feature;

use App\Enums\InquiryService;
use App\Enums\InquiryStatus;
use App\Enums\OutboxKind;
use App\Enums\OutboxState;
use App\Enums\PublishStatus;
use App\Models\Inquiry;
use App\Models\LessonService;
use App\Models\NotificationOutbox;
use App\Models\Region;
use App\Models\Rental;
use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class InquirySubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tour_inquiry_saves_db_snapshot_outbox_is_idempotent_and_does_not_send_smtp_synchronously(): void
    {
        Mail::fake();

        $region = Region::query()->create();
        $category = TourCategory::query()->create();
        $tour = Tour::query()->create([
            'region_id' => $region->id,
            'tour_category_id' => $category->id,
            'duration_days' => 2,
            'price_vnd' => 2000000,
            'price_usd' => 80,
        ]);
        $tour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $tour->translations()->create([
            'locale' => 'en',
            'slug' => 'bmt-to-da-lat',
            'title' => 'Buon Ma Thuot to Da Lat',
            'excerpt' => 'Highland route',
            'body' => 'Body',
            'start_location' => 'Buon Ma Thuot',
            'end_location' => 'Da Lat',
        ]);

        $requestId = (string) Str::uuid();
        $payload = [
            'request_id' => $requestId,
            'service' => InquiryService::Tours->value,
            'tour_id' => $tour->id,
            'name' => '<b>Alex Rider</b>',
            'email' => 'ALEX@Example.Test',
            'phone' => '+84 901 234 567',
            'start_date' => now()->addWeek()->toDateString(),
            'party_size' => 2,
            'pickup' => 'Hotel lobby',
            'message' => '<script>alert(1)</script>Two riders from Buon Ma Thuot.',
            'consent' => '1',
            // Attempted client tampering must be ignored:
            'price_vnd' => 1,
            'total' => 1,
            'cost_estimate' => ['total' => 1],
            'status' => 'confirmed',
            'snapshot' => ['title' => 'Forged Title'],
        ];

        $tourUrl = '/en/contact?service=tours&tour-id='.$tour->id;
        $this->get($tourUrl)->assertOk()
            ->assertSee('Pickup in Buon Ma Thuot. Drop-off in Da Lat.')
            ->assertSee('name="pickup"', false)
            ->assertDontSee('name="end_date"', false);

        $this->from($tourUrl)->post('/en/inquiries', [...$payload, 'riding_format' => 'self_riding'])
            ->assertRedirect($tourUrl)->assertSessionHasErrors('riding_format');

        $this->get($tourUrl)->assertOk()
            ->assertSee('name="pickup" type="text" value="Hotel lobby"', false)
            ->assertSee('name="tour_id" value="'.$tour->id.'"', false);

        foreach ([-1, 1.5, 21] as $invalid) {
            $this->from($tourUrl)->post('/en/inquiries', [...$payload, 'party_size' => $invalid])
                ->assertRedirect($tourUrl)->assertSessionHasErrors('party_size');
        }

        $response = $this->post('/en/inquiries', $payload);
        $response->assertRedirect('/en/contact')
            ->assertSessionHas('inquiry_received', true)
            ->assertSessionHas('inquiry_reference');

        // Duplicate submit with same request_id must not create a second inquiry or duplicate outbox rows.
        $this->post('/en/inquiries', $payload)
            ->assertRedirect('/en/contact')
            ->assertSessionHas('inquiry_received', true);

        $this->assertDatabaseCount('inquiries', 1);
        $this->assertDatabaseCount('notification_outbox', 2);

        $inquiry = Inquiry::query()->with('outboxEntries')->firstOrFail();
        $this->assertSame($requestId, $inquiry->request_id);
        $this->assertMatchesRegularExpression('/\AVER-\d{8}-[A-Z0-9]{6}\z/', (string) $inquiry->public_reference);
        $this->assertSame(InquiryService::Tours, $inquiry->service);
        $this->assertSame(InquiryStatus::New, $inquiry->status);
        $this->assertSame($tour->id, $inquiry->tour_id);
        $this->assertSame('Alex Rider', $inquiry->name);
        $this->assertSame('alex@example.test', $inquiry->email);
        $this->assertSame('+84 901 234 567', $inquiry->phone);
        $this->assertSame(2, $inquiry->party_size);
        $this->assertSame('Hotel lobby', $inquiry->snapshot['details']['pickup']);
        $this->assertSame('Da Lat', $inquiry->serviceDetails()['Tour drop-off']);
        $this->assertSame('alert(1)Two riders from Buon Ma Thuot.', $inquiry->message);

        // Snapshot came from DB, not from browser tampering.
        $this->assertSame('tour', $inquiry->snapshot['entity'] ?? null);
        $this->assertSame($tour->id, $inquiry->snapshot['entity_id'] ?? null);
        $this->assertSame('Buon Ma Thuot to Da Lat', $inquiry->snapshot['title'] ?? null);
        $this->assertSame(2000000, $inquiry->snapshot['price_vnd'] ?? null);
        $estimate = $inquiry->snapshot['cost_estimate'];
        ksort($estimate);
        $this->assertSame([
            'converted' => false, 'currency' => 'USD', 'daily_rate' => 80, 'days' => 2, 'guests' => 2, 'total' => 320,
        ], $estimate);

        // Mutating tour price/title later does not affect saved inquiry snapshot.
        $tour->update(['price_vnd' => 3500000]);
        $tour->translations()->where('locale', 'en')->update(['title' => 'Renamed Tour']);
        $this->assertSame('Buon Ma Thuot to Da Lat', $inquiry->fresh()->snapshot['title'] ?? null);
        $this->assertSame(2000000, $inquiry->fresh()->snapshot['price_vnd'] ?? null);

        // Outbox has pending admin + guest acknowledgement entries, and zero synchronous SMTP calls happened.
        $kinds = $inquiry->outboxEntries->pluck('kind')->map->value->sort()->values()->all();
        $this->assertSame([OutboxKind::AdminNewInquiry->value, OutboxKind::GuestAcknowledgement->value], $kinds);
        $this->assertTrue($inquiry->outboxEntries->every(fn (NotificationOutbox $entry): bool => $entry->state === OutboxState::Pending && $entry->attempts === 0));
        Mail::assertNothingSent();

        // Redirect page shows localized confirmation with reference code.
        $this->get('/en/contact')
            ->assertOk()
            ->assertSee('Your inquiry has been received.')
            ->assertSee($inquiry->public_reference);
    }

    public function test_custom_itinerary_validates_retries_and_preserves_localized_choices(): void
    {
        Mail::fake();
        foreach (['en' => 'plan-your-tour', 'vi' => 'thiet-ke-hanh-trinh'] as $locale => $slug) {
            $page = '/'.$locale.'/'.$slug;
            $url = '/'.$locale.'/inquiries';
            $this->get($page)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertSee('data-tour-planner', false);
            $this->get('/'.$locale)->assertOk()->assertSee($page);

            $fixture = [
                'request_id' => (string) Str::uuid(),
                'service' => 'tours',
                'planner' => '1',
                'planner_destination' => 'other',
                'planner_other' => 'Dak Nong test destination',
                'planner_duration' => '4-5',
                'planner_interests' => ['coffee', 'mountains', 'photography'],
                'name' => 'Planner test guest',
                'email' => 'planner@example.test',
                'riding_format' => 'easy_rider',
                'party_size' => 3,
                'start_date' => now()->addWeek()->toDateString(),
                'consent' => '1',
            ];
            $this->post($url, [...$fixture, 'start_date' => now()->subDay()->toDateString(), 'name' => '', 'planner_other' => '<b></b>', 'planner_interests' => ['not-a-choice']])
                ->assertRedirect($page)->assertSessionHasErrors(['start_date', 'name', 'planner_other', 'planner_interests.0']);
            $this->get($page)->assertOk()->assertSee('value="4-5" required checked', false)->assertDontSee('http://planner@example.test');

            $this->post($url, $fixture)->assertRedirect($page)->assertSessionHas('inquiry_received', true);
            $this->post($url, $fixture)->assertRedirect($page)->assertSessionHas('inquiry_received', true);
            $this->get($page)->assertOk()->assertSee('VER-')->assertDontSee('data-tour-planner', false);

            $inquiry = Inquiry::query()->where('request_id', $fixture['request_id'])->sole();
            $this->assertNull($inquiry->tour_id);
            $this->assertSame(3, $inquiry->party_size);
            $this->assertSame('4-5', $inquiry->snapshot['details']['custom_plan']['duration']);
            $this->assertCount(2, $inquiry->outboxEntries);
            $this->assertContains('Dak Nong test destination', $inquiry->serviceDetails());
            $this->assertContains($locale === 'en' ? 'Coffee, Mountain passes, Photography' : 'Cà phê, Cung đường đèo, Chụp ảnh', $inquiry->serviceDetails());
        }

        $this->assertDatabaseCount('inquiries', 2);
        $this->assertDatabaseCount('notification_outbox', 4);
        Mail::assertNothingSent();
    }

    public function test_rental_lessons_and_phone_only_general_inquiries_work_with_proper_snapshots_and_outbox(): void
    {
        // 1. Rental inquiry with start_date and end_date.
        $rental = Rental::query()->create(['price_vnd' => 350000]);
        $rental->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $rental->translations()->create(['locale' => 'vi', 'slug' => 'xr150l', 'title' => 'Honda XR150L', 'excerpt' => 'Xe côn tay', 'body' => 'Body']);

        $this->post('/vi/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::Hire->value,
            'rental_id' => $rental->id,
            'name' => 'Minh Nguyen',
            'email' => 'minh@example.test',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'message' => 'Muốn thuê 3 ngày.',
            'pickup' => 'Tại văn phòng',
            'experience' => 'beginner',
            'consent' => '1',
        ])->assertRedirect('/vi/lien-he')->assertSessionHas('inquiry_received', true);

        $rentalInquiry = Inquiry::query()->where('rental_id', $rental->id)->firstOrFail();
        $this->assertSame('rental', $rentalInquiry->snapshot['entity'] ?? null);
        $this->assertSame('Honda XR150L', $rentalInquiry->snapshot['title'] ?? null);
        $this->assertSame(350000, $rentalInquiry->snapshot['price_vnd'] ?? null);
        $this->assertSame(['pickup' => 'Tại văn phòng'], $rentalInquiry->snapshot['details']);

        // 2. Lessons inquiry snapshots published LessonService.
        $lesson = LessonService::query()->create(['price_vnd' => 500000]);
        $lesson->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $lesson->translations()->create(['locale' => 'en', 'title' => 'Manual Clutch Course', 'body' => 'Details', 'price_unit_label' => 'session']);

        $this->post('/en/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::Lessons->value,
            'name' => 'Sam Lee',
            'email' => 'sam@example.test',
            'message' => 'Beginner lesson next week.',
            'experience' => 'beginner',
            'party_size' => 2,
            'consent' => '1',
        ])->assertRedirect('/en/contact');

        $lessonInquiry = Inquiry::query()->where('service', InquiryService::Lessons->value)->firstOrFail();
        $this->assertSame('lesson', $lessonInquiry->snapshot['entity'] ?? null);
        $this->assertSame('Manual Clutch Course', $lessonInquiry->snapshot['title'] ?? null);
        $this->assertSame(500000, $lessonInquiry->snapshot['price_vnd'] ?? null);
        $this->assertSame(['Riding experience' => 'First time or beginner'], $lessonInquiry->serviceDetails());

        // 3. General inquiry with phone-only (no email) creates ONLY admin_new_inquiry outbox entry.
        $this->post('/en/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::General->value,
            'name' => 'Phone Guest',
            'phone' => '+61 412 345 678',
            'message' => 'Please message me on WhatsApp.',
            'start_date' => 'not relevant',
            'party_size' => -3,
            'pickup' => 'Not relevant',
            'consent' => '1',
        ])->assertRedirect('/en/contact');

        $generalInquiry = Inquiry::query()->where('service', InquiryService::General->value)->with('outboxEntries')->firstOrFail();
        $this->assertNull($generalInquiry->email);
        $this->assertNull($generalInquiry->start_date);
        $this->assertNull($generalInquiry->party_size);
        $this->assertSame([], $generalInquiry->serviceDetails());
        $this->assertSame('+61 412 345 678', $generalInquiry->phone);
        $this->assertCount(1, $generalInquiry->outboxEntries);
        $this->assertSame(OutboxKind::AdminNewInquiry, $generalInquiry->outboxEntries->first()->kind);
    }

    public function test_invalid_unpublished_mismatched_dates_honeypot_and_missing_contact_are_rejected_without_saving(): void
    {
        $region = Region::query()->create();
        $category = TourCategory::query()->create();
        $draftTour = Tour::query()->create(['region_id' => $region->id, 'tour_category_id' => $category->id, 'duration_days' => 2]);
        $publishedTour = Tour::query()->create(['region_id' => $region->id, 'tour_category_id' => $category->id, 'duration_days' => 2]);
        $publishedTour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $publishedRental = Rental::query()->create(['price_vnd' => 300000]);
        $publishedRental->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();

        $base = [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::Tours->value,
            'name' => 'Test Rider',
            'email' => 'test@example.test',
            'message' => 'Testing validation.',
            'consent' => '1',
        ];

        // Draft tour rejected.
        $this->from('/en/contact')->post('/en/inquiries', [...$base, 'tour_id' => $draftTour->id])
            ->assertRedirect('/en/contact')->assertSessionHasErrors('tour_id');

        // Mismatched service type (rental_id with service=tours) rejected.
        $this->from('/en/contact')->post('/en/inquiries', [...$base, 'rental_id' => $publishedRental->id])
            ->assertRedirect('/en/contact')->assertSessionHasErrors('rental_id');

        // Both tour_id and rental_id rejected.
        $this->from('/en/contact')->post('/en/inquiries', [...$base, 'tour_id' => $publishedTour->id, 'rental_id' => $publishedRental->id])
            ->assertRedirect('/en/contact')->assertSessionHasErrors('service');

        // Past start_date and end_date before start_date rejected.
        $this->from('/en/contact')->post('/en/inquiries', [
            ...$base,
            'service' => InquiryService::Hire->value,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ])->assertRedirect('/en/contact')->assertSessionHasErrors(['start_date', 'end_date']);

        // Missing both email and phone rejected.
        $noContact = $base;
        unset($noContact['email']);
        $this->from('/en/contact')->post('/en/inquiries', $noContact)
            ->assertRedirect('/en/contact')->assertSessionHasErrors(['email', 'phone']);

        // Phone without international + country code rejected.
        $this->from('/en/contact')->post('/en/inquiries', [...$noContact, 'phone' => '0901234567'])
            ->assertRedirect('/en/contact')->assertSessionHasErrors('phone');

        // Filled honeypot rejected.
        $this->from('/en/contact')->post('/en/inquiries', [...$base, 'website' => 'https://spam.example'])
            ->assertRedirect('/en/contact')->assertSessionHasErrors('website');

        $this->assertDatabaseCount('inquiries', 0);
        $this->assertDatabaseCount('notification_outbox', 0);
    }

    public function test_inquiry_endpoint_enforces_rate_limit(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post('/en/inquiries', [
                'request_id' => (string) Str::uuid(),
                'service' => InquiryService::General->value,
                'name' => 'Rate Test',
                'email' => 'rate@example.test',
                'message' => 'Hello '.$i,
                'consent' => '1',
            ])->assertRedirect('/en/contact');
        }

        $this->post('/en/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::General->value,
            'name' => 'Rate Test',
            'email' => 'rate@example.test',
            'message' => 'Too many',
            'consent' => '1',
        ])->assertTooManyRequests();
    }
}
