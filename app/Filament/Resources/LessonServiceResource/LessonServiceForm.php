<?php

namespace App\Filament\Resources\LessonServiceResource;

use App\Actions\ManageLessonService;
use App\Enums\Locale;
use App\Models\Media;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class LessonServiceForm
{
    public static function build(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Riding Lessons')->columnSpanFull()->tabs([
                Tab::make('General')->schema([
                    TextInput::make('price_vnd')->label('Lesson price (VND)')->suffix('VND')->integer()->minValue(0)->maxValue(99999999999999)->live(onBlur: true),
                    TextInput::make('price_usd')->label('Lesson price (USD)')->prefix('$')->suffix('USD')->integer()->minValue(0)->maxValue(999999999)->helperText('Shown on the English version. Leave blank to auto-convert from VND.'),
                    Select::make('price_unit')->label('Price unit')->options(['day' => 'Per day', 'session' => 'Per session', 'course' => 'Per course'])->default('day')->required(),
                    TextEntry::make('missing')->label('Draft checklist')->columnSpanFull()->state(self::missingFields(...)),
                ])->columns(2),
                Tab::make('English')->schema(self::translationFields('en'))->columns(2),
                Tab::make('Tiếng Việt')->schema(self::translationFields('vi'))->columns(2),
                Tab::make('Media')->schema([
                    self::media('cover_media_id', 'Optional image'),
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
            TextInput::make($locale.'.title')->label('Service title')->maxLength(255)->live(onBlur: true),
            TextInput::make($locale.'.price_unit_label')->label('Custom unit label (optional)')->maxLength(120)
                ->helperText('Leave blank to use the default session or course label.'),
            Textarea::make($locale.'.body')->label('Description')->rows(6)->columnSpanFull()->live(onBlur: true),
        ];
    }

    private static function missingFields(Get $get): string
    {
        $missing = [];
        foreach (Locale::cases() as $locale) {
            $fields = [];
            foreach (ManageLessonService::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
                if (blank($get($locale->value.'.'.$field))) {
                    $fields[] = $label;
                }
            }
            if ($fields !== []) {
                $missing[] = strtoupper($locale->value).' '.implode(', ', $fields);
            }
        }
        if (blank($get('price_vnd'))) {
            $missing[] = 'Price';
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
            ->helperText('Optional. Search by alt text or paste an image ID from Media library.');
    }

    private static function mediaLabel(Media $media): string
    {
        $alt = $media->altText(Locale::English) ?? $media->altText(Locale::Vietnamese);

        return $alt ? $alt.' · #'.$media->id : $media->public_id;
    }
}
