<?php

namespace App\Filament\Resources;

use App\Actions\StoreMedia;
use App\Filament\Resources\MediaResource\Pages\CreateMedia;
use App\Filament\Resources\MediaResource\Pages\EditMedia;
use App\Filament\Resources\MediaResource\Pages\ListMedia;
use App\Models\Media;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static ?string $slug = 'media';

    protected static ?string $modelLabel = 'image';

    protected static ?string $pluralModelLabel = 'media library';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('upload')
                ->label('Image')
                ->previewable(false)
                ->storeFiles(false)
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(StoreMedia::MAX_KIB)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->visible(fn (string $operation): bool => $operation === 'create'),
            TextInput::make('alt_en')->label('Alt text (English)')->maxLength(255),
            TextInput::make('alt_vi')->label('Alt text (Vietnamese)')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('preview')
                    ->state(fn (Media $record): string => route('filament.admin.media.preview', [
                        'image' => $record->public_id,
                        'size' => min(array_keys($record->variants)),
                    ])),
                TextColumn::make('translations.alt_text')->label('Alt text'),
                TextColumn::make('public_id')->label('Image ID')->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->dateTime(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'create' => CreateMedia::route('/create'),
            'edit' => EditMedia::route('/{record}/edit'),
        ];
    }
}
