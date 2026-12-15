<?php

namespace App\Filament\Resources\LessonServiceResource\Pages;

use App\Actions\ManageLessonService;
use App\Enums\PublishStatus;
use App\Filament\Resources\LessonServiceResource;
use App\Filament\Resources\LessonServiceResource\LessonServiceActions;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EditLessonService extends EditRecord
{
    protected static string $resource = LessonServiceResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageLessonService::class)->formData($this->getRecord());
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(ManageLessonService::class)->save(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            LessonServiceActions::preview(),
        ];
    }

    protected function getFormActions(): array
    {
        if ($this->getRecord()->status !== PublishStatus::Published) {
            return parent::getFormActions();
        }

        return [
            Action::make('updatePublished')
                ->label('Update public service')
                ->authorize(fn (): bool => Gate::allows('updatePublished', $this->getRecord()))
                ->requiresConfirmation()
                ->action(function (Action $action): void {
                    try {
                        $data = $this->form->getState();
                        app(ManageLessonService::class)->updatePublished(Filament::auth()->user(), $this->getRecord(), $data);
                    } catch (ValidationException $error) {
                        LessonServiceActions::showBlocked($error);

                        return;
                    }

                    $action->redirect(LessonServiceResource::getUrl('view', ['record' => $this->getRecord()]));
                }),
            $this->getCancelFormAction(),
        ];
    }
}
