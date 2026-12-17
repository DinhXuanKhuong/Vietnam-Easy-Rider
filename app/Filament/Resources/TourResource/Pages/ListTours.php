<?php

namespace App\Filament\Resources\TourResource\Pages;

use App\Actions\ManageTourDraft;
use App\Enums\Locale;
use App\Filament\Resources\TourResource;
use App\Models\SiteSetting;
use App\Models\Tour;
use App\Services\FeaturedTours;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

class ListTours extends ListRecords
{
    protected static string $resource = TourResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('featuredTours')
                ->label('Featured tour order')
                ->modalHeading('Featured tour order')
                ->modalDescription('Pick up to three published tours. Drag them or use the move buttons. The first tour appears first on the homepage and in Featured first.')
                ->authorize(fn (): bool => Gate::allows('manage', SiteSetting::class))
                ->fillForm(function (FeaturedTours $featured): array {
                    $ids = $featured->ids();
                    $published = Tour::query()->published()->whereKey($ids)->pluck('id')->all();

                    return [
                        'tours' => collect($ids)
                            ->filter(fn (int $id): bool => in_array($id, $published, true))
                            ->map(fn (int $id): array => ['tour_id' => $id])
                            ->values()->all(),
                    ];
                })
                ->schema([
                    Repeater::make('tours')->label('Featured tours')
                        ->defaultItems(0)
                        ->maxItems(FeaturedTours::LIMIT)
                        ->reorderableWithButtons()
                        ->addActionLabel('Add published tour')
                        ->schema([
                            Select::make('tour_id')->label('Published tour')
                                ->required()->searchable()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->options(fn (): array => Tour::query()->published()->with('translations')->get()
                                    ->mapWithKeys(fn (Tour $tour): array => [
                                        $tour->id => ($tour->translation(Locale::English)?->title ?? __('tours.untitled'))
                                            .' · '.$tour->durationLabel(Locale::English),
                                    ])->sort(SORT_NATURAL | SORT_FLAG_CASE)->all()),
                        ]),
                ])
                ->action(function (array $data, FeaturedTours $featured): void {
                    $featured->save(Filament::auth()->user(), array_column($data['tours'], 'tour_id'));
                })
                ->successNotificationTitle('Featured tour order saved'),
        ];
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
