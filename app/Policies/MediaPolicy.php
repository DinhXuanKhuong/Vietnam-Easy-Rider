<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;
use Filament\Facades\Filament;

class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, Media $media): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Media $media): bool
    {
        return $this->viewAny($user)
            && ($user->isOwner() || ! Media::query()->publiclyAvailable()->whereKey($media->id)->exists());
    }
}
