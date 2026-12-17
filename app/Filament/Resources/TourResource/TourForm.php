<?php

namespace App\Filament\Resources\TourResource;

use App\Actions\ManageTourDraft;
use App\Enums\Locale;
use App\Models\Media;
use App\Models\Region;
use App\Models\Tour;
use App\Models\TourCategory;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TourForm
{
    public static function build(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Tour')->columnSpanFull()->tabs([
                Tab::make('General')->schema([
                    self::taxonomy('region_id', 'Region', Region::class),
                    self::taxonomy('tour_category_id', 'Category', TourCategory::class),
                    TextInput::make('duration_days')->label('Days')->integer()->minValue(1)->maxValue(65535)->default(1)->required()->live(onBlur: true),
                    TextInput::make('max_duration_days')->label('Longer option (days)')->integer()->gt('duration_days')->maxValue(65535)->helperText('Describe the longer option in each language.'),
                    Toggle::make('easy_rider')->label('Easy Rider passenger option')->default(true),
                    Toggle::make('self_riding')->label('Guided self-riding option'),
                    TextInput::make('duration_nights')->label('Nights')->integer()->minValue(0)->default(0)->lte('duration_days')->required(),
                    TextInput::make('distance_km')->label('Distance (km)')->integer()->minValue(1)->maxValue(65535),
                    Toggle::make('is_featured')->label('Prefer as a fallback')->helperText('Set the primary order under Featured tour order in the tours list.'),
                    TextEntry::make('missing')->label('Draft checklist')->columnSpanFull()->state(self::missingFields(...)),
                ])->columns(2),
                Tab::make('English')->schema(self::translationFields('en'))->columns(2),
                Tab::make('Tiếng Việt')->schema(self::translationFields('vi'))->columns(2),
                Tab::make('Itinerary')->schema([
                    Repeater::make('days')->label('Days')->defaultItems(0)
                        ->maxItems(fn (Get $get): int => max(1, (int) $get('duration_days')))
                        ->reorderableWithButtons()->collapsible()->live()
                        ->schema([
                            self::media('media_id', 'Day image'),
                            TextInput::make('distance_km')->label('Estimated distance (km)')->integer()->minValue(0)->maxValue(65535),
                            TextInput::make('riding_minutes')->label('Estimated riding time (minutes)')->integer()->minValue(0)->maxValue(1440),
                            ...self::dayFields('en', 'EN'),
                            ...self::dayFields('vi', 'VI'),
                        ])->columns(2),
                    Repeater::make('stops')->label('Map stops')->defaultItems(0)->reorderableWithButtons()->collapsible()->live()
                        ->schema([
                            TextInput::make('latitude')->required()->numeric()->minValue(-90)->maxValue(90)->step('0.000001'),
                            TextInput::make('longitude')->required()->numeric()->minValue(-180)->maxValue(180)->step('0.000001'),
                            TextInput::make('en.name')->label('Stop name (EN)')->maxLength(255),
                            TextInput::make('vi.name')->label('Stop name (VI)')->maxLength(255),
                        ])->columns(2),
                ]),
                Tab::make('Pricing')->schema([
                    Toggle::make('quote_only')->label('Price by request')->helperText('Hide public rates and price offers until a quote is available.')->live(),
                    TextInput::make('price_vnd')->label('Tour price / day (VND)')->suffix('VND / day')->integer()->minValue(0)->maxValue(99999999999999)->live(onBlur: true),
                    TextInput::make('price_usd')->label('Tour price / day (USD)')->prefix('$')->suffix('USD / day')->integer()->minValue(0)->maxValue(999999999)->helperText('Shown on the English version. Leave blank to auto-convert from VND.'),
                    Select::make('price_unit')->label('Price unit')->options(['person' => 'Per person / day', 'group' => 'Per group / day'])->default('person')->required(),
                ])->columns(2),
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
            TextInput::make($locale.'.title')->label('Tour title')->maxLength(255)->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($locale): void {
                    if (filled($state) && blank($get($locale.'.slug'))) {
                        $set($locale.'.slug', rtrim(substr(Str::slug($state), 0, 160), '-'));
                    }
                }),
            TextInput::make($locale.'.slug')->label('URL slug')->maxLength(160)->regex('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/')->live(onBlur: true),
            TextInput::make($locale.'.start_location')->label('Start location')->maxLength(255)->live(onBlur: true),
            TextInput::make($locale.'.end_location')->label('End location')->maxLength(255)->live(onBlur: true),
            Textarea::make($locale.'.excerpt')->label('Summary')->columnSpanFull()->live(onBlur: true),
            Textarea::make($locale.'.body')->label('Description')->rows(5)->columnSpanFull()->live(onBlur: true),
            TagsInput::make($locale.'.highlights')->label('Highlights')->nestedRecursiveRules(['string', 'max:255']),
            Textarea::make($locale.'.extension')->label('Longer itinerary option')->columnSpanFull(),
            TagsInput::make($locale.'.included')->label('Included')->nestedRecursiveRules(['string', 'max:255']),
            TagsInput::make($locale.'.excluded')->label('Excluded')->nestedRecursiveRules(['string', 'max:255']),
        ];
    }

    private static function dayFields(string $key, string $language): array
    {
        return [
            TextInput::make($key.'.title')->label("Day title ($language)")->maxLength(255),
            TextInput::make($key.'.origin')->label("Departure point ($language)")->maxLength(255),
            TextInput::make($key.'.meals')->label("Meals ($language)")->maxLength(255),
            TextInput::make($key.'.accommodation')->label("Accommodation ($language)")->maxLength(255),
            TextInput::make($key.'.destination')->label("Destination ($language)")->maxLength(255),
            Textarea::make($key.'.description')->label("Day description ($language)")->columnSpanFull(),
        ];
    }

    private static function missingFields(Get $get): string
    {
        $missing = [];
        foreach (Locale::cases() as $locale) {
            $fields = [];
            foreach (ManageTourDraft::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
                if (blank($get($locale->value.'.'.$field))) {
                    $fields[] = $label;
                }
            }
            if ($fields !== []) {
                $missing[] = strtoupper($locale->value).' '.implode(', ', $fields);
            }
        }
        if (blank($get('price_vnd')) && ! $get('quote_only')) {
            $missing[] = 'Price';
        }
        if (blank($get('cover_media_id'))) {
            $missing[] = 'Cover image';
        }
        $days = array_values($get('days') ?? []);
        if (count($days) !== (int) $get('duration_days')) {
            $missing[] = 'An itinerary entry for each day';
        }
        foreach ($days as $index => $day) {
            $missingTitles = self::missingLocales($day, 'title');
            if ($missingTitles !== []) {
                $missing[] = 'Day '.($index + 1).' title ('.implode(', ', $missingTitles).')';
            }
        }
        foreach (array_values($get('stops') ?? []) as $index => $stop) {
            $missingNames = self::missingLocales($stop, 'name');
            if ($missingNames !== []) {
                $missing[] = 'Stop '.($index + 1).' name ('.implode(', ', $missingNames).')';
            }
        }

        return $missing === [] ? 'Core draft fields are filled.' : implode(' · ', $missing);
    }

    private static function missingLocales(array $localizedFields, string $field): array
    {
        $missing = [];
        foreach (Locale::cases() as $locale) {
            if (blank($localizedFields[$locale->value][$field] ?? null)) {
                $missing[] = strtoupper($locale->value);
            }
        }

        return $missing;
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

    /** @param class-string<Region|TourCategory> $model */
    private static function taxonomy(string $key, string $label, string $model): Select
    {
        return Select::make($key)->label($label)->required()->searchable()
            ->options(fn (): array => $model::query()->with('translations')->orderBy('sort_order')->orderBy('id')->get()
                ->mapWithKeys(fn (Model $record): array => [$record->id => $record->translations->firstWhere('locale', '===', Locale::English)?->name
                    ?? $record->translations->first()?->name ?? '#'.$record->id])->all())
            ->createOptionForm([
                TextInput::make('en')->label('Name (EN)')->required()->maxLength(140),
                TextInput::make('vi')->label('Name (VI)')->required()->maxLength(140),
            ])
            ->createOptionUsing(function (array $data) use ($model): int {
                Gate::authorize('create', Tour::class);

                return DB::transaction(function () use ($model, $data): int {
                    $record = $model::query()->create();
                    foreach (Locale::cases() as $locale) {
                        $name = $data[$locale->value];
                        $slug = Str::slug(strip_tags($name));
                        if ($slug === '') {
                            throw ValidationException::withMessages([$locale->value => 'Enter a name with letters or numbers.']);
                        }
                        try {
                            $record->translations()->create(['locale' => $locale, 'name' => $name, 'slug' => $slug]);
                        } catch (UniqueConstraintViolationException) {
                            throw ValidationException::withMessages([$locale->value => 'A name with this slug already exists.']);
                        }
                    }

                    return $record->id;
                });
            });
    }
}
