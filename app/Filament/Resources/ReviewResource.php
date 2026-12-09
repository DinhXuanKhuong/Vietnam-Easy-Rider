<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages\CreateReview;
use App\Filament\Resources\ReviewResource\Pages\EditReview;
use App\Filament\Resources\ReviewResource\Pages\ListReviews;
use App\Filament\Resources\ReviewResource\ReviewForm;
use App\Models\Review;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    public static function form(Schema $schema): Schema
    {
        return ReviewForm::build($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('translations'))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('display_name')->label('Guest')->searchable(),
                TextColumn::make('rating')->label('Rating')->placeholder('—')->sortable(),
                TextColumn::make('source_label')->label('Source')->placeholder('—'),
                IconColumn::make('has_evidence')
                    ->label('Evidence')
                    ->state(fn (Review $record): bool => $record->hasEvidence())
                    ->boolean(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
                IconColumn::make('is_visible')->label('Visible')->boolean(),
                TextColumn::make('reviewed_on')->date()->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReviews::route('/'),
            'create' => CreateReview::route('/create'),
            'edit' => EditReview::route('/{record}/edit'),
        ];
    }
}
