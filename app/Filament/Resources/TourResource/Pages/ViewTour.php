<?php

namespace App\Filament\Resources\TourResource\Pages;

use App\Actions\ManageTourDraft;
use App\Filament\Resources\TourResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTour extends ViewRecord
{
    protected static string $resource = TourResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageTourDraft::class)->formData($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [EditAction::make(), ListTours::duplicateAction()];
    }
}
