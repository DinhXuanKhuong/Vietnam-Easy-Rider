<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Actions\ManagePageDraft;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\PageResource\PageActions;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPage extends ViewRecord
{
    protected static string $resource = PageResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManagePageDraft::class)->formData($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            PageActions::lifecycle('publish', 'Publish page'),
            PageActions::lifecycle('archive', 'Archive page'),
            PageActions::lifecycle('reopen', 'Return to draft'),
        ];
    }
}
