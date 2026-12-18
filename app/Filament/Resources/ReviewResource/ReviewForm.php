<?php

namespace App\Filament\Resources\ReviewResource;

use App\Enums\Locale;
use App\Models\Review;
use App\Models\Tour;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ReviewForm
{
    public static function build(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Review')->columnSpanFull()->tabs([
                Tab::make('Guest & Source')->schema([
                    TextInput::make('display_name')
                        ->label('Display name')
                        ->required()
                        ->maxLength(120)
                        ->helperText('Publicly shown guest name or initials (e.g. Alex M.).'),
                    Select::make('rating')
                        ->label('Rating')
                        ->options([
                            5 => '5 stars',
                            4 => '4 stars',
                            3 => '3 stars',
                            2 => '2 stars',
                            1 => '1 star',
                        ]),
                    TextInput::make('source_label')
                        ->label('Source label')
                        ->maxLength(80)
                        ->placeholder('Google Maps, TripAdvisor, WhatsApp...'),
                    Select::make('branch')->label('Reviewed branch')->options(
                        array_combine(Review::BRANCHES, ['Buon Ma Thuot', 'Da Lat']),
                    )->helperText('Use the branch where the guest rode or booked.'),
                    Select::make('tour_id')->label('Exact Buon Ma Thuot tour')->options(fn (): array => Tour::query()->published()
                        ->with('translations')->get()->mapWithKeys(fn (Tour $tour): array => [
                            $tour->id => $tour->translations->firstWhere('locale', Locale::English)?->title ?? '#'.$tour->id,
                        ])->all())->searchable()->helperText('Leave blank for Da Lat or general branch reviews.'),
                    DatePicker::make('reviewed_on')->label('Reviewed on'),
                    TextInput::make('source_url')
                        ->label('Verified source URL')
                        ->maxLength(500)
                        ->rules(['nullable', 'url:http,https'])
                        ->placeholder('https://maps.google.com/...')
                        ->helperText('Required unless a guest consent reference is recorded below.'),
                    TextInput::make('consent_reference')
                        ->label('Guest consent reference')
                        ->maxLength(255)
                        ->placeholder('WhatsApp confirmation 2026-10-12 / Email consent ID')
                        ->helperText('Internal evidence of permission to publish (never exposed publicly without consent).'),
                    TextInput::make('sort_order')
                        ->label('Sort order')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->default(0)
                        ->required(),
                    Toggle::make('is_featured')->label('Feature this review'),
                    Toggle::make('is_visible')
                        ->label('Visible on website')
                        ->helperText('Requires verified source URL or consent reference plus EN & VI quotes.')
                        ->visible(fn (): bool => (bool) Filament::auth()->user()?->isOwner()),
                ])->columns(2),
                Tab::make('English')->schema([
                    TextInput::make('en.route_context')->label('Public route or experience')->maxLength(160)->columnSpanFull(),
                    Textarea::make('en.quote')->label('Review quote (EN)')->rows(5)->columnSpanFull(),
                ]),
                Tab::make('Tiếng Việt')->schema([
                    TextInput::make('vi.route_context')->label('Public route or experience')->maxLength(160)->columnSpanFull(),
                    Textarea::make('vi.quote')->label('Nội dung đánh giá (VI)')->rows(5)->columnSpanFull(),
                ]),
            ]),
        ]);
    }
}
