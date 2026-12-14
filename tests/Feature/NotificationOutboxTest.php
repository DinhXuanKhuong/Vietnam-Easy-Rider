<?php

namespace Tests\Feature;

use App\Actions\ManageInquiry;
use App\Actions\SubmitInquiry;
use App\Enums\AdminRole;
use App\Enums\InquiryService;
use App\Enums\Locale;
use App\Enums\OutboxKind;
use App\Enums\OutboxState;
use App\Enums\PublishStatus;
use App\Filament\Resources\InquiryResource\Pages\ViewInquiry;
use App\Models\Inquiry;
use App\Models\NotificationOutbox;
use App\Models\Region;
use App\Models\Rental;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class NotificationOutboxTest extends TestCase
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
            'notifications.stale_processing_seconds' => 300,
        ]);

        $this->registerFlakyTransport();
    }

    public function test_outbox_dispatches_and_sends_en_and_vi_notifications_with_safe_from_and_dedupe(): void
    {
        config(['notifications.admin_from_address' => 'notifications@vietnameasyrider.test']);

        $region = Region::query()->create();
        $category = TourCategory::query()->create();
        $tour = Tour::query()->create([
            'region_id' => $region->id,
            'tour_category_id' => $category->id,
            'duration_days' => 2,
            'price_vnd' => 2400000,
        ]);
        $tour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $tour->translations()->create([
            'locale' => 'en',
            'slug' => 'highland-loop',
            'title' => 'Highland Loop Tour',
            'excerpt' => 'Scenic ride',
            'body' => 'Body',
        ]);

        $rental = Rental::query()->create(['price_vnd' => 350000]);
        $rental->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subHour()])->save();
        $rental->translations()->create([
            'locale' => 'vi',
            'slug' => 'xr150l',
            'title' => 'Honda XR150L',
            'excerpt' => 'Xe côn tay',
            'body' => 'Body',
        ]);

        // 1. Submit EN tour inquiry, VI rental inquiry, and phone-only general inquiry via HTTP.
        $this->post('/en/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::Tours->value,
            'tour_id' => $tour->id,
            'name' => 'Alex Rider',
            'email' => 'alex@guest.test',
            'phone' => '+84 901 234 567',
            'message' => 'Looking forward to the Highland Loop.',
            'consent' => '1',
        ])->assertRedirect('/en/contact');

        $this->post('/vi/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::Hire->value,
            'rental_id' => $rental->id,
            'name' => 'Minh Nguyen',
            'email' => 'minh@guest.test',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'message' => 'Muốn thuê xe 2 ngày.',
            'consent' => '1',
        ])->assertRedirect('/vi/lien-he');

        $this->post('/en/inquiries', [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::General->value,
            'name' => 'Phone Only Guest',
            'phone' => '+61 412 000 999',
            'message' => 'Call me on WhatsApp.',
            'consent' => '1',
        ])->assertRedirect('/en/contact');

        // Zero synchronous mail sent during guest HTTP requests.
        $this->assertCount(0, $this->sentMessages);
        $this->assertDatabaseCount('notification_outbox', 5);

        // Dispatch via database queue and process with bounded queue:work --stop-when-empty.
        config(['queue.default' => 'database']);

        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $this->assertDatabaseCount('jobs', 5);
        $this->assertCount(0, $this->sentMessages);

        $this->artisan('queue:work', [
            '--stop-when-empty' => true,
            '--max-time' => 40,
            '--tries' => 3,
            '--timeout' => 25,
        ])->assertExitCode(0);

        $this->assertCount(5, $this->sentMessages);
        $this->assertSame(5, NotificationOutbox::query()->where('state', OutboxState::Sent->value)->count());
        $this->assertTrue(NotificationOutbox::query()->get()->every(
            fn (NotificationOutbox $row): bool => $row->attempts === 1 && $row->sent_at !== null && $row->last_error_code === null,
        ));

        // Only internal notifications use the dedicated sender.
        foreach ($this->sentMessages as $message) {
            $from = $message->getFrom();
            $this->assertCount(1, $from);
            $expectedSender = $message->getTo()[0]->getAddress() === 'owner-inbox@vietnameasyrider.test'
                ? 'notifications@vietnameasyrider.test'
                : 'no-reply@vietnameasyrider.test';
            $this->assertSame($expectedSender, $from[0]->getAddress());
        }

        // The admin notification uses a business Reply-To and an explicit guest email link.
        $enInquiry = Inquiry::query()->where('email', 'alex@guest.test')->firstOrFail();
        $enAdminMail = $this->findMessage('owner-inbox@vietnameasyrider.test', $enInquiry->public_reference);
        $this->assertNotNull($enAdminMail);
        $this->assertSame('no-reply@vietnameasyrider.test', $enAdminMail->getReplyTo()[0]->getAddress());
        $this->assertStringContainsString('href="mailto:alex@guest.test"', (string) $enAdminMail->getHtmlBody());
        $this->assertStringContainsString('mailto:alex@guest.test', (string) $enAdminMail->getTextBody());
        $this->assertStringContainsString('Highland Loop Tour', (string) $enAdminMail->getHtmlBody());
        $this->assertStringContainsString('/admin/inquiries/'.$enInquiry->id, (string) $enAdminMail->getHtmlBody());

        // Verify EN guest acknowledgement explicitly states receipt-only (not confirmed).
        $enGuestMail = $this->findMessage('alex@guest.test', $enInquiry->public_reference);
        $this->assertNotNull($enGuestMail);
        $this->assertStringContainsString('not yet a confirmed booking', (string) $enGuestMail->getHtmlBody());

        // Verify VI guest acknowledgement is localized in Vietnamese.
        $viInquiry = Inquiry::query()->where('email', 'minh@guest.test')->firstOrFail();
        $viAdminMail = $this->findMessage('owner-inbox@vietnameasyrider.test', $viInquiry->public_reference);
        $this->assertNotNull($viAdminMail);
        $this->assertStringContainsString('Gửi email cho khách', (string) $viAdminMail->getHtmlBody());
        $viGuestMail = $this->findMessage('minh@guest.test', $viInquiry->public_reference);
        $this->assertNotNull($viGuestMail);
        $this->assertStringContainsString('chưa phải xác nhận đặt chỗ chính thức', (string) $viGuestMail->getHtmlBody());
        $this->assertStringContainsString('Honda XR150L', (string) $viGuestMail->getHtmlBody());

        // A phone-only inquiry has no guest email action.
        $phoneInquiry = Inquiry::query()->whereNull('email')->firstOrFail();
        $phoneAdminMail = $this->findMessage('owner-inbox@vietnameasyrider.test', $phoneInquiry->public_reference);
        $this->assertNotNull($phoneAdminMail);
        $this->assertSame('no-reply@vietnameasyrider.test', $phoneAdminMail->getReplyTo()[0]->getAddress());
        $this->assertStringNotContainsString('mailto:', (string) $phoneAdminMail->getHtmlBody());
        $this->assertStringNotContainsString('mailto:', (string) $phoneAdminMail->getTextBody());

        // Re-running dispatcher does NOT duplicate already-sent notifications.
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertCount(5, $this->sentMessages);
    }

    public function test_smtp_failure_retries_with_exponential_backoff_and_recovers_without_losing_inquiry(): void
    {
        $inquiry = app(SubmitInquiry::class)->handle(Locale::English, [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::General->value,
            'name' => 'Recovery Guest',
            'phone' => '+84 911 222 333',
            'message' => 'Test SMTP outage recovery.',
        ]);

        // Only admin_new_inquiry row exists for phone-only inquiry.
        $entry = $inquiry->outboxEntries()->sole();
        $this->assertSame(OutboxKind::AdminNewInquiry, $entry->kind);

        // Simulate 2 SMTP auth failures containing sensitive text that MUST NOT leak into last_error_code.
        $this->remainingFailures = 2;
        $this->failureException = new TransportException('535 Authentication failed for secret-smtp@example.test');

        // Attempt 1 fails -> pending with +60s backoff and safe error code.
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $entry->refresh();
        $this->assertSame(OutboxState::Pending, $entry->state);
        $this->assertSame(1, $entry->attempts);
        $this->assertSame('SMTP_AUTH_FAILED', $entry->last_error_code);
        $this->assertStringNotContainsString('secret-smtp', (string) $entry->last_error_code);
        $this->assertNotNull($entry->next_attempt_at);
        $this->assertTrue($entry->next_attempt_at->isFuture());

        // Dispatching before backoff elapses skips the entry.
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $this->assertSame(1, $entry->fresh()->attempts);

        // Travel past 60s backoff -> attempt 2 fails -> +300s backoff.
        $this->travel(65)->seconds();
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $entry->refresh();
        $this->assertSame(OutboxState::Pending, $entry->state);
        $this->assertSame(2, $entry->attempts);
        $this->assertSame('SMTP_AUTH_FAILED', $entry->last_error_code);
        $this->assertTrue($entry->next_attempt_at->greaterThan(now()->addSeconds(250)));

        // Travel past 300s backoff -> SMTP has recovered -> attempt 3 succeeds!
        $this->travel(305)->seconds();
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $entry->refresh();
        $this->assertSame(OutboxState::Sent, $entry->state);
        $this->assertSame(3, $entry->attempts);
        $this->assertNull($entry->last_error_code);
        $this->assertNotNull($entry->sent_at);
        $this->assertCount(1, $this->sentMessages);
        $this->assertDatabaseHas('inquiries', ['id' => $inquiry->id]);
    }

    public function test_exhausting_max_attempts_marks_failed_surfaces_in_inbox_and_owner_can_retry(): void
    {
        config(['notifications.max_attempts' => 2]);

        $owner = User::factory()->create(['name' => 'Owner One', 'admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $editor = User::factory()->create(['name' => 'Editor One', 'admin_role' => AdminRole::Editor]);

        $inquiry = app(SubmitInquiry::class)->handle(Locale::English, [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::General->value,
            'name' => 'Timeout Guest',
            'phone' => '+84 900 111 222',
            'message' => 'Persistent SMTP timeout test.',
        ]);
        $entry = $inquiry->outboxEntries()->sole();

        $this->remainingFailures = 2;
        $this->failureException = new TransportException('Connection timed out after 25 seconds');

        // Attempt 1 -> pending.
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $this->assertSame(OutboxState::Pending, $entry->fresh()->state);

        // Attempt 2 -> permanently failed (bounded retries).
        $this->travel(65)->seconds();
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $entry->refresh();
        $this->assertSame(OutboxState::Failed, $entry->state);
        $this->assertSame(2, $entry->attempts);
        $this->assertNull($entry->next_attempt_at);
        $this->assertSame('SMTP_TIMEOUT', $entry->last_error_code);

        // Subsequent dispatcher runs do NOT retry failed rows.
        $this->travel(10)->minutes();
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $this->assertSame(2, $entry->fresh()->attempts);

        // Owner sees failure in Filament inbox & detail page.
        $this->actingAs($owner)
            ->get('/admin/inquiries/'.$inquiry->id)
            ->assertOk()
            ->assertSee('Failed')
            ->assertSee('SMTP_TIMEOUT');

        // Editor cannot trigger manual retry.
        try {
            app(ManageInquiry::class)->retryFailedNotifications($editor, $inquiry);
            $this->fail('Editor should not be allowed to retry inquiry notifications.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // Owner triggers manual retry via Filament ViewInquiry after SMTP recovers.
        $this->actingAs($owner);
        Livewire::test(ViewInquiry::class, ['record' => $inquiry->getRouteKey()])
            ->callAction('retryNotifications')
            ->assertHasNoActionErrors();

        $entry->refresh();
        $this->assertSame(OutboxState::Pending, $entry->state);
        $this->assertSame(0, $entry->attempts);
        $this->assertNull($entry->last_error_code);

        // Verify PII-free audit log recorded for outbox retry.
        $audit = DB::table('audit_logs')
            ->where('entity_id', $inquiry->id)
            ->where('action', 'inquiry.outbox_retry')
            ->first();
        $this->assertNotNull($audit);
        $decoded = json_decode((string) $audit->safe_changes, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($inquiry->public_reference, $decoded['ref'] ?? null);
        $this->assertSame(1, $decoded['count'] ?? null);
        $this->assertStringNotContainsString('Timeout Guest', (string) $audit->safe_changes);

        // Next dispatch delivers cleanly now that SMTP recovered.
        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $this->assertSame(OutboxState::Sent, $entry->fresh()->state);
        $this->assertCount(1, $this->sentMessages);
    }

    public function test_stale_processing_recovery_scheduler_config_and_demo_mail_command(): void
    {
        // 1. Stale processing row (simulating crashed worker) is recovered and delivered.
        $inquiry = app(SubmitInquiry::class)->handle(Locale::English, [
            'request_id' => (string) Str::uuid(),
            'service' => InquiryService::General->value,
            'name' => 'Crash Recovery Guest',
            'phone' => '+84 988 777 666',
            'message' => 'Recovered after worker crash.',
        ]);
        $entry = $inquiry->outboxEntries()->sole();
        DB::table('notification_outbox')
            ->where('id', $entry->id)
            ->update([
                'state' => OutboxState::Processing->value,
                'updated_at' => now()->subMinutes(10),
            ]);

        $this->artisan('notifications:dispatch-outbox')->assertExitCode(0);
        $this->assertSame(OutboxState::Sent, $entry->fresh()->state);
        $this->assertCount(1, $this->sentMessages);

        // 2. Verify bounded scheduler commands and retry_after > timeout.
        $events = app(Schedule::class)->events();
        $commands = array_map(static fn ($event): string => (string) $event->command, $events);

        $dispatchEvent = collect($events)->first(fn ($e): bool => str_contains((string) $e->command, 'notifications:dispatch-outbox'));
        $workerEvent = collect($events)->first(fn ($e): bool => str_contains((string) $e->command, 'queue:work'));

        $this->assertNotNull($dispatchEvent, 'Expected notifications:dispatch-outbox in schedule: '.implode('; ', $commands));
        $this->assertTrue($dispatchEvent->withoutOverlapping);
        $this->assertSame('* * * * *', $dispatchEvent->expression);

        $this->assertNotNull($workerEvent, 'Expected queue:work in schedule: '.implode('; ', $commands));
        $this->assertTrue($workerEvent->withoutOverlapping);
        $this->assertSame('* * * * *', $workerEvent->expression);
        $this->assertStringContainsString('--stop-when-empty', (string) $workerEvent->command);
        $this->assertStringContainsString('--max-time=40', (string) $workerEvent->command);
        $this->assertStringContainsString('--tries=3', (string) $workerEvent->command);
        $this->assertStringContainsString('--timeout=25', (string) $workerEvent->command);

        $this->assertGreaterThan(
            (int) config('notifications.cron_worker_timeout'),
            (int) config('queue.connections.database.retry_after'),
        );

        // 3. Verify notifications:demo-mail sends environment-tagged mail without polluting inquiries/outbox.
        $inquiriesBefore = Inquiry::query()->count();
        $outboxBefore = NotificationOutbox::query()->count();

        $this->artisan('notifications:demo-mail', [
            'to' => 'ops-staging@example.test',
            '--locale' => 'vi',
        ])->assertExitCode(0);

        $this->assertSame($inquiriesBefore, Inquiry::query()->count());
        $this->assertSame($outboxBefore, NotificationOutbox::query()->count());

        $demoMail = $this->findMessage('ops-staging@example.test', '[TESTING]');
        $this->assertNotNull($demoMail);
        $this->assertSame('no-reply@vietnameasyrider.test', $demoMail->getFrom()[0]->getAddress());
        $this->assertStringContainsString('Kiểm tra SMTP', (string) $demoMail->getSubject());
    }

    private function registerFlakyTransport(): void
    {
        $sent = &$this->sentMessages;
        $remaining = &$this->remainingFailures;
        $exception = &$this->failureException;

        Mail::extend('test_flaky', function () use (&$sent, &$remaining, &$exception): AbstractTransport {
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
                    return 'test_flaky';
                }
            };
        });

        config([
            'mail.mailers.test_flaky' => ['transport' => 'test_flaky'],
            'mail.default' => 'test_flaky',
        ]);
        Mail::purge('test_flaky');
    }

    private function findMessage(string $toAddress, string $subjectSubstring): ?Email
    {
        foreach ($this->sentMessages as $message) {
            $recipients = array_map(static fn ($addr): string => strtolower($addr->getAddress()), $message->getTo());
            if (in_array(strtolower($toAddress), $recipients, true)
                && str_contains((string) $message->getSubject(), $subjectSubstring)) {
                return $message;
            }
        }

        return null;
    }
}
