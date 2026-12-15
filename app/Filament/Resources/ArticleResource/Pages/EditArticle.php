<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Actions\ManageArticleDraft;
use App\Enums\PublishStatus;
use App\Filament\Resources\ArticleResource;
use App\Filament\Resources\ArticleResource\ArticleActions;
use App\Models\Article;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EditArticle extends EditRecord
{
    protected static string $resource = ArticleResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageArticleDraft::class)->formData($this->getRecord());
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(ManageArticleDraft::class)->save(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ArticleActions::preview(),
            ListArticles::duplicateAction(),
            DeleteAction::make()->using(fn (Article $record): bool => app(ManageArticleDraft::class)->delete(Filament::auth()->user(), $record)),
        ];
    }

    protected function getFormActions(): array
    {
        if ($this->getRecord()->status !== PublishStatus::Published) {
            return parent::getFormActions();
        }

        return [
            Action::make('updatePublished')
                ->label('Update public article')
                ->authorize(fn (): bool => Gate::allows('updatePublished', $this->getRecord()))
                ->requiresConfirmation()
                ->action(function (Action $action): void {
                    try {
                        $data = $this->form->getState();
                        app(ManageArticleDraft::class)->updatePublished(Filament::auth()->user(), $this->getRecord(), $data);
                    } catch (ValidationException $error) {
                        ArticleActions::showBlocked($error);

                        return;
                    }

                    $action->redirect(ArticleResource::getUrl('view', ['record' => $this->getRecord()]));
                }),
            $this->getCancelFormAction(),
        ];
    }
}
