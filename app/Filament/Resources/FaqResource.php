<?php

namespace App\Filament\Resources;

use App\Enums\FaqGroup;
use App\Enums\Locale;
use App\Filament\Resources\FaqResource\FaqForm;
use App\Filament\Resources\FaqResource\Pages\CreateFaq;
use App\Filament\Resources\FaqResource\Pages\EditFaq;
use App\Filament\Resources\FaqResource\Pages\ListFaqs;
use App\Models\Faq;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static ?string $navigationLabel = 'FAQs';

    public static function form(Schema $schema): Schema
    {
        return FaqForm::build($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('translations'))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('group')
                    ->badge()
                    ->formatStateUsing(fn (FaqGroup $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('question_preview')
                    ->label('Question')
                    ->state(fn (Faq $record): string => $record->translation(Locale::English)?->question
                        ?? $record->translation(Locale::Vietnamese)?->question
                        ?? 'Untitled FAQ')
                    ->limit(70),
                TextColumn::make('sort_order')->label('Order')->sortable(),
                IconColumn::make('is_visible')->label('Visible')->boolean(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('group')->options(
                    collect(FaqGroup::cases())->mapWithKeys(fn (FaqGroup $group): array => [$group->value => $group->label()])->all(),
                ),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }
}
