<?php

namespace App\Filament\Resources\ArticleCategoryResource\Pages;

use App\Actions\ManageArticleCategory;
use App\Filament\Resources\ArticleCategoryResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class CreateArticleCategory extends CreateRecord
{
    protected static string $resource = ArticleCategoryResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(ManageArticleCategory::class)->save(Filament::auth()->user(), $data);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }
}
