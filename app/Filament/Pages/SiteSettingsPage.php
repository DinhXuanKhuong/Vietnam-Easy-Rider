<?php

namespace App\Filament\Pages;

use App\Actions\ManageSiteSettings;
use App\Enums\Locale;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Services\SiteSettings;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * @property-read Schema $form
 */
class SiteSettingsPage extends Page
{
    protected static ?string $slug = 'site-settings';

    protected static ?string $navigationLabel = 'Site Settings';

    protected static ?string $title = 'Site Settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user !== null && Gate::forUser($user)->allows('manage', SiteSetting::class);
    }

    public function mount(): void
    {
        $this->form->fill(app(SiteSettings::class)->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Site Settings')->columnSpanFull()->tabs([
                    Tab::make('Brand')->schema([
                        TextInput::make('brand.site_name')->label('Site name')->required()->maxLength(120),
                        self::mediaSelect('brand.logo_media_id', 'Logo image'),
                        TextInput::make('brand.tagline_en')->label('Tagline (EN)')->maxLength(255),
                        TextInput::make('brand.tagline_vi')->label('Tagline (VI)')->maxLength(255),
                    ])->columns(2),
                    Tab::make('Contact & Social')->schema([
                        TextInput::make('contact.phone')->label('Phone / hotline')->maxLength(40),
                        TextInput::make('contact.email')->label('Contact email')->email()->maxLength(160),
                        TextInput::make('contact.address_en')->label('Address (EN)')->maxLength(255),
                        TextInput::make('contact.address_vi')->label('Address (VI)')->maxLength(255),
                        TextInput::make('contact.whatsapp_url')
                            ->label('WhatsApp URL (HTTPS)')
                            ->helperText('Use official https://wa.me/<international-number> without query parameters.')
                            ->maxLength(500)
                            ->rules(['nullable', 'url:https']),
                        TextInput::make('contact.zalo_url')
                            ->label('Zalo URL (HTTPS)')
                            ->helperText('Use official https://zalo.me/<id> without query parameters.')
                            ->maxLength(500)
                            ->rules(['nullable', 'url:https']),
                        TextInput::make('contact.instagram_url')->label('Instagram URL (HTTPS)')->maxLength(500)->rules(['nullable', 'url:https']),
                        TextInput::make('contact.facebook_url')->label('Facebook URL (HTTPS)')->maxLength(500)->rules(['nullable', 'url:https']),
                    ])->columns(2),
                    Tab::make('CTA')->schema([
                        TextInput::make('cta.primary_label_en')->label('Primary CTA label (EN)')->maxLength(80),
                        TextInput::make('cta.primary_label_vi')->label('Primary CTA label (VI)')->maxLength(80),
                        TextInput::make('cta.secondary_label_en')->label('Secondary CTA label (EN)')->maxLength(80),
                        TextInput::make('cta.secondary_label_vi')->label('Secondary CTA label (VI)')->maxLength(80),
                        Textarea::make('cta.booking_note_en')->label('Booking note (EN)')->maxLength(255),
                        Textarea::make('cta.booking_note_vi')->label('Booking note (VI)')->maxLength(255),
                    ])->columns(2),
                    Tab::make('Home Hero')->schema([
                        TextInput::make('hero.eyebrow_en')->label('Eyebrow (EN)')->maxLength(120),
                        TextInput::make('hero.eyebrow_vi')->label('Eyebrow (VI)')->maxLength(120),
                        TextInput::make('hero.headline_en')->label('Headline (EN)')->maxLength(180),
                        TextInput::make('hero.headline_vi')->label('Headline (VI)')->maxLength(180),
                        Textarea::make('hero.subheadline_en')->label('Subheadline (EN)')->maxLength(400),
                        Textarea::make('hero.subheadline_vi')->label('Subheadline (VI)')->maxLength(400),
                        self::mediaSelect('hero.image_media_id', 'Hero image')->columnSpanFull(),
                    ])->columns(2),
                    Tab::make('Footer')->schema([
                        Textarea::make('footer.about_en')->label('Footer summary (EN)')->maxLength(400),
                        Textarea::make('footer.about_vi')->label('Footer summary (VI)')->maxLength(400),
                        TextInput::make('footer.copyright_en')->label('Copyright (EN)')->maxLength(160),
                        TextInput::make('footer.copyright_vi')->label('Copyright (VI)')->maxLength(160),
                    ])->columns(2),
                    Tab::make('Currency')->schema([
                        Toggle::make('currency.show_usd_reference')
                            ->label('Show USD reference alongside VND'),
                        TextInput::make('currency.vnd_per_usd')
                            ->label('VND per 1 USD')
                            ->numeric()
                            ->integer()
                            ->minValue(1000)
                            ->maxValue(1000000)
                            ->helperText('Required when USD reference display is enabled.'),
                    ])->columns(2),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save settings')
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        try {
            $saved = app(ManageSiteSettings::class)->save(Filament::auth()->user(), $state);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(Arr::prependKeysWith($error->errors(), 'data.'));
        }

        $this->form->fill($saved);

        Notification::make()
            ->success()
            ->title('Site settings saved.')
            ->send();
    }

    private static function mediaSelect(string $key, string $label): Select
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
