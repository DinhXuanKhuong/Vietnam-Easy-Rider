<?php

namespace App\Filament\Resources\RedirectResource\Pages;

use App\Actions\ManageRedirect;
use App\Filament\Resources\RedirectResource;
use App\Models\Redirect;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditRedirect extends EditRecord
{
    protected static string $resource = RedirectResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Redirect $record */
        return app(ManageRedirect::class)->save(Filament::auth()->user(), $data, $record);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->using(function (Redirect $record): void {
                app(ManageRedirect::class)->delete(Filament::auth()->user(), $record);
            }),
        ];
    }
}
