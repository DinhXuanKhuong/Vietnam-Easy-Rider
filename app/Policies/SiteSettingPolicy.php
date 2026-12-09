<?php

namespace App\Policies;

use App\Models\SiteSetting;
use App\Models\User;

class SiteSettingPolicy
{
    public function manage(User $user): bool
    {
        return $user->isOwner();
    }

    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, ?SiteSetting $siteSetting = null): bool
    {
        return $user->isOwner();
    }
}
