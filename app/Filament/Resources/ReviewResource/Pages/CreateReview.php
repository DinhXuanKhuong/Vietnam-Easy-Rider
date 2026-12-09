<?php

namespace App\Filament\Resources\ReviewResource\Pages;

use App\Actions\ManageReview;
use App\Filament\Resources\ReviewResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class CreateReview extends CreateRecord
{
    protected static string $resource = ReviewResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(ManageReview::class)->save(Filament::auth()->user(), $data);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }
}
