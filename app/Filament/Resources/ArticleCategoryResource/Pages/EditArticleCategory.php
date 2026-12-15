<?php

namespace App\Filament\Resources\ArticleCategoryResource\Pages;

use App\Actions\ManageArticleCategory;
use App\Filament\Resources\ArticleCategoryResource;
use App\Models\ArticleCategory;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class EditArticleCategory extends EditRecord
{
    protected static string $resource = ArticleCategoryResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageArticleCategory::class)->formData($this->getRecord());
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(ManageArticleCategory::class)->save(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->using(fn (ArticleCategory $record): bool => app(ManageArticleCategory::class)->delete(Filament::auth()->user(), $record)),
        ];
    }
}
