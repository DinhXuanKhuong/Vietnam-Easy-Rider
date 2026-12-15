<?php

namespace App\Filament\Resources\RentalResource\Pages;

use App\Actions\ManageRentalDraft;
use App\Enums\PublishStatus;
use App\Filament\Resources\RentalResource;
use App\Filament\Resources\RentalResource\RentalActions;
use App\Models\Rental;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EditRental extends EditRecord
{
    protected static string $resource = RentalResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageRentalDraft::class)->formData($this->getRecord());
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(ManageRentalDraft::class)->save(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            RentalActions::preview(),
            ListRentals::duplicateAction(),
            DeleteAction::make()->using(fn (Rental $record): bool => app(ManageRentalDraft::class)->delete(Filament::auth()->user(), $record)),
        ];
    }

    protected function getFormActions(): array
    {
        if ($this->getRecord()->status !== PublishStatus::Published) {
            return parent::getFormActions();
        }

        return [
            Action::make('updatePublished')
                ->label('Update public rental')
                ->authorize(fn (): bool => Gate::allows('updatePublished', $this->getRecord()))
                ->requiresConfirmation()
                ->action(function (Action $action): void {
                    try {
                        $data = $this->form->getState();
                        app(ManageRentalDraft::class)->updatePublished(Filament::auth()->user(), $this->getRecord(), $data);
                    } catch (ValidationException $error) {
                        RentalActions::showBlocked($error);

                        return;
                    }

                    $action->redirect(RentalResource::getUrl('view', ['record' => $this->getRecord()]));
                }),
            $this->getCancelFormAction(),
        ];
    }
}
