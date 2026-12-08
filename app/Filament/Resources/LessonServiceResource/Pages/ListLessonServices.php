<?php

namespace App\Filament\Resources\LessonServiceResource\Pages;

use App\Filament\Resources\LessonServiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLessonServices extends ListRecords
{
    protected static string $resource = LessonServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
