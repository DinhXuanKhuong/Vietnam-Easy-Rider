<?php

namespace Tests\Feature;

use App\Actions\ManageInquiry;
use App\Actions\SubmitInquiry;
use App\Enums\AdminRole;
use App\Enums\InquiryService;
use App\Enums\InquiryStatus;
use App\Enums\Locale;
use App\Enums\OutboxKind;
use App\Enums\OutboxState;
use App\Filament\Resources\InquiryResource\Pages\ListInquiries;
use App\Filament\Resources\InquiryResource\Pages\ViewInquiry;
use App\Models\Inquiry;
use App\Models\NotificationOutbox;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class InquiryInboxTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $otherOwner;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->owner = User::factory()->create(['name' => 'Primary Owner', 'admin_role' => AdminRole::Owner]);
        $this->owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->otherOwner = User::factory()->create(['name' => 'Second Owner', 'admin_role' => AdminRole::Owner]);
        $this->otherOwner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->editor = User::factory()->create(['name' => 'Editor User', 'admin_role' => AdminRole::Editor]);
    }

    public function test_owner_views_inquiry_and_delivery_failure_while_editor_is_denied_via_direct_urls_and_actions(): void
    {
        $inquiry = $this->createInquiry(
            name: 'Guest Alice',
            email: 'alice@private-guest.test',
            phone: '+84 912 000 111',
            message: 'Private itinerary request for Central Highlands.',
        );

        $inquiry->outboxEntries()->where('kind', OutboxKind::AdminNewInquiry->value)->update([
            'state' => OutboxState::Failed->value,
            'attempts' => 3,
            'last_error_code' => 'SMTP_AUTH_FAILED',
        ]);

        // Editor is denied on list URL, direct view URL (IDOR), and domain actions.
        $this->actingAs($this->editor)->get('/admin/inquiries')->assertForbidden();
        $this->actingAs($this->editor)->get('/admin/inquiries/'.$inquiry->id)->assertForbidden();

        foreach ([
            fn () => app(ManageInquiry::class)->transition($this->editor, $inquiry, InquiryStatus::Contacted),
            fn () => app(ManageInquiry::class)->assign($this->editor, $inquiry, $this->owner->id),
            fn () => app(ManageInquiry::class)->addNote($this->editor, $inquiry, 'Trying to snoop'),
        ] as $call) {
            try {
                $call();
                $this->fail('Editor should not be allowed to mutate inquiries.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        // Owner sees inquiry list, detail, snapshot, and delivery error immediately.
        $this->actingAs($this->owner)
            ->get('/admin/inquiries')
            ->assertOk()
            ->assertSee($inquiry->public_reference)
            ->assertSee('Failed');

        $this->actingAs($this->owner)
            ->get('/admin/inquiries/'.$inquiry->id)
            ->assertOk()
            ->assertSee($inquiry->public_reference)
            ->assertSee('Guest Alice')
            ->assertSee('alice@private-guest.test')
            ->assertSee('SMTP_AUTH_FAILED');
    }

    public function test_lifecycle_transitions_reopen_with_reason_assignment_notes_and_pii_free_audit_logs(): void
    {
        $inquiry = $this->createInquiry(
            name: 'Guest Bob',
            email: 'bob-secret@example.test',
            phone: '+61 400 999 888',
            message: 'Secret passport-free guest note.',
        );

        // Invalid transition: new -> confirmed (skipping contacted) must be rejected.
        try {
            app(ManageInquiry::class)->transition($this->owner, $inquiry, InquiryStatus::Confirmed);
            $this->fail('Skipping contacted directly to confirmed should fail.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('status', $error->errors());
        }
        $this->assertSame(InquiryStatus::New, $inquiry->fresh()->status);

        // Invalid assignment: cannot assign inquiry to an Editor.
        try {
            app(ManageInquiry::class)->assign($this->owner, $inquiry, $this->editor->id);
            $this->fail('Assigning an inquiry to an Editor should fail.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('assigned_to', $error->errors());
        }

        // Owner transitions via Filament ViewInquiry: assign -> markContacted -> confirm.
        $this->actingAs($this->owner);

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->getRouteKey()])
            ->callAction('assign', data: ['assigned_to' => $this->otherOwner->id])
            ->assertHasNoActionErrors()
            ->callAction('markContacted')
            ->assertHasNoActionErrors()
            ->callAction('confirm')
            ->assertHasNoActionErrors();

        $inquiry->refresh();
        $this->assertSame($this->otherOwner->id, $inquiry->assigned_to);
        $this->assertSame(InquiryStatus::Confirmed, $inquiry->status);

        // Invalid transitions from terminal state: confirmed -> declined or confirmed -> new rejected.
        foreach ([InquiryStatus::Declined, InquiryStatus::New] as $invalidTarget) {
            try {
                app(ManageInquiry::class)->transition($this->owner, $inquiry, $invalidTarget);
                $this->fail("Confirmed inquiry should not transition directly to {$invalidTarget->value}.");
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('status', $error->errors());
            }
        }

        // Reopen without reason (or script-only reason) is rejected.
        try {
            app(ManageInquiry::class)->transition($this->owner, $inquiry, InquiryStatus::Contacted, '<script></script>  ');
            $this->fail('Reopening without a valid reason must be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('reason', $error->errors());
        }
        $this->assertSame(InquiryStatus::Confirmed, $inquiry->fresh()->status);

        // Reopen with valid reason succeeds and records an internal note.
        Livewire::test(ViewInquiry::class, ['record' => $inquiry->getRouteKey()])
            ->callAction('reopen', data: ['reason' => 'Guest requested a new departure date.'])
            ->assertHasNoActionErrors();

        $inquiry->refresh();
        $this->assertSame(InquiryStatus::Contacted, $inquiry->status);
        $this->assertDatabaseHas('inquiry_notes', [
            'inquiry_id' => $inquiry->id,
            'user_id' => $this->owner->id,
        ]);

        // Add internal note (HTML stripped) and cancel.
        Livewire::test(ViewInquiry::class, ['record' => $inquiry->getRouteKey()])
            ->callAction('addNote', data: ['note' => '<b>Called guest</b> on WhatsApp.'])
            ->assertHasNoActionErrors()
            ->callAction('cancel')
            ->assertHasNoActionErrors();

        $this->assertSame(InquiryStatus::Cancelled, $inquiry->fresh()->status);
        $this->assertSame('Called guest on WhatsApp.', $inquiry->notes()->first()->note);

        // Audit logs record safe metadata only and NEVER leak guest PII or note content.
        $audits = DB::table('audit_logs')->where('entity_id', $inquiry->id)->get();
        $this->assertGreaterThanOrEqual(6, $audits->count());
        foreach ($audits as $audit) {
            $raw = (string) $audit->safe_changes;
            $this->assertStringNotContainsString('Guest Bob', $raw);
            $this->assertStringNotContainsString('bob-secret@example.test', $raw);
            $this->assertStringNotContainsString('+61 400 999 888', $raw);
            $this->assertStringNotContainsString('Called guest', $raw);
            $decoded = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame($inquiry->public_reference, $decoded['ref'] ?? null);
        }
    }

    public function test_list_inquiries_filters_by_service_status_date_and_delivery_failure(): void
    {
        $tourInquiry = $this->createInquiry(service: InquiryService::Tours, name: 'Tour Guest');
        $hireInquiry = $this->createInquiry(service: InquiryService::Hire, name: 'Hire Guest');
        app(ManageInquiry::class)->transition($this->owner, $hireInquiry, InquiryStatus::Contacted);

        $hireInquiry->outboxEntries()->where('kind', OutboxKind::AdminNewInquiry->value)->update([
            'state' => OutboxState::Failed->value,
            'last_error_code' => 'SMTP_TIMEOUT',
        ]);

        // Backdate hireInquiry to test date range filter.
        DB::table('inquiries')->where('id', $hireInquiry->id)->update(['created_at' => now()->subDays(10)]);
        $hireInquiry->refresh();

        $this->actingAs($this->owner);

        Livewire::test(ListInquiries::class)
            ->assertCanSeeTableRecords([$tourInquiry, $hireInquiry])
            ->filterTable('service', InquiryService::Tours->value)
            ->assertCanSeeTableRecords([$tourInquiry])
            ->assertCanNotSeeTableRecords([$hireInquiry])
            ->resetTableFilters()
            ->filterTable('status', InquiryStatus::Contacted->value)
            ->assertCanSeeTableRecords([$hireInquiry])
            ->assertCanNotSeeTableRecords([$tourInquiry])
            ->resetTableFilters()
            ->filterTable('delivery_failed', true)
            ->assertCanSeeTableRecords([$hireInquiry])
            ->assertCanNotSeeTableRecords([$tourInquiry])
            ->resetTableFilters()
            ->filterTable('created_at', [
                'from' => now()->subDay()->toDateString(),
                'until' => now()->toDateString(),
            ])
            ->assertCanSeeTableRecords([$tourInquiry])
            ->assertCanNotSeeTableRecords([$hireInquiry]);

        $this->assertTrue($hireInquiry->fresh('outboxEntries')->hasDeliveryFailure());
        $this->assertFalse($tourInquiry->fresh('outboxEntries')->hasDeliveryFailure());
        $this->assertSame(1, NotificationOutbox::query()->where('state', OutboxState::Failed->value)->count());
    }

    private function createInquiry(
        InquiryService $service = InquiryService::Tours,
        string $name = 'Sample Guest',
        string $email = 'guest@example.test',
        ?string $phone = '+84 901 234 567',
        string $message = 'Interested in a ride.',
    ): Inquiry {
        return app(SubmitInquiry::class)->handle(Locale::English, [
            'request_id' => (string) Str::uuid(),
            'service' => $service->value,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'message' => $message,
        ]);
    }
}
