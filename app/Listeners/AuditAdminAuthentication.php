<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;

class AuditAdminAuthentication
{
    public function handle(Login|PasswordReset $event): void
    {
        $user = $event->user;
        if (! $user instanceof User || $user->admin_role === null) {
            return;
        }

        DB::table('audit_logs')->insert([
            'actor_id' => $user->id,
            'action' => $event instanceof Login ? 'admin.login' : 'admin.password_reset',
            'entity_type' => $user->getMorphClass(),
            'entity_id' => $user->id,
        ]);
    }
}
