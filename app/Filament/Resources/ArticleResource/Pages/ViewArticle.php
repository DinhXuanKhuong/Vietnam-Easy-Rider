<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Actions\ManageArticleDraft;
use App\Filament\Resources\ArticleResource;
use App\Filament\Resources\ArticleResource\ArticleActions;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewArticle extends ViewRecord
{
    protected static string $resource = ArticleResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageArticleDraft::class)->formData($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            ArticleActions::preview(),
            ArticleActions::lifecycle('publish', 'Publish article'),
            ArticleActions::lifecycle('archive', 'Archive article'),
            ArticleActions::lifecycle('reopen', 'Return to draft'),
            ListArticles::duplicateAction(),
        ];
    }
}
