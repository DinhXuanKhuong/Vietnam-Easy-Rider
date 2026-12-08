<?php

namespace App\Filament\Resources\LessonServiceResource\Pages;

use App\Actions\ManageLessonService;
use App\Filament\Resources\LessonServiceResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class CreateLessonService extends CreateRecord
{
    protected static string $resource = LessonServiceResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(ManageLessonService::class)->save(Filament::auth()->user(), $data);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }
}
