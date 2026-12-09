<?php

namespace App\Filament\Resources;

use App\Enums\Locale;
use App\Filament\Resources\RedirectResource\Pages\CreateRedirect;
use App\Filament\Resources\RedirectResource\Pages\EditRedirect;
use App\Filament\Resources\RedirectResource\Pages\ListRedirects;
use App\Models\Redirect;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('locale')
                ->label('Locale (optional)')
                ->options([
                    Locale::English->value => 'English (EN)',
                    Locale::Vietnamese->value => 'Tiếng Việt (VI)',
                ])
                ->nullable(),
            TextInput::make('old_path')
                ->label('Old internal path')
                ->placeholder('/en/old-tour-slug')
                ->required()
                ->maxLength(255),
            TextInput::make('target_path')
                ->label('Target internal path')
                ->placeholder('/en/tours/new-tour-slug/')
                ->required()
                ->maxLength(255),
            Toggle::make('active')
                ->label('Active')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('locale')->placeholder('Any'),
                TextColumn::make('old_path')->searchable(),
                TextColumn::make('target_path')->searchable(),
                IconColumn::make('active')->boolean(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }
}
