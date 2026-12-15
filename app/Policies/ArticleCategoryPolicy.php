<?php

namespace App\Policies;

use App\Enums\PublishStatus;
use App\Models\ArticleCategory;
use App\Models\User;
use Filament\Facades\Filament;

class ArticleCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, ArticleCategory $category): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ArticleCategory $category): bool
    {
        return $this->viewAny($user)
            && ($user->isOwner() || $category->status !== PublishStatus::Archived);
    }

    public function delete(User $user, ArticleCategory $category): bool
    {
        return $user->isOwner() && ! $category->articles()->exists();
    }
}
