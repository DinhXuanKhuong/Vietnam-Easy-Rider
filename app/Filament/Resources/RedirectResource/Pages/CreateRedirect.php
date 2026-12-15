<?php

namespace App\Filament\Resources\RedirectResource\Pages;

use App\Actions\ManageRedirect;
use App\Filament\Resources\RedirectResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRedirect extends CreateRecord
{
    protected static string $resource = RedirectResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(ManageRedirect::class)->save(Filament::auth()->user(), $data);
    }
}
