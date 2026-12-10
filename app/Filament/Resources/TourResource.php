<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TourResource\Pages\CreateTour;
use App\Filament\Resources\TourResource\Pages\EditTour;
use App\Filament\Resources\TourResource\Pages\ListTours;
use App\Filament\Resources\TourResource\Pages\ViewTour;
use App\Filament\Resources\TourResource\TourForm;
use App\Models\Tour;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TourResource extends Resource
{
    protected static ?string $model = Tour::class;

    public static function form(Schema $schema): Schema
    {
        return TourForm::build($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('translations'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('translations.title')->label('Tour')->placeholder('Untitled draft')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('duration_days')->label('Days')->sortable(),
                TextColumn::make('price_vnd')->label('Price / day (VND)')->numeric()->sortable(),
                TextColumn::make('price_usd')->label('Price / day (USD)')->prefix('$')->numeric()->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), ListTours::duplicateAction()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTours::route('/'),
            'create' => CreateTour::route('/create'),
            'view' => ViewTour::route('/{record}'),
            'edit' => EditTour::route('/{record}/edit'),
        ];
    }
}
