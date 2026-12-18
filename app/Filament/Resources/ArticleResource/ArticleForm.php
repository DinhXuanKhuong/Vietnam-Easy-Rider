<?php

namespace App\Filament\Resources\ArticleResource;

use App\Actions\ManageArticleDraft;
use App\Enums\Locale;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Media;
use App\Models\Rental;
use App\Models\Tour;
use Filament\Forms\Components\RichEditor;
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
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ArticleForm
{
    public static function build(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Article')->columnSpanFull()->tabs([
                Tab::make('General')->schema([
                    self::category(),
                    Select::make('destination_key')->label('Destination guide')
                        ->options(__('destinations.names', locale: 'en'))
                        ->helperText('Optional. Published guides appear under Explore by Destination.'),
                    TextInput::make('author_display_name')->label('Author display name')->maxLength(120)
                        ->helperText('Optional. Defaults to the author account name.'),
                    Toggle::make('is_featured')->label('Feature this article'),
                    TextEntry::make('missing')->label('Draft checklist')->columnSpanFull()->state(self::missingFields(...)),
                ])->columns(2),
                Tab::make('English')->schema(self::translationFields('en'))->columns(2),
                Tab::make('Tiếng Việt')->schema(self::translationFields('vi'))->columns(2),
                Tab::make('Related')->schema([
                    Select::make('related_tour_ids')->label('Related tours')->multiple()->searchable()
                        ->options(fn (): array => Tour::query()->with('translations')->orderByDesc('id')->get()
                            ->mapWithKeys(fn (Tour $tour): array => [$tour->id => $tour->translation(Locale::English)?->title
                                ?? $tour->translations->first()?->title ?? 'Tour #'.$tour->id])->all())
                        ->helperText('Only published tours with a translation in the active language appear on the website.'),
                    Select::make('related_rental_ids')->label('Related motorbike rentals')->multiple()->searchable()
                        ->options(fn (): array => Rental::query()->with('translations')->orderByDesc('id')->get()
                            ->mapWithKeys(fn (Rental $rental): array => [$rental->id => $rental->translation(Locale::English)?->title
                                ?? $rental->translations->first()?->title ?? 'Rental #'.$rental->id])->all())
                        ->helperText('Only published rentals with a translation in the active language appear on the website.'),
                ])->columns(2),
                Tab::make('Media')->schema([
                    self::media('cover_media_id', 'Cover image')->live(),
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
            TextInput::make($locale.'.title')->label('Article title')->maxLength(255)->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($locale): void {
                    if (filled($state) && blank($get($locale.'.slug'))) {
                        $set($locale.'.slug', rtrim(substr(Str::slug($state), 0, 160), '-'));
                    }
                }),
            TextInput::make($locale.'.slug')->label('URL slug')->maxLength(160)->regex('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/')->live(onBlur: true),
            Textarea::make($locale.'.excerpt')->label('Excerpt')->columnSpanFull()->live(onBlur: true),
            RichEditor::make($locale.'.body')->label('Body')->columnSpanFull()
                ->toolbarButtons([
                    ['h2', 'h3', 'bold', 'italic', 'blockquote'],
                    ['bulletList', 'orderedList', 'link'],
                    ['undo', 'redo'],
                ]),
        ];
    }

    private static function missingFields(Get $get): string
    {
        $missing = [];
        foreach (Locale::cases() as $locale) {
            $fields = [];
            foreach (ManageArticleDraft::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
                $value = $get($locale->value.'.'.$field);
                if ($field === 'body' && is_string($value)) {
                    $value = trim(strip_tags($value));
                }
                if (blank($value)) {
                    $fields[] = $label;
                }
            }
            if ($fields !== []) {
                $missing[] = strtoupper($locale->value).' '.implode(', ', $fields);
            }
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

    private static function category(): Select
    {
        return Select::make('article_category_id')->label('Category')->required()->searchable()
            ->options(fn (): array => ArticleCategory::query()->with('translations')->orderBy('sort_order')->orderBy('id')->get()
                ->mapWithKeys(fn (ArticleCategory $record): array => [$record->id => $record->translation(Locale::English)?->name
                    ?? $record->translations->first()?->name ?? '#'.$record->id])->all())
            ->createOptionForm([
                TextInput::make('en')->label('Name (EN)')->required()->maxLength(140),
                TextInput::make('vi')->label('Name (VI)')->required()->maxLength(140),
            ])
            ->createOptionUsing(function (array $data): int {
                Gate::authorize('create', Article::class);

                return DB::transaction(function () use ($data): int {
                    $record = ArticleCategory::query()->create();
                    foreach (Locale::cases() as $locale) {
                        $name = $data[$locale->value];
                        $slug = Str::slug(strip_tags($name));
                        if ($slug === '') {
                            throw ValidationException::withMessages([$locale->value => 'Enter a name with letters or numbers.']);
                        }
                        try {
                            $record->translations()->create(['locale' => $locale, 'name' => $name, 'slug' => $slug]);
                        } catch (UniqueConstraintViolationException) {
                            throw ValidationException::withMessages([$locale->value => 'A category with this slug already exists.']);
                        }
                    }

                    return $record->id;
                });
            });
    }
}
