<?php

namespace App\Filament\Resources\FaqResource\Pages;

use App\Actions\ManageFaq;
use App\Filament\Resources\FaqResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class CreateFaq extends CreateRecord
{
    protected static string $resource = FaqResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(ManageFaq::class)->save(Filament::auth()->user(), $data);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }
}
