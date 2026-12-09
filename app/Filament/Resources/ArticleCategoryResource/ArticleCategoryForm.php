<?php

namespace App\Filament\Resources\ArticleCategoryResource;

use App\Enums\PublishStatus;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ArticleCategoryForm
{
    public static function build(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Article Category')->columnSpanFull()->tabs([
                Tab::make('General')->schema([
                    TextInput::make('sort_order')->label('Sort order')->integer()->minValue(0)->default(0)->required(),
                    Select::make('status')->label('Status')
                        ->options([
                            PublishStatus::Draft->value => 'Active (Draft)',
                            PublishStatus::Published->value => 'Published',
                            PublishStatus::Archived->value => 'Archived',
                        ])
                        ->default(PublishStatus::Draft->value)
                        ->visible(fn (): bool => (bool) Filament::auth()->user()?->isOwner()),
                ])->columns(2),
                Tab::make('English')->schema(self::translationFields('en'))->columns(2),
                Tab::make('Tiếng Việt')->schema(self::translationFields('vi'))->columns(2),
                Tab::make('SEO')->schema([
                    TextInput::make('en.meta_title')->label('Meta title (EN)')->maxLength(255),
                    TextInput::make('vi.meta_title')->label('Meta title (VI)')->maxLength(255),
                    Textarea::make('en.meta_description')->label('Meta description (EN)')->maxLength(255),
                    Textarea::make('vi.meta_description')->label('Meta description (VI)')->maxLength(255),
                ])->columns(2),
            ]),
        ]);
    }

    private static function translationFields(string $locale): array
    {
        return [
            TextInput::make($locale.'.name')->label('Category name')->required()->maxLength(255)->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($locale): void {
                    if (filled($state) && blank($get($locale.'.slug'))) {
                        $set($locale.'.slug', rtrim(substr(Str::slug($state), 0, 160), '-'));
                    }
                }),
            TextInput::make($locale.'.slug')->label('URL slug')->required()->maxLength(160)->regex('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'),
            Textarea::make($locale.'.description')->label('Description')->columnSpanFull(),
        ];
    }
}
