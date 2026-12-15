<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Actions\ManagePageDraft;
use App\Filament\Resources\PageResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(ManagePageDraft::class)->save(Filament::auth()->user(), $data);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }
}
