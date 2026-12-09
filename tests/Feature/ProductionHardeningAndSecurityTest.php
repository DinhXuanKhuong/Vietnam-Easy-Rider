<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Enums\InquiryService;
use App\Enums\InquiryStatus;
use App\Enums\Locale;
use App\Enums\OutboxKind;
use App\Enums\OutboxState;
use App\Logging\RedactPiiProcessor;
use App\Models\Inquiry;
use App\Models\NotificationOutbox;
use App\Models\User;
use App\Services\ProductionSecurityAudit;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Monolog\Level;
use Monolog\LogRecord;
use Tests\TestCase;

class ProductionHardeningAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_admin_responses_include_security_headers_and_hsts_over_https(): void
    {
        $response = $this->get('/en');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertFalse($response->headers->has('X-Powered-By'));

        $httpsResponse = $this->get('https://vietnameasyrider.vn/en');
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        $adminLogin = $this->get('/admin/login');
        $adminLogin->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString("default-src 'self'", (string) $adminLogin->headers->get('Content-Security-Policy'));
    }

    public function test_pii_log_processor_redacts_sensitive_fields_emails_phones_and_tokens_without_corrupting_dates(): void
    {
        $processor = new RedactPiiProcessor;

        $record = new LogRecord(
            datetime: new DateTimeImmutable,
            channel: 'single',
            level: Level::Warning,
            message: 'Inquiry on 2026-12-09 from guest@example.com phone +84 772 219 890 alt 0912345678 Bearer secretToken123',
            context: [
                'guest_email' => 'guest@example.com',
                'guest_phone' => '+84 772 219 890',
                'password' => 'SuperSecret123!',
                'nested' => [
                    'authorization' => 'Bearer abcdef123456',
                    'note' => 'Contact me at rider@gmail.com on 2026-12-10',
                ],
                'tour_id' => 42,
            ],
            extra: ['ip_address' => '203.0.113.10'],
        );

        $sanitized = $processor($record);

        $this->assertStringContainsString('2026-12-09', $sanitized->message);
        $this->assertStringNotContainsString('guest@example.com', $sanitized->message);
        $this->assertStringNotContainsString('772 219 890', $sanitized->message);
        $this->assertStringNotContainsString('0912345678', $sanitized->message);
        $this->assertStringNotContainsString('secretToken123', $sanitized->message);
        $this->assertStringContainsString('[redacted-email]', $sanitized->message);
        $this->assertStringContainsString('[redacted-phone]', $sanitized->message);

        $this->assertSame('[redacted]', $sanitized->context['guest_email']);
        $this->assertSame('[redacted]', $sanitized->context['guest_phone']);
        $this->assertSame('[redacted]', $sanitized->context['password']);
        $this->assertSame('[redacted]', $sanitized->context['nested']['authorization']);
        $this->assertStringContainsString('[redacted-email]', $sanitized->context['nested']['note']);
        $this->assertStringContainsString('2026-12-10', $sanitized->context['nested']['note']);
        $this->assertSame(42, $sanitized->context['tour_id']);
        $this->assertSame('[redacted]', $sanitized->extra['ip_address']);
    }

    public function test_custom_bilingual_404_error_pages_render_without_leaking_internals(): void
    {
        $en404 = $this->get('/en/this-route-does-not-exist-999');
        $en404->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('noindex, nofollow')
            ->assertDontSee('Symfony')
            ->assertDontSee('Stack trace');

        $vi404 = $this->get('/vi/duong-dan-khong-ton-tai-999');
        $vi404->assertNotFound()
            ->assertSee('Không tìm thấy trang')
            ->assertSee('noindex, nofollow');
    }

    public function test_data_prune_retention_prunes_old_outbox_and_anonymizes_only_aged_terminal_inquiries(): void
    {
        $oldConfirmed = $this->createInquiry(InquiryStatus::Confirmed, 'Old Guest', 'old@guest.vn', '+84 912 000 111');
        $oldNew = $this->createInquiry(InquiryStatus::New, 'Open Guest', 'open@guest.vn', '+84 912 000 222');
        $recentConfirmed = $this->createInquiry(InquiryStatus::Confirmed, 'Recent Guest', 'recent@guest.vn', '+84 912 000 333');

        DB::table('inquiries')->whereIn('id', [$oldConfirmed->id, $oldNew->id])->update([
            'created_at' => now()->subDays(400),
            'updated_at' => now()->subDays(400),
        ]);

        $oldSentOutbox = NotificationOutbox::query()->create([
            'inquiry_id' => $oldConfirmed->id,
            'kind' => OutboxKind::AdminNewInquiry,
            'state' => OutboxState::Sent,
            'attempts' => 1,
            'sent_at' => now()->subDays(45),
        ]);
        DB::table('notification_outbox')->where('id', $oldSentOutbox->id)->update(['updated_at' => now()->subDays(45)]);

        $recentSentOutbox = NotificationOutbox::query()->create([
            'inquiry_id' => $recentConfirmed->id,
            'kind' => OutboxKind::AdminNewInquiry,
            'state' => OutboxState::Sent,
            'attempts' => 1,
            'sent_at' => now()->subDays(5),
        ]);

        $this->artisan('data:prune-retention', ['--dry-run' => true])
            ->expectsOutputToContain('[DRY RUN] Would process: 1 sent outbox, 0 failed outbox, 1 aged terminal inquiry')
            ->assertExitCode(0);

        $this->assertDatabaseHas('notification_outbox', ['id' => $oldSentOutbox->id]);
        $this->assertDatabaseHas('inquiries', ['id' => $oldConfirmed->id, 'name' => 'Old Guest']);

        $this->artisan('data:prune-retention')
            ->expectsOutputToContain('Processed: 1 sent outbox, 0 failed outbox, 1 aged terminal inquiry')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('notification_outbox', ['id' => $oldSentOutbox->id]);
        $this->assertDatabaseHas('notification_outbox', ['id' => $recentSentOutbox->id]);

        $oldConfirmed->refresh();
        $this->assertSame('[anonymized]', $oldConfirmed->name);
        $this->assertSame('anonymized@redacted.invalid', $oldConfirmed->email);
        $this->assertNull($oldConfirmed->phone);
        $this->assertSame('[anonymized]', $oldConfirmed->message);

        // Open aged inquiry & recent confirmed inquiry keep their data untouched
        $this->assertSame('Open Guest', $oldNew->fresh()->name);
        $this->assertSame('Recent Guest', $recentConfirmed->fresh()->name);
    }

    public function test_production_security_audit_detects_public_leaks_and_validates_strict_production_requirements(): void
    {
        // Default audit passes in clean repo (0 blocking issues)
        $this->artisan('security:audit-production')->assertExitCode(0);

        // Detect forbidden file inside public root
        $tmpPublic = sys_get_temp_dir().'/ver_public_audit_'.Str::random(8);
        mkdir($tmpPublic, 0755, true);
        file_put_contents($tmpPublic.'/.env', 'APP_KEY=leaked');
        try {
            $leakReport = app(ProductionSecurityAudit::class)->run($tmpPublic);
            $this->assertFalse($leakReport['passed']);
            $this->assertNotEmpty($leakReport['blocking']);
        } finally {
            @unlink($tmpPublic.'/.env');
            @rmdir($tmpPublic);
        }

        // Strict audit fails in non-production test env
        $this->artisan('security:audit-production', ['--strict' => true])->assertExitCode(1);

        // Configure full production settings + Owner with MFA enrolled
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://vietnameasyrider.vn',
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'logging.channels.single.level' => 'warning',
        ]);

        $owner = User::factory()->create([
            'admin_role' => AdminRole::Owner,
            'is_admin' => true,
            'email' => 'owner@vietnameasyrider.vn',
        ]);
        $owner->forceFill(['app_authentication_secret' => 'TESTSECRETBASE32VALUE'])->save();

        $strictReport = app(ProductionSecurityAudit::class)->run();
        $this->assertTrue($strictReport['strict_passed'], json_encode($strictReport, JSON_PRETTY_PRINT));
        $this->artisan('security:audit-production', ['--strict' => true])->assertExitCode(0);
    }

    private function createInquiry(InquiryStatus $status, string $name, string $email, string $phone): Inquiry
    {
        return Inquiry::query()->create([
            'request_id' => (string) Str::uuid(),
            'public_reference' => 'VER-'.strtoupper(Str::random(6)),
            'locale' => Locale::English,
            'service' => InquiryService::Tours,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'message' => 'Test inquiry message',
            'consented_at' => now(),
            'status' => $status,
        ]);
    }
}
