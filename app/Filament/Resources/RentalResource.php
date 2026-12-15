<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RentalResource\Pages\CreateRental;
use App\Filament\Resources\RentalResource\Pages\EditRental;
use App\Filament\Resources\RentalResource\Pages\ListRentals;
use App\Filament\Resources\RentalResource\Pages\ViewRental;
use App\Filament\Resources\RentalResource\RentalForm;
use App\Models\Rental;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RentalResource extends Resource
{
    protected static ?string $model = Rental::class;

    public static function form(Schema $schema): Schema
    {
        return RentalForm::build($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('translations'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('translations.title')->label('Motorbike')->placeholder('Untitled draft')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('price_vnd')->label('Price / day (VND)')->numeric()->sortable(),
                TextColumn::make('price_usd')->label('Price / day (USD)')->prefix('$')->numeric(decimalPlaces: 2)->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), ListRentals::duplicateAction()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRentals::route('/'),
            'create' => CreateRental::route('/create'),
            'view' => ViewRental::route('/{record}'),
            'edit' => EditRental::route('/{record}/edit'),
        ];
    }
}
