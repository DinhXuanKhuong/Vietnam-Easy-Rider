<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Actions\ManageArticleDraft;
use App\Filament\Resources\ArticleResource;
use App\Models\Article;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

class ListArticles extends ListRecords
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    public static function duplicateAction(): Action
    {
        return Action::make('duplicate')
            ->label('Duplicate as draft')
            ->authorize(fn (Article $record): bool => Gate::allows('replicate', $record))
            ->requiresConfirmation()
            ->action(function (Article $record, Action $action): void {
                $copy = app(ManageArticleDraft::class)->duplicate(Filament::auth()->user(), $record);
                $action->redirect(ArticleResource::getUrl('edit', ['record' => $copy]));
            });
    }
}
