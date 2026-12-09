<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Actions\ManagePageDraft;
use App\Enums\PublishStatus;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\PageResource\PageActions;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManagePageDraft::class)->formData($this->getRecord());
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(ManagePageDraft::class)->save(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }

    protected function getFormActions(): array
    {
        if ($this->getRecord()->status !== PublishStatus::Published) {
            return parent::getFormActions();
        }

        return [
            Action::make('updatePublished')
                ->label('Update public page')
                ->authorize(fn (): bool => Gate::allows('updatePublished', $this->getRecord()))
                ->requiresConfirmation()
                ->action(function (Action $action): void {
                    try {
                        $data = $this->form->getState();
                        app(ManagePageDraft::class)->updatePublished(Filament::auth()->user(), $this->getRecord(), $data);
                    } catch (ValidationException $error) {
                        PageActions::showBlocked($error);

                        return;
                    }

                    $action->redirect(PageResource::getUrl('view', ['record' => $this->getRecord()]));
                }),
            $this->getCancelFormAction(),
        ];
    }
}
