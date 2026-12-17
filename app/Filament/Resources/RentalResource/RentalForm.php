<?php

namespace App\Filament\Resources\RentalResource;

use App\Actions\ManageRentalDraft;
use App\Enums\Locale;
use App\Models\Media;
use App\Models\Rental;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class RentalForm
{
    public static function build(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Rental')->columnSpanFull()->tabs([
                Tab::make('General')->schema([
                    TextInput::make('price_vnd')->label('Daily rental price (VND)')->suffix('VND / day')->integer()->minValue(0)->maxValue(99999999999999)->live(onBlur: true),
                    TextInput::make('price_usd')->label('Daily rental price (USD)')->prefix('$')->suffix('USD / day')->numeric()->step('0.01')->rule('decimal:0,2')->minValue(0)->maxValue(999999999)->helperText('Listed on the English site. When blank, the site shows an estimated conversion from the listed VND price.'),
                    Toggle::make('price_vnd_estimated')->label('VND is an estimated conversion from USD')
                        ->helperText('Turn off when entering an independently approved VND price. The original VND value is retained.'),
                    Select::make('transmission')->label('Transmission')->options(collect(Rental::TRANSMISSIONS)->mapWithKeys(fn (string $key): array => [$key => __('rentals.transmissions.'.$key, locale: 'en')])->all()),
                    Select::make('bike_type')->label('Motorbike type')->options(collect(Rental::BIKE_TYPES)->mapWithKeys(fn (string $key): array => [$key => __('rentals.types.'.$key, locale: 'en')])->all()),
                    TextInput::make('engine_cc')->label('Engine displacement')->integer()->minValue(1)->maxValue(5000)->suffix('cc'),
                    TextEntry::make('missing')->label('Draft checklist')->columnSpanFull()->state(self::missingFields(...)),
                ])->columns(2),
                Tab::make('English')->schema(self::translationFields('en'))->columns(2),
                Tab::make('Tiếng Việt')->schema(self::translationFields('vi'))->columns(2),
                Tab::make('Media')->schema([
                    self::media('cover_media_id', 'Cover image')->live(),
                    Repeater::make('gallery')->defaultItems(0)->maxItems(20)->reorderableWithButtons()
                        ->schema([self::media('media_id', 'Image')->required()->distinct()]),
                ]),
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
            TextInput::make($locale.'.title')->label('Motorbike name')->maxLength(255)->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($locale): void {
                    if (filled($state) && blank($get($locale.'.slug'))) {
                        $set($locale.'.slug', rtrim(substr(Str::slug($state), 0, 160), '-'));
                    }
                }),
            TextInput::make($locale.'.slug')->label('URL slug')->maxLength(160)->regex('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/')->live(onBlur: true),
            Textarea::make($locale.'.excerpt')->label('Summary')->columnSpanFull()->live(onBlur: true),
            Textarea::make($locale.'.body')->label('Description')->rows(5)->columnSpanFull()->live(onBlur: true),
            TextInput::make($locale.'.experience')->label('Suitable riding experience')->maxLength(255),
            TextInput::make($locale.'.luggage')->label('Luggage')->maxLength(255),
            TextInput::make($locale.'.terrain')->label('Suitable roads and terrain')->maxLength(255),
            TextInput::make($locale.'.accessories')->label('Accessories')->maxLength(255),
            Textarea::make($locale.'.specifications')->label('Specifications')->rows(4)->columnSpanFull(),
        ];
    }

    private static function missingFields(Get $get): string
    {
        $missing = [];
        foreach (Locale::cases() as $locale) {
            $fields = [];
            foreach (ManageRentalDraft::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
                if (blank($get($locale->value.'.'.$field))) {
                    $fields[] = $label;
                }
            }
            if ($fields !== []) {
                $missing[] = strtoupper($locale->value).' '.implode(', ', $fields);
            }
        }
        if (blank($get('price_vnd')) && blank($get('price_usd'))) {
            $missing[] = 'Daily price';
        }
        if (blank($get('cover_media_id'))) {
            $missing[] = 'Cover image';
        }

        return $missing === [] ? 'Core draft fields are filled.' : implode(' · ', $missing);
    }

    private static function media(string $key, string $label): Select
    {
        return Select::make($key)->label($label)->searchable()
            ->getSearchResultsUsing(function (string $search): array {
                return Media::query()->with('translations')
                    ->whereHas('translations', fn ($query) => $query->whereLike('alt_text', '%'.$search.'%'))
                    ->orWhere('public_id', $search)->limit(30)->get()
                    ->mapWithKeys(fn (Media $media): array => [$media->id => self::mediaLabel($media)])->all();
            })
            ->getOptionLabelUsing(function ($value): ?string {
                $media = Media::query()->with('translations')->find($value);

                return $media ? self::mediaLabel($media) : null;
            })
            ->helperText('Search by alt text or paste an image ID from Media library.');
    }

    private static function mediaLabel(Media $media): string
    {
        $alt = $media->altText(Locale::English) ?? $media->altText(Locale::Vietnamese);

        return $alt ? $alt.' · #'.$media->id : $media->public_id;
    }
}
