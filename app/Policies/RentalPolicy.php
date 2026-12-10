<?php

namespace App\Policies;

use App\Enums\PublishStatus;
use App\Models\Rental;
use App\Models\User;
use Filament\Facades\Filament;

class RentalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, Rental $rental): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Rental $rental): bool
    {
        return $this->saveDraft($user, $rental) || $this->updatePublished($user, $rental);
    }

    public function saveDraft(User $user, Rental $rental): bool
    {
        return $this->create($user) && $rental->status === PublishStatus::Draft;
    }

    public function updatePublished(User $user, Rental $rental): bool
    {
        return $user->isOwner() && $rental->status === PublishStatus::Published;
    }

    public function publish(User $user, Rental $rental): bool
    {
        return $user->isOwner() && $rental->status === PublishStatus::Draft;
    }

    public function archive(User $user, Rental $rental): bool
    {
        return $this->updatePublished($user, $rental);
    }

    public function reopen(User $user, Rental $rental): bool
    {
        return $user->isOwner() && $rental->status === PublishStatus::Archived;
    }

    public function replicate(User $user, Rental $rental): bool
    {
        return $this->view($user, $rental) && $this->create($user);
    }

    public function delete(User $user, Rental $rental): bool
    {
        return $this->publish($user, $rental) && $rental->published_at === null;
    }
}
