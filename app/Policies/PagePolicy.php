<?php

namespace App\Policies;

use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Models\Page;
use App\Models\User;
use Filament\Facades\Filament;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, Page $page): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && Page::query()->count() < count(PageKey::cases());
    }

    public function update(User $user, Page $page): bool
    {
        return $this->saveDraft($user, $page) || $this->updatePublished($user, $page);
    }

    public function saveDraft(User $user, Page $page): bool
    {
        return $this->viewAny($user) && $page->status === PublishStatus::Draft;
    }

    public function updatePublished(User $user, Page $page): bool
    {
        return $user->isOwner() && $page->status === PublishStatus::Published;
    }

    public function publish(User $user, Page $page): bool
    {
        return $user->isOwner() && $page->status === PublishStatus::Draft;
    }

    public function archive(User $user, Page $page): bool
    {
        return $this->updatePublished($user, $page);
    }

    public function reopen(User $user, Page $page): bool
    {
        return $user->isOwner() && $page->status === PublishStatus::Archived;
    }

    public function delete(User $user, Page $page): bool
    {
        return false;
    }
}
