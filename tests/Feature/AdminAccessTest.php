<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Filament\Widgets\InquiryOverview;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Auth\Pages\Login;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_editor_can_open_admin_but_cannot_open_inquiries_or_their_widget(): void
    {
        $editor = User::factory()->create(['admin_role' => AdminRole::Editor]);

        $this->actingAs($editor)->get('/admin')->assertOk();
        $this->get('/admin/inquiries')->assertForbidden();
        Livewire::withoutLazyLoading()->test(InquiryOverview::class)->assertForbidden();
    }

    public function test_inactive_owner_and_public_registration_are_denied(): void
    {
        $this->get('/admin/register')->assertNotFound();
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner, 'is_active' => false]);
        $this->actingAs($owner)->get('/admin')->assertForbidden();
    }

    public function test_owner_must_enroll_before_accessing_inquiries(): void
    {
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $setup = route('filament.admin.auth.multi-factor-authentication.set-up-required');

        $this->actingAs($owner)->get('/admin/inquiries')->assertRedirect($setup);
        $this->get($setup)->assertOk();
    }

    public function test_enrolled_owner_must_complete_the_login_challenge(): void
    {
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $app = AppAuthentication::make();
        $secret = $app->generateSecret();
        $owner->saveAppAuthenticationSecret($secret);
        $this->assertNotSame($secret, $owner->getRawOriginal('app_authentication_secret'));
        $this->assertArrayNotHasKey('app_authentication_secret', $owner->toArray());

        $login = Livewire::test(Login::class)
            ->set('data.email', $owner->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->assertHasNoErrors();
        $this->assertGuest();

        $login->set('data.multiFactor.app.code', $app->getCurrentCode($owner))
            ->call('authenticate')
            ->assertHasNoErrors();
        $this->assertAuthenticatedAs($owner);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $owner->id, 'action' => 'admin.login', 'safe_changes' => null]);
    }

    public function test_password_reset_preserves_mfa_and_records_only_audit_metadata(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $secret = AppAuthentication::make()->generateSecret();
        $owner->saveAppAuthenticationSecret($secret);
        $this->get(route('filament.admin.auth.password-reset.request'))->assertOk();

        Livewire::test(RequestPasswordReset::class)
            ->set('data.email', $owner->email)
            ->call('request')
            ->assertHasNoErrors();

        Notification::assertSentTo($owner, ResetPasswordNotification::class);
        $reset = Notification::sent($owner, ResetPasswordNotification::class)->sole();
        $this->get($reset->url)->assertOk();

        Livewire::test(ResetPassword::class, ['email' => $owner->email, 'token' => $reset->token])
            ->set('password', 'new-test-password')
            ->set('passwordConfirmation', 'new-test-password')
            ->call('resetPassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('new-test-password', $owner->fresh()->password));
        $this->assertSame($secret, $owner->fresh()->getAppAuthenticationSecret());
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $owner->id, 'action' => 'admin.password_reset', 'safe_changes' => null]);
        $this->assertGuest();
    }
}
