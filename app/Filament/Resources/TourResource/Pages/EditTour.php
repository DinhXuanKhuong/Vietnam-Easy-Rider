<?php

namespace App\Filament\Resources\TourResource\Pages;

use App\Actions\ManageTourDraft;
use App\Filament\Resources\TourResource;
use App\Models\Tour;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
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
            ListTours::duplicateAction(),
            DeleteAction::make()->using(fn (Tour $record): bool => app(ManageTourDraft::class)->delete(Filament::auth()->user(), $record)),
        ];
    }
}
