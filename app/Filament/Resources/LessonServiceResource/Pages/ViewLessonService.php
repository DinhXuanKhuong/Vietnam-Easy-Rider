<?php

namespace App\Filament\Resources\LessonServiceResource\Pages;

use App\Actions\ManageLessonService;
use App\Filament\Resources\LessonServiceResource;
use App\Filament\Resources\LessonServiceResource\LessonServiceActions;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLessonService extends ViewRecord
{
    protected static string $resource = LessonServiceResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageLessonService::class)->formData($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            LessonServiceActions::preview(),
            LessonServiceActions::lifecycle('publish', 'Publish service'),
            LessonServiceActions::lifecycle('archive', 'Archive service'),
            LessonServiceActions::lifecycle('reopen', 'Return to draft'),
        ];
    }
}
