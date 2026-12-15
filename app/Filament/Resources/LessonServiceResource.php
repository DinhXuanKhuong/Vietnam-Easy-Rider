<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LessonServiceResource\LessonServiceForm;
use App\Filament\Resources\LessonServiceResource\Pages\CreateLessonService;
use App\Filament\Resources\LessonServiceResource\Pages\EditLessonService;
use App\Filament\Resources\LessonServiceResource\Pages\ListLessonServices;
use App\Filament\Resources\LessonServiceResource\Pages\ViewLessonService;
use App\Models\LessonService;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LessonServiceResource extends Resource
{
    protected static ?string $model = LessonService::class;

    protected static ?string $navigationLabel = 'Riding Lessons';

    protected static ?string $modelLabel = 'Riding lesson service';

    public static function form(Schema $schema): Schema
    {
        return LessonServiceForm::build($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('translations'))
            ->columns([
                TextColumn::make('translations.title')->label('Service')->placeholder('Untitled draft'),
                TextColumn::make('status')->badge(),
                TextColumn::make('price_vnd')->label('Price (VND)')->numeric(),
                TextColumn::make('price_usd')->label('Price (USD)')->prefix('$')->numeric(),
                TextColumn::make('price_unit')->label('Unit')->badge(),
                TextColumn::make('updated_at')->dateTime(),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLessonServices::route('/'),
            'create' => CreateLessonService::route('/create'),
            'view' => ViewLessonService::route('/{record}'),
            'edit' => EditLessonService::route('/{record}/edit'),
        ];
    }
}
