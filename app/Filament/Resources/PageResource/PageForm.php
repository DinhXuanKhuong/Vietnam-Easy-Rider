<?php

namespace App\Filament\Resources\PageResource;

use App\Actions\ManagePageDraft;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Models\Page;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PageForm
{
    public static function build(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Page')->columnSpanFull()->tabs([
                Tab::make('General')->schema([
                    Select::make('page_key')
                        ->label('Page slot')
                        ->required()
                        ->disabledOn('edit')
                        ->options(fn (?Page $record): array => collect(PageKey::cases())
                            ->filter(function (PageKey $key) use ($record): bool {
                                if ($record && $record->page_key === $key) {
                                    return true;
                                }

                                return ! Page::query()->where('page_key', $key->value)->exists();
                            })
                            ->mapWithKeys(fn (PageKey $key): array => [$key->value => $key->label()])
                            ->all())
                        ->helperText('Each core page slot can be created once and edited in English and Vietnamese.'),
                    TextEntry::make('missing')->label('Publish readiness')->columnSpanFull()->state(self::missingFields(...)),
                ]),
                Tab::make('English')->schema(self::translationFields('en')),
                Tab::make('Tiếng Việt')->schema(self::translationFields('vi')),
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
            TextInput::make($locale.'.title')->label('Page title')->maxLength(255)->live(onBlur: true),
            Textarea::make($locale.'.summary')->label('Summary / intro')->rows(3)->columnSpanFull(),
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
            foreach (ManagePageDraft::REQUIRED_TRANSLATION_FIELDS as $field => $label) {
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

        return $missing === [] ? 'Core bilingual fields are filled.' : implode(' · ', $missing);
    }
}
