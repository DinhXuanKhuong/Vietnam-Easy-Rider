<?php

namespace App\Filament\Resources\TourResource\Pages;

use App\Actions\ManageTourDraft;
use App\Enums\PublishStatus;
use App\Filament\Resources\TourResource;
use App\Filament\Resources\TourResource\TourActions;
use App\Models\Tour;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EditTour extends EditRecord
{
    protected static string $resource = TourResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageTourDraft::class)->formData($this->getRecord());
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(ManageTourDraft::class)->save(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            TourActions::preview(),
            ListTours::duplicateAction(),
            DeleteAction::make()->using(fn (Tour $record): bool => app(ManageTourDraft::class)->delete(Filament::auth()->user(), $record)),
        ];
    }

    protected function getFormActions(): array
    {
        if ($this->getRecord()->status !== PublishStatus::Published) {
            return parent::getFormActions();
        }

        return [
            Action::make('updatePublished')
                ->label('Update public tour')
                ->authorize(fn (): bool => Gate::allows('updatePublished', $this->getRecord()))
                ->requiresConfirmation()
                ->action(function (Action $action): void {
                    try {
                        $data = $this->form->getState();
                        app(ManageTourDraft::class)->updatePublished(Filament::auth()->user(), $this->getRecord(), $data);
                    } catch (ValidationException $error) {
                        TourActions::showBlocked($error);

                        return;
                    }

                    $action->redirect(TourResource::getUrl('view', ['record' => $this->getRecord()]));
                }),
            $this->getCancelFormAction(),
        ];
    }
}
