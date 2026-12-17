<?php

namespace Tests\Feature;

use App\Actions\ManageInquiry;
use App\Actions\ManageSiteSettings;
use App\Enums\AdminRole;
use App\Enums\InquiryService;
use App\Enums\InquiryStatus;
use App\Enums\OutboxState;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Filament\Resources\InquiryResource\Pages\ListInquiries;
use App\Models\Inquiry;
use App\Models\LessonService;
use App\Models\NotificationOutbox;
use App\Models\Page;
use App\Models\Region;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourPublicSlug;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class InquiryEndToEndSmokeTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<Email> */
    private array $sentMessages = [];

    private int $remainingFailures = 0;

    private ?\Throwable $failureException = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sentMessages = [];
        $this->remainingFailures = 0;
        $this->failureException = null;

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        config([
            'mail.from.address' => 'no-reply@vietnameasyrider.test',
            'mail.from.name' => 'Vietnam Easy Rider',
            'notifications.admin_recipients' => ['owner-inbox@vietnameasyrider.test'],
            'notifications.max_attempts' => 4,
            'notifications.backoff_seconds' => [60, 300, 900],
        ]);

        $this->registerFlakyTransport();
    }

    public function test_direct_contact_ctas_validate_hosts_omit_pii_and_render_on_public_pages_only(): void
    {
        $owner = User::factory()->create(['name' => 'Owner Smoke', 'admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        // 1. Unofficial WhatsApp/Zalo hosts and query-bearing URLs must be rejected.
        foreach ([
            ['whatsapp_url' => 'https://evil.example/84901234567', 'zalo_url' => 'https://evil.example/zalo'],
            ['whatsapp_url' => 'https://wa.me/84901234567?text=guest-pii', 'zalo_url' => 'https://zalo.me/84901234567?phone=123'],
        ] as $invalidContact) {
            try {
                app(ManageSiteSettings::class)->save($owner, ['contact' => $invalidContact]);
                $this->fail('Invalid WhatsApp/Zalo URL should be rejected.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('contact.whatsapp_url', $error->errors());
                $this->assertArrayHasKey('contact.zalo_url', $error->errors());
            }
        }

        // 2. Save official direct contact settings.
        app(ManageSiteSettings::class)->save($owner, [
            'contact' => [
                'phone' => '+84 901 234 567',
                'email' => 'booking@vietnameasyrider.test',
                'whatsapp_url' => 'https://wa.me/84901234567',
                'zalo_url' => 'https://zalo.me/84901234567',
            ],
        ]);

        [$tour, $rental, $lesson] = $this->seedPublishedServicesAndContactPage();

        // 3. Visit public EN/VI service and contact pages with injected PII query params.
        $piiQuery = '?email=secret-pii@guest.test&phone=%2B84999888777&name=SecretGuest';

        $tourResponse = $this->get('/en/tours/central-highlands-ride'.$piiQuery)->assertOk();
        $tourResponse
            ->assertSee('data-service-actions hidden', false)
            ->assertSee('form="tour-booking-form"', false)
            ->assertSee('https://wa.me/84901234567?text=', false)
            ->assertSee(rawurlencode('Central Highlands Ride'), false)
            ->assertSee('https://zalo.me/84901234567"', false)
            ->assertSee('tel:+84901234567', false)
            ->assertSee('mailto:booking@vietnameasyrider.test?subject=', false)
            ->assertDontSee('secret-pii@guest.test')
            ->assertDontSee('84999888777')
            ->assertDontSee('SecretGuest');

        $rentalResponse = $this->get('/vi/thue-xe/honda-xr150l'.$piiQuery)->assertOk();
        $rentalResponse
            ->assertSee('data-service-actions hidden', false)
            ->assertSee('rental-id='.$rental->id)
            ->assertSee('https://wa.me/84901234567?text=', false)
            ->assertSee(rawurlencode('Honda XR150L'), false)
            ->assertSee('https://zalo.me/84901234567"', false)
            ->assertSee('tel:+84901234567', false)
            ->assertSee('mailto:booking@vietnameasyrider.test?subject=', false)
            ->assertDontSee('secret-pii@guest.test')
            ->assertDontSee('84999888777')
            ->assertDontSee('SecretGuest');

        $lessonResponse = $this->get('/en/riding-lessons'.$piiQuery)->assertOk();
        $lessonResponse
            ->assertSee('data-service-actions hidden', false)
            ->assertSee('https://wa.me/84901234567?text=', false)
            ->assertSee(rawurlencode('Manual Clutch Training'), false)
            ->assertSee('https://zalo.me/84901234567"', false)
            ->assertSee('tel:+84901234567', false)
            ->assertDontSee('secret-pii@guest.test');

        $contactResponse = $this->get('/en/contact?service=tours&tour-id='.$tour->id.'&email=secret-pii@guest.test&name=SecretGuest')->assertOk();
        $contactResponse
            ->assertDontSee('data-service-actions', false)
            ->assertSee('https://wa.me/84901234567?text=', false)
            ->assertSee('https://zalo.me/84901234567"', false)
            ->assertSee('tel:+84901234567', false)
            ->assertSee('mailto:booking@vietnameasyrider.test?subject=', false)
            ->assertDontSee('secret-pii@guest.test')
            ->assertDontSee('SecretGuest');

        // 4. Draft preview routes must NOT render direct-contact-cta external links.
        $region = Region::query()->firstOrFail();
        $category = TourCategory::query()->firstOrFail();
        $draftTour = Tour::query()->create([
            'region_id' => $region->id,
            'tour_category_id' => $category->id,
            'duration_days' => 2,
        ]);
        $draftTour->translations()->create([
            'locale' => 'en',
            'slug' => 'secret-draft-tour',
            'title' => 'Secret Draft Tour',
            'excerpt' => 'Draft',
            'body' => 'Body',
        ]);

        $previewUrl = URL::temporarySignedRoute('filament.admin.tours.preview', now()->addMinutes(30), [
            'tour' => $draftTour,
            'locale' => 'en',
        ]);

        $this->actingAs($owner)
            ->get($previewUrl)
            ->assertOk()
            ->assertSee('Secret Draft Tour')
            ->assertDontSee('direct-contact-cta')
            ->assertDontSee('data-service-actions', false);
    }

    public function test_all_four_inquiry_flows_invalid_rental_dates_smtp_retry_and_inbox_rbac(): void
    {
        $owner = User::factory()->create(['name' => 'Owner Verifier', 'admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $editor = User::factory()->create(['name' => 'Editor Verifier', 'admin_role' => AdminRole::Editor]);

        [$tour, $rental] = $this->seedPublishedServicesAndContactPage();

        // Flow 1: General Contact (EN).
        $this->get('/en/contact')->assertOk();
        $this->post('/en/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::General->value,
            'name' => 'General Guest',
            'email' => 'general-guest@example.test',
            'message' => 'General route question from EN contact page.',
            'consent' => '1',
        ])->assertRedirect('/en/contact')->assertSessionHas('inquiry_received', true);

        // Flow 2: Tour detail CTA -> Contact -> Inquiry (EN).
        $tourContactLink = '/en/contact?service=tours&tour-id='.$tour->id;
        $this->get('/en/tours/central-highlands-ride')
            ->assertOk()
            ->assertSee('action="/en/contact#inquiry-start" method="get"', false)
            ->assertSee('name="service" value="tours"', false)
            ->assertSee('name="tour-id" value="'.$tour->id.'"', false);
        $this->get($tourContactLink)
            ->assertOk()
            ->assertSee('Central Highlands Ride');
        $this->post('/en/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::Tours->value,
            'tour_id' => $tour->id,
            'name' => 'Tour Guest',
            'email' => 'tour-guest@example.test',
            'start_date' => now()->addDays(10)->toDateString(),
            'party_size' => 2,
            'message' => 'Booking Central Highlands Ride for two riders.',
            'pickup' => 'Hotel lobby test',
            'consent' => '1',
        ])->assertRedirect('/en/contact')->assertSessionHas('inquiry_received', true);

        // Flow 3: Rental detail CTA -> Contact -> invalid rental dates rejected -> valid rental inquiry saved (VI).
        $rentalContactLink = '/vi/lien-he?service=hire&rental-id='.$rental->id;
        $this->get('/vi/thue-xe/honda-xr150l')
            ->assertOk()
            ->assertSee($rentalContactLink);
        $this->get($rentalContactLink)
            ->assertOk()
            ->assertSee('Honda XR150L');

        $invalidRentalPayloads = [
            // Past start_date
            [
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'errors' => ['start_date'],
            ],
            // end_date before start_date
            [
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(3)->toDateString(),
                'errors' => ['end_date'],
            ],
            // end_date without start_date
            [
                'end_date' => now()->addDays(4)->toDateString(),
                'errors' => ['start_date'],
            ],
            // malformed date
            [
                'start_date' => 'not-a-date',
                'end_date' => '2026-99-99',
                'errors' => ['start_date', 'end_date'],
            ],
        ];

        foreach ($invalidRentalPayloads as $case) {
            $expectedErrors = $case['errors'];
            unset($case['errors']);

            $this->from($rentalContactLink)->post('/vi/inquiries', [
                'request_id' => (string) Str::uuid(),
                'service' => InquiryService::Hire->value,
                'rental_id' => $rental->id,
                'name' => 'Invalid Date Rider',
                'email' => 'invalid-dates@example.test',
                'message' => 'Trying invalid rental dates.',
                'consent' => '1',
                ...$case,
            ])->assertRedirect($rentalContactLink)->assertSessionHasErrors($expectedErrors);
        }

        // Valid rental submission succeeds.
        $this->post('/vi/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::Hire->value,
            'rental_id' => $rental->id,
            'name' => 'Rental Guest',
            'email' => 'rental-guest@example.test',
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'message' => 'Thuê Honda XR150L trong 3 ngày.',
            'pickup' => 'Văn phòng thử nghiệm',
            'consent' => '1',
        ])->assertRedirect('/vi/lien-he')->assertSessionHas('inquiry_received', true);

        // Flow 4: Lessons detail CTA -> Contact -> Inquiry (VI).
        $lessonContactLink = '/vi/lien-he?service=lessons';
        $this->get('/vi/day-lai-xe')
            ->assertOk()
            ->assertSee($lessonContactLink);
        $this->get($lessonContactLink)->assertOk();
        $this->post('/vi/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::Lessons->value,
            'name' => 'Lesson Guest',
            'email' => 'lesson-guest@example.test',
            'message' => 'Đăng ký khoá học xe côn tay cuối tuần.',
            'experience' => 'beginner',
            'consent' => '1',
        ])->assertRedirect('/vi/lien-he')->assertSessionHas('inquiry_received', true);

        // Verify exact 4 inquiries saved with accurate service types and snapshots; 0 synchronous emails sent.
        $this->assertDatabaseCount('inquiries', 4);
        $this->assertDatabaseCount('notification_outbox', 8);
        $this->assertCount(0, $this->sentMessages);

        $generalInquiry = Inquiry::query()->where('service', InquiryService::General->value)->sole();
        $tourInquiry = Inquiry::query()->where('service', InquiryService::Tours->value)->sole();
        $rentalInquiry = Inquiry::query()->where('service', InquiryService::Hire->value)->sole();
        $lessonInquiry = Inquiry::query()->where('service', InquiryService::Lessons->value)->sole();

        $this->assertSame('general', $generalInquiry->snapshot['entity'] ?? null);
        $this->assertSame($tour->id, $tourInquiry->tour_id);
        $this->assertSame('Central Highlands Ride', $tourInquiry->snapshot['title'] ?? null);
        $this->assertSame($rental->id, $rentalInquiry->rental_id);
        $this->assertSame('Honda XR150L', $rentalInquiry->snapshot['title'] ?? null);
        $this->assertSame('lesson', $lessonInquiry->snapshot['entity'] ?? null);
        $this->assertSame('Khoá học xe côn tay', $lessonInquiry->snapshot['title'] ?? null);

        // Simulate SMTP outage on first cron tick, then recovery on second tick via database queue.
        config(['queue.default' => 'database']);
        $this->remainingFailures = 8;
        $this->failureException = new TransportException('Connection refused to smtp.staging.test:465');

        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $this->artisan('queue:work', [
            '--stop-when-empty' => true,
            '--max-time' => 40,
            '--tries' => 3,
            '--timeout' => 25,
        ])->assertExitCode(0);

        // All 4 inquiries intact; all 8 outbox entries backed off with safe error code.
        $this->assertDatabaseCount('inquiries', 4);
        $this->assertCount(0, $this->sentMessages);
        $this->assertSame(8, NotificationOutbox::query()
            ->where('state', OutboxState::Pending->value)
            ->where('attempts', 1)
            ->where('last_error_code', 'SMTP_CONNECTION_FAILED')
            ->count());

        // SMTP recovers -> travel past 60s backoff -> all 8 notifications sent cleanly.
        $this->travel(65)->seconds();
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $this->artisan('queue:work', [
            '--stop-when-empty' => true,
            '--max-time' => 40,
            '--tries' => 3,
            '--timeout' => 25,
        ])->assertExitCode(0);

        $this->assertCount(8, $this->sentMessages);
        foreach (['Hotel lobby test', 'Văn phòng thử nghiệm', 'Lần đầu hoặc mới học'] as $detail) {
            $this->assertCount(2, array_filter($this->sentMessages, fn ($mail) => str_contains($mail->getTextBody(), $detail)));
        }
        $this->assertSame(8, NotificationOutbox::query()->where('state', OutboxState::Sent->value)->count());
        foreach ($this->sentMessages as $message) {
            $this->assertSame('no-reply@vietnameasyrider.test', $message->getFrom()[0]->getAddress());
        }

        // Inbox RBAC: Editor denied via HTTP and domain actions.
        $this->actingAs($editor)->get('/admin/inquiries')->assertForbidden();
        $this->actingAs($editor)->get('/admin/inquiries/'.$tourInquiry->id)->assertForbidden();
        try {
            app(ManageInquiry::class)->transition($editor, $tourInquiry, InquiryStatus::Contacted);
            $this->fail('Editor must not mutate inquiries.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // Owner filters all 4 service types in Filament inbox and updates status with PII-free audit.
        $this->actingAs($owner);
        Livewire::test(ListInquiries::class)
            ->assertCanSeeTableRecords([$generalInquiry, $tourInquiry, $rentalInquiry, $lessonInquiry])
            ->filterTable('service', InquiryService::General->value)
            ->assertCanSeeTableRecords([$generalInquiry])
            ->assertCanNotSeeTableRecords([$tourInquiry, $rentalInquiry, $lessonInquiry])
            ->filterTable('service', InquiryService::Tours->value)
            ->assertCanSeeTableRecords([$tourInquiry])
            ->filterTable('service', InquiryService::Hire->value)
            ->assertCanSeeTableRecords([$rentalInquiry])
            ->filterTable('service', InquiryService::Lessons->value)
            ->assertCanSeeTableRecords([$lessonInquiry]);

        app(ManageInquiry::class)->transition($owner, $tourInquiry, InquiryStatus::Contacted);
        $audit = DB::table('audit_logs')
            ->where('entity_id', $tourInquiry->id)
            ->where('action', 'inquiry.transition')
            ->first();
        $this->assertNotNull($audit);
        $decoded = json_decode((string) $audit->safe_changes, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($tourInquiry->public_reference, $decoded['ref'] ?? null);
        $this->assertStringNotContainsString('tour-guest@example.test', (string) $audit->safe_changes);
        $this->assertStringNotContainsString('Tour Guest', (string) $audit->safe_changes);
    }

    /** @return array{0: Tour, 1: Rental, 2: LessonService} */
    private function seedPublishedServicesAndContactPage(): array
    {
        $region = Region::query()->create();
        $category = TourCategory::query()->create();

        $tour = Tour::query()->create([
            'region_id' => $region->id,
            'tour_category_id' => $category->id,
            'duration_days' => 3,
            'duration_nights' => 2,
            'price_vnd' => 3200000,
        ]);
        $tour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $tour->translations()->create([
            'locale' => 'en',
            'slug' => 'central-highlands-ride',
            'title' => 'Central Highlands Ride',
            'excerpt' => 'Three days across the highlands.',
            'body' => 'Guided route details.',
        ]);
        $tour->translations()->create([
            'locale' => 'vi',
            'slug' => 'hanh-trinh-tay-nguyen',
            'title' => 'Hành trình Tây Nguyên',
            'excerpt' => 'Ba ngày khám phá Tây Nguyên.',
            'body' => 'Chi tiết lộ trình.',
        ]);
        TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => 'en', 'slug' => 'central-highlands-ride']);
        TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => 'vi', 'slug' => 'hanh-trinh-tay-nguyen']);

        $rental = Rental::query()->create(['price_vnd' => 350000]);
        $rental->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $rental->translations()->create([
            'locale' => 'en',
            'slug' => 'honda-xr150l',
            'title' => 'Honda XR150L',
            'excerpt' => 'Dual-sport motorbike',
            'body' => 'Reliable bike for highlands.',
        ]);
        $rental->translations()->create([
            'locale' => 'vi',
            'slug' => 'honda-xr150l',
            'title' => 'Honda XR150L',
            'excerpt' => 'Xe côn tay địa hình',
            'body' => 'Phù hợp đường đèo.',
        ]);
        RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => 'en', 'slug' => 'honda-xr150l']);
        RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => 'vi', 'slug' => 'honda-xr150l']);

        $lesson = LessonService::query()->create(['price_vnd' => 500000]);
        $lesson->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $lesson->translations()->create([
            'locale' => 'en',
            'title' => 'Manual Clutch Training',
            'body' => 'One-on-one riding instruction.',
            'price_unit_label' => 'session',
        ]);
        $lesson->translations()->create([
            'locale' => 'vi',
            'title' => 'Khoá học xe côn tay',
            'body' => 'Hướng dẫn 1 kèm 1 an toàn.',
            'price_unit_label' => 'buổi',
        ]);

        $contactPage = Page::query()->create(['page_key' => PageKey::Contact]);
        $contactPage->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $contactPage->translations()->create([
            'locale' => 'en',
            'title' => 'Contact Us',
            'summary' => 'Get in touch with our team.',
            'body' => '<p>We reply daily.</p>',
        ]);
        $contactPage->translations()->create([
            'locale' => 'vi',
            'title' => 'Liên hệ',
            'summary' => 'Kết nối với đội ngũ tại Buôn Ma Thuột.',
            'body' => '<p>Phản hồi mỗi ngày.</p>',
        ]);

        return [$tour, $rental, $lesson];
    }

    private function registerFlakyTransport(): void
    {
        $sent = &$this->sentMessages;
        $remaining = &$this->remainingFailures;
        $exception = &$this->failureException;

        Mail::extend('test_flaky_smoke', function () use (&$sent, &$remaining, &$exception): AbstractTransport {
            return new class($sent, $remaining, $exception) extends AbstractTransport
            {
                /** @param list<Email> $sent */
                public function __construct(
                    private array &$sent,
                    private int &$remaining,
                    private ?\Throwable &$exception,
                ) {
                    parent::__construct();
                }

                protected function doSend(SentMessage $message): void
                {
                    if ($this->remaining > 0) {
                        $this->remaining--;
                        throw $this->exception ?? new TransportException('Simulated SMTP failure');
                    }

                    $original = $message->getOriginalMessage();
                    if ($original instanceof Email) {
                        $this->sent[] = $original;
                    }
                }

                public function __toString(): string
                {
                    return 'test_flaky_smoke';
                }
            };
        });

        config([
            'mail.mailers.test_flaky_smoke' => ['transport' => 'test_flaky_smoke'],
            'mail.default' => 'test_flaky_smoke',
        ]);
        Mail::purge('test_flaky_smoke');
    }
}
