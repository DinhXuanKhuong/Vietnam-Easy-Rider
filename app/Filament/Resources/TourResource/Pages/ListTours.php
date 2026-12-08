<?php

namespace App\Filament\Resources\TourResource\Pages;

use App\Actions\ManageTourDraft;
use App\Filament\Resources\TourResource;
use App\Models\Tour;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

class ListTours extends ListRecords
{
    protected static string $resource = TourResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    public static function duplicateAction(): Action
    {
        return Action::make('duplicate')
            ->label('Duplicate as draft')
            ->authorize(fn (Tour $record): bool => Gate::allows('replicate', $record))
            ->requiresConfirmation()
            ->action(function (Tour $record, Action $action): void {
                $copy = app(ManageTourDraft::class)->duplicate(Filament::auth()->user(), $record);
                $action->redirect(TourResource::getUrl('edit', ['record' => $copy]));
            });
    }
}
