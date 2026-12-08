<?php

namespace App\Filament\Resources\RentalResource\Pages;

use App\Actions\ManageRentalDraft;
use App\Filament\Resources\RentalResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class CreateRental extends CreateRecord
{
    protected static string $resource = RentalResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(ManageRentalDraft::class)->save(Filament::auth()->user(), $data);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }
}
