<?php

namespace App\Filament\Resources\RentalResource\Pages;

use App\Actions\ManageRentalDraft;
use App\Filament\Resources\RentalResource;
use App\Filament\Resources\RentalResource\RentalActions;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewRental extends ViewRecord
{
    protected static string $resource = RentalResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return app(ManageRentalDraft::class)->formData($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            RentalActions::preview(),
            RentalActions::lifecycle('publish', 'Publish rental'),
            RentalActions::lifecycle('archive', 'Archive rental'),
            RentalActions::lifecycle('reopen', 'Return to draft'),
            ListRentals::duplicateAction(),
        ];
    }
}
