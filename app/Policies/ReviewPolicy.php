<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;
use Filament\Facades\Filament;

class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, Review $review): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Review $review): bool
    {
        return $user->isOwner() || ($this->viewAny($user) && ! $review->is_visible);
    }

    public function publish(User $user, Review $review): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, Review $review): bool
    {
        return $user->isOwner();
    }
}
