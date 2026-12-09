<?php

namespace App\Policies;

use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\User;
use Filament\Facades\Filament;

class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(Filament::getPanel('admin'));
    }

    public function view(User $user, Article $article): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Article $article): bool
    {
        return $this->saveDraft($user, $article) || $this->updatePublished($user, $article);
    }

    public function saveDraft(User $user, Article $article): bool
    {
        return $this->create($user) && $article->status === PublishStatus::Draft;
    }

    public function updatePublished(User $user, Article $article): bool
    {
        return $user->isOwner() && $article->status === PublishStatus::Published;
    }

    public function publish(User $user, Article $article): bool
    {
        return $user->isOwner() && $article->status === PublishStatus::Draft;
    }

    public function archive(User $user, Article $article): bool
    {
        return $this->updatePublished($user, $article);
    }

    public function reopen(User $user, Article $article): bool
    {
        return $user->isOwner() && $article->status === PublishStatus::Archived;
    }

    public function replicate(User $user, Article $article): bool
    {
        return $this->view($user, $article) && $this->create($user);
    }

    public function delete(User $user, Article $article): bool
    {
        return $this->publish($user, $article) && $article->published_at === null;
    }
}
