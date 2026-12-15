<?php

namespace App\Filament\Resources\FaqResource;

use App\Enums\FaqGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function build(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('FAQ')->columnSpanFull()->tabs([
                Tab::make('General')->schema([
                    Select::make('group')
                        ->label('Group')
                        ->required()
                        ->options(collect(FaqGroup::cases())->mapWithKeys(fn (FaqGroup $group): array => [$group->value => $group->label()])->all())
                        ->default(FaqGroup::General->value),
                    TextInput::make('sort_order')
                        ->label('Sort order')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->default(0)
                        ->required(),
                    Toggle::make('is_visible')
                        ->label('Visible on website')
                        ->helperText('Requires both English and Vietnamese question & answer before publishing.')
                        ->visible(fn (): bool => (bool) Filament::auth()->user()?->isOwner()),
                ])->columns(2),
                Tab::make('English')->schema([
                    TextInput::make('en.question')->label('Question (EN)')->maxLength(255),
                    Textarea::make('en.answer')->label('Answer (EN)')->rows(5)->columnSpanFull(),
                ]),
                Tab::make('Tiếng Việt')->schema([
                    TextInput::make('vi.question')->label('Câu hỏi (VI)')->maxLength(255),
                    Textarea::make('vi.answer')->label('Câu trả lời (VI)')->rows(5)->columnSpanFull(),
                ]),
            ]),
        ]);
    }
}
