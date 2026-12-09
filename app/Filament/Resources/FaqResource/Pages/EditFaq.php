<?php

namespace App\Filament\Resources\FaqResource\Pages;

use App\Actions\ManageFaq;
use App\Filament\Resources\FaqResource;
use App\Models\Faq;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class EditFaq extends EditRecord
{
    protected static string $resource = FaqResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageFaq::class)->formData($this->getRecord());
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(ManageFaq::class)->save(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->using(fn (Faq $record): bool => app(ManageFaq::class)->delete(Filament::auth()->user(), $record)),
        ];
    }
}
