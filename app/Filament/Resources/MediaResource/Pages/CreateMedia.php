<?php

namespace App\Filament\Resources\MediaResource\Pages;

use App\Actions\StoreMedia;
use App\Filament\Resources\MediaResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class CreateMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $upload = $data['upload'] ?? null;
        if (! $upload instanceof UploadedFile) {
            throw ValidationException::withMessages(['data.upload' => 'Select an image to upload.']);
        }

        try {
            return app(StoreMedia::class)->handle(Filament::auth()->user(), $upload, [
                'en' => $data['alt_en'] ?? null,
                'vi' => $data['alt_vi'] ?? null,
            ]);
        } catch (ValidationException $error) {
            $messages = [];
            foreach ($error->errors() as $field => $errors) {
                $messages['data.'.$field] = $errors;
            }

            throw ValidationException::withMessages($messages);
        }
    }
}
