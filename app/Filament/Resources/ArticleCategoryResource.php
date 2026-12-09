<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArticleCategoryResource\ArticleCategoryForm;
use App\Filament\Resources\ArticleCategoryResource\Pages\CreateArticleCategory;
use App\Filament\Resources\ArticleCategoryResource\Pages\EditArticleCategory;
use App\Filament\Resources\ArticleCategoryResource\Pages\ListArticleCategories;
use App\Models\ArticleCategory;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ArticleCategoryResource extends Resource
{
    protected static ?string $model = ArticleCategory::class;

    protected static ?string $navigationLabel = 'Article Categories';

    public static function form(Schema $schema): Schema
    {
        return ArticleCategoryForm::build($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('translations'))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('translations.name')->label('Category')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('sort_order')->label('Order')->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticleCategories::route('/'),
            'create' => CreateArticleCategory::route('/create'),
            'edit' => EditArticleCategory::route('/{record}/edit'),
        ];
    }
}
