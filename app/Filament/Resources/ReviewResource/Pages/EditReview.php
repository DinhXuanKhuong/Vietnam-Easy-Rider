<?php

namespace App\Filament\Resources\ReviewResource\Pages;

use App\Actions\ManageReview;
use App\Filament\Resources\ReviewResource;
use App\Models\Review;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class EditReview extends EditRecord
{
    protected static string $resource = ReviewResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageReview::class)->formData($this->getRecord());
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(ManageReview::class)->save(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->using(fn (Review $record): bool => app(ManageReview::class)->delete(Filament::auth()->user(), $record)),
        ];
    }
}
