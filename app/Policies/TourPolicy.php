<?php

namespace App\Policies;

use App\Enums\PublishStatus;
use App\Models\Tour;
use App\Models\User;
use Filament\Facades\Filament;

class TourPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, Tour $tour): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Tour $tour): bool
    {
        return $this->saveDraft($user, $tour) || $this->updatePublished($user, $tour);
    }

    public function saveDraft(User $user, Tour $tour): bool
    {
        return $this->create($user) && $tour->status === PublishStatus::Draft;
    }

    public function updatePublished(User $user, Tour $tour): bool
    {
        return $user->isOwner() && $tour->status === PublishStatus::Published;
    }

    public function publish(User $user, Tour $tour): bool
    {
        return $user->isOwner() && $tour->status === PublishStatus::Draft;
    }

    public function archive(User $user, Tour $tour): bool
    {
        return $this->updatePublished($user, $tour);
    }

    public function reopen(User $user, Tour $tour): bool
    {
        return $user->isOwner() && $tour->status === PublishStatus::Archived;
    }

    public function replicate(User $user, Tour $tour): bool
    {
        return $this->view($user, $tour) && $this->create($user);
    }

    public function delete(User $user, Tour $tour): bool
    {
        return $this->publish($user, $tour) && $tour->published_at === null;
    }
}
