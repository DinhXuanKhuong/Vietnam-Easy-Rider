<?php

namespace App\Filament\Resources\RentalResource\Pages;

use App\Actions\ManageRentalDraft;
use App\Filament\Resources\RentalResource;
use App\Models\Rental;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

class ListRentals extends ListRecords
{
    protected static string $resource = RentalResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    public static function duplicateAction(): Action
    {
        return Action::make('duplicate')
            ->label('Duplicate as draft')
            ->authorize(fn (Rental $record): bool => Gate::allows('replicate', $record))
            ->requiresConfirmation()
            ->action(function (Rental $record, Action $action): void {
                $copy = app(ManageRentalDraft::class)->duplicate(Filament::auth()->user(), $record);
                $action->redirect(RentalResource::getUrl('edit', ['record' => $copy]));
            });
    }
}
