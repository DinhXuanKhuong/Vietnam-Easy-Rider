<?php

namespace Tests\Feature;

use App\Actions\ManageRentalDraft;
use App\Actions\ManageSiteSettings;
use App\Actions\RentalPublication;
use App\Actions\StoreMedia;
use App\Enums\AdminRole;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Filament\Resources\RentalResource\Pages\CreateRental;
use App\Filament\Resources\RentalResource\Pages\EditRental;
use App\Filament\Resources\RentalResource\Pages\ListRentals;
use App\Filament\Resources\RentalResource\Pages\ViewRental;
use App\Models\Media;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class RentalCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $this->owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->editor = User::factory()->create(['admin_role' => AdminRole::Editor]);
    }

    public function test_static_rental_preview_remains_available_when_no_managed_rentals_are_published(): void
    {
        $this->get('/en/motorbike-rental/')->assertOk()->assertSee('Honda CRF300L');
        $this->get('/vi/thue-xe/')->assertOk()->assertSee('Honda Air Blade');
        $this->get('/en/motorbike-rental/crf300l/')->assertOk()->assertSee('Honda CRF300L');
    }

    public function test_approved_fleet_updates_existing_air_blade_and_preserves_fractional_usd_prices(): void
    {
        $manage = app(ManageRentalDraft::class);
        $data = $this->readyData();
        $data['en']['slug'] = 'honda-air-blade';
        $data['vi']['slug'] = 'thue-xe-honda-air-blade';
        $airBlade = $manage->save($this->owner, $data);
        app(RentalPublication::class)->publish($this->owner, $airBlade);

        $this->artisan('content:load-approved', ['--owner' => $this->owner->email, '--rental-fleet' => true])
            ->assertSuccessful();
        $this->artisan('content:load-approved', ['--owner' => $this->owner->email, '--rental-fleet' => true])
            ->assertSuccessful();

        $this->assertDatabaseCount('rentals', 7);
        $this->assertSame(5.0, $airBlade->fresh()->price_usd);
        $this->assertSame('thue-xe-honda-air-blade', $airBlade->fresh()->translation(Locale::Vietnamese)->slug);
        $this->get('/en/motorbike-rental/')->assertOk()->assertSee('$4.50 USD / day');
        $this->get('/en/motorbike-rental/honda-lead/')
            ->assertOk()
            ->assertSee('$4.50 USD / day')
            ->assertSee('"price":4.5', false);
        $this->get('/vi/thue-xe/thue-xe-honda-lead/')->assertOk()->assertSee('≈ 115.000 ₫ / ngày')->assertSee('Giá quy đổi tham khảo');
    }

    public function test_editor_can_create_edit_and_duplicate_draft_but_cannot_publish_or_delete(): void
    {
        $data = $this->readyData();
        $data['en']['specifications'] = '<script>alert(1)</script>Engine: 155cc';

        $this->actingAs($this->editor);
        Livewire::test(CreateRental::class)
            ->fillForm($data)
            ->call('create')
            ->assertHasNoFormErrors();

        $rental = Rental::query()->with(['translations', 'gallery'])->firstOrFail();
        $this->assertSame(PublishStatus::Draft, $rental->status);
        $this->assertSame(350000, $rental->price_vnd);
        $this->assertSame('alert(1)Engine: 155cc', $rental->translation(Locale::English)->specifications);
        $this->assertCount(1, $rental->gallery);

        $data['price_vnd'] = 400000;
        Livewire::test(EditRental::class, ['record' => $rental->id])
            ->fillForm($data)
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(400000, $rental->fresh()->price_vnd);

        Livewire::test(ListRentals::class)
            ->callTableAction('duplicate', $rental)
            ->assertHasNoActionErrors();
        $this->assertDatabaseCount('rentals', 2);

        $this->assertTrue(Gate::forUser($this->editor)->denies('publish', $rental));
        $this->assertTrue(Gate::forUser($this->editor)->denies('delete', $rental));
        try {
            app(RentalPublication::class)->publish($this->editor, $rental);
            $this->fail('Editor was able to publish a rental.');
        } catch (AuthorizationException) {
            $this->assertSame(PublishStatus::Draft, $rental->fresh()->status);
        }
    }

    public function test_incomplete_or_legacy_rental_is_blocked_from_publication(): void
    {
        $data = $this->readyData();
        $data['en']['slug'] = 'crf300l';
        unset($data['vi'], $data['price_vnd'], $data['cover_media_id']);
        $rental = app(ManageRentalDraft::class)->save($this->owner, $data);

        try {
            app(RentalPublication::class)->publish($this->owner, $rental);
            $this->fail('An incomplete rental was published.');
        } catch (ValidationException $error) {
            foreach (['price_vnd', 'cover_media_id', 'vi.title', 'en.slug'] as $field) {
                $this->assertArrayHasKey($field, $error->errors());
            }
        }

        $this->assertSame(PublishStatus::Draft, $rental->fresh()->status);
        $this->assertDatabaseEmpty('rental_public_slugs');
        $this->assertDatabaseEmpty('audit_logs');
    }

    public function test_missing_image_variant_or_alt_blocks_rental_publication(): void
    {
        $rental = app(ManageRentalDraft::class)->save($this->owner, $this->readyData());
        Storage::disk('media')->deleteDirectory($rental->cover->path);
        $rental->cover->translations()->where('locale', 'vi')->delete();

        try {
            app(RentalPublication::class)->publish($this->owner, $rental);
            $this->fail('A rental with broken media was published.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('media.'.$rental->cover_media_id, $error->errors());
            $this->assertArrayHasKey('media.'.$rental->cover_media_id.'.vi', $error->errors());
        }

        $this->assertSame(PublishStatus::Draft, $rental->fresh()->status);
    }

    public function test_private_preview_requires_auth_permission_and_valid_signature(): void
    {
        $rental = app(ManageRentalDraft::class)->save($this->owner, $this->readyData());
        $url = URL::temporarySignedRoute('filament.admin.rentals.preview', now()->addMinutes(30), ['rental' => $rental, 'locale' => 'vi']);

        $this->get($url)->assertRedirect('/admin/login');
        $this->get('/en/motorbike-rental/honda-xr150l/')->assertNotFound();
        $this->get('/en/motorbike-rental/')->assertDontSee('Honda XR150L');

        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        $response = $this->actingAs($this->editor)->get($url)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Bản xem trước riêng tư')
            ->assertSee('Honda XR150L Tây Nguyên')
            ->assertDontSee('Honda XR150L Dual Sport');
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);

        $this->get(route('filament.admin.rentals.preview', ['rental' => $rental, 'locale' => 'vi']))->assertForbidden();
        $expired = URL::temporarySignedRoute('filament.admin.rentals.preview', now()->subMinute(), ['rental' => $rental, 'locale' => 'vi']);
        $this->get($expired)->assertForbidden();
    }

    public function test_owner_publishes_updates_redirects_and_archives_rental_with_media_and_contact_context(): void
    {
        $data = $this->readyData();
        $rental = app(ManageRentalDraft::class)->save($this->owner, $data);
        $cover = $rental->cover;
        $coverSize = max(array_keys($cover->variants));
        $coverUrl = route('media.rentals.show', ['image' => $cover->public_id, 'size' => $coverSize], absolute: false);

        // Draft media is private and unpublished rental is hidden.
        $this->get($coverUrl)->assertNotFound();

        $this->actingAs($this->owner);
        Livewire::test(ViewRental::class, ['record' => $rental->id])->callAction('publish')->assertHasNoActionErrors();
        $this->assertSame(PublishStatus::Published, $rental->fresh()->status);

        // Published cover becomes public and Editor can no longer modify it.
        $this->get($coverUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertTrue(Gate::forUser($this->editor)->denies('update', $cover));

        // Localized catalog & detail pages render daily price, specs, gallery, and related CTAs.
        $this->get('/en/motorbike-rental/')->assertOk()
            ->assertSee('Honda XR150L Dual Sport')
            ->assertSee('$13 USD / day')
            ->assertSee('/en/motorbike-rental/honda-xr150l/')
            ->assertSee('/vi/thue-xe/');
        $this->get('/vi/thue-xe/')->assertOk()
            ->assertSee('Honda XR150L Tây Nguyên')
            ->assertSee('350.000 ₫ / ngày')
            ->assertSee('/vi/thue-xe/honda-xr150l-tay-nguyen/')
            ->assertSee('/en/motorbike-rental/');

        $this->get('/en/motorbike-rental/honda-xr150l/')->assertOk()
            ->assertSee('<h1>Honda XR150L Dual Sport</h1>', false)
            ->assertSee('$13 USD / day')
            ->assertSee('Engine: 150cc')
            ->assertSee($coverUrl)
            ->assertSee('/vi/thue-xe/honda-xr150l-tay-nguyen/')
            ->assertSee('/en/riding-lessons/')
            ->assertSee('/en/tours/')
            ->assertSee('service=hire&amp;rental-id='.$rental->id, false);

        // Contact CTA preserves rental context across language switches.
        $this->get('/en/contact/?service=hire&rental-id='.$rental->id)->assertOk()
            ->assertSee('I’m interested in renting this motorbike: Honda XR150L Dual Sport.')
            ->assertSee('name="rental_id" value="'.$rental->id.'"', false)
            ->assertSee('data-language-switch href="/vi/lien-he?service=hire&amp;rental-id='.$rental->id.'"', false);
        $this->get('/vi/lien-he/?service=hire&rental-slug=honda-xr150l-tay-nguyen')->assertOk()
            ->assertSee('Tôi quan tâm đến việc thuê xe: Honda XR150L Tây Nguyên.')
            ->assertSee('name="rental_id" value="'.$rental->id.'"', false)
            ->assertSee('data-language-switch href="/en/contact?service=hire&amp;rental-id='.$rental->id.'"', false);
        $this->get('/vi/lien-he/?service[]=hire&rental-id[]=1')->assertOk()
            ->assertSee('data-language-switch href="/en/contact"', false);

        // Direct save on published rental is forbidden; confirmed public update works and creates 301 redirect.
        $data['en']['slug'] = 'honda-xr150l-pro';
        $data['price_vnd'] = 420000;
        Livewire::test(EditRental::class, ['record' => $rental->id])->fillForm($data)->call('save')->assertForbidden();
        Livewire::test(EditRental::class, ['record' => $rental->id])->fillForm($data)
            ->callAction(TestAction::make('updatePublished')->schemaComponent('form-actions', 'content'))->assertHasNoActionErrors();

        $this->get('/en/motorbike-rental/honda-xr150l/')->assertStatus(301)->assertRedirect('/en/motorbike-rental/honda-xr150l-pro/');
        $this->get('/en/motorbike-rental/honda-xr150l-pro/')->assertOk()->assertSee('$16 USD / day');

        // Invalid public update rolls back cleanly.
        $broken = $data;
        $broken['en']['slug'] = 'broken-bike';
        $broken['cover_media_id'] = null;
        try {
            app(ManageRentalDraft::class)->updatePublished($this->owner, $rental, $broken);
            $this->fail('An invalid public update went live.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('cover_media_id', $error->errors());
        }
        $this->get('/en/motorbike-rental/broken-bike/')->assertNotFound();
        $this->get('/en/motorbike-rental/honda-xr150l-pro/')->assertOk();

        // Another rental cannot claim a historical slug.
        $otherData = $this->readyData();
        $otherData['en']['slug'] = 'honda-xr150l';
        $otherData['vi']['slug'] = 'xe-khac';
        try {
            app(ManageRentalDraft::class)->save($this->owner, $otherData);
            $this->fail('Historical rental slug was claimed by another rental.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('en.slug', $error->errors());
        }

        // Archive hides detail, redirects, catalog, contact context, and revokes public media access.
        Livewire::test(ViewRental::class, ['record' => $rental->id])->callAction('archive')->assertHasNoActionErrors();
        $this->get('/en/motorbike-rental/honda-xr150l/')->assertNotFound();
        $this->get('/en/motorbike-rental/honda-xr150l-pro/')->assertNotFound();
        $this->get('/vi/thue-xe/honda-xr150l-tay-nguyen/')->assertNotFound();
        $this->get($coverUrl)->assertNotFound();
        $this->get('/en/contact/?service=hire&rental-id='.$rental->id)->assertOk()
            ->assertDontSee('name="rental_id"', false);

        // Reopen returns to draft; previously published rental cannot be hard deleted.
        Livewire::test(ViewRental::class, ['record' => $rental->id])->callAction('reopen')->assertHasNoActionErrors();
        $this->assertSame(PublishStatus::Draft, $rental->fresh()->status);
        $this->assertTrue(Gate::forUser($this->owner)->denies('delete', $rental->fresh()));
        $this->assertDatabaseCount('audit_logs', 4);
    }

    public function test_rental_catalog_paginates_twelve_and_hides_draft_and_archived_records(): void
    {
        $this->freezeSecond();
        for ($i = 1; $i <= 13; $i++) {
            $this->publishedRental(sprintf('Bike %02d', $i), sprintf('Xe %02d', $i));
        }
        $draft = Rental::factory()->create(['status' => PublishStatus::Draft]);
        $draft->translations()->create(['locale' => 'en', 'slug' => 'draft-bike', 'title' => 'Hidden Draft Bike']);
        $archived = Rental::factory()->create(['status' => PublishStatus::Archived, 'published_at' => now()->subDay()]);
        $archived->translations()->create(['locale' => 'en', 'slug' => 'archived-bike', 'title' => 'Hidden Archived Bike']);

        $first = $this->get('/en/motorbike-rental/')->assertOk()
            ->assertDontSee('Hidden Draft Bike')
            ->assertDontSee('Hidden Archived Bike')
            ->assertSee('page=2');
        $this->assertSame(
            array_map(fn (int $i): string => sprintf('Bike %02d', $i), range(1, 12)),
            $first->viewData('results')->pluck('title')->all(),
        );

        $second = $this->get('/en/motorbike-rental/?page=2')->assertOk();
        $this->assertSame(['Bike 13'], $second->viewData('results')->pluck('title')->all());
    }

    public function test_filters_comparison_and_inquiry_share_published_rental_prices(): void
    {
        app(ManageSiteSettings::class)->save($this->owner, ['currency' => ['vnd_per_usd' => 26667]]);
        config(['seo.allow_indexing' => true]);
        $scooter = $this->publishedRental('Scooter One', 'Xe ga số một');
        $scooter->update(['price_usd' => 5, 'price_vnd' => 133335, 'price_vnd_estimated' => true, 'transmission' => 'automatic', 'bike_type' => 'scooter', 'engine_cc' => 125]);
        $street = $this->publishedRental('Street Two', 'Xe phố số hai');
        $street->update(['price_usd' => 7, 'price_vnd' => 186669, 'price_vnd_estimated' => true, 'transmission' => 'manual', 'bike_type' => 'street']);
        $third = $this->publishedRental('Street Three', 'Xe phố số ba');
        $third->update(['price_usd' => 8, 'price_vnd' => 213336, 'price_vnd_estimated' => true, 'transmission' => 'manual', 'bike_type' => 'street']);
        $crf = $this->publishedRental('Honda CRF300L', 'Honda CRF300L');
        $crf->update(['price_usd' => 30, 'price_vnd' => 800000, 'transmission' => 'manual', 'bike_type' => 'dual_sport']);
        $draft = Rental::factory()->create(['transmission' => 'manual', 'bike_type' => 'dual_sport']);
        $draft->translations()->create(['locale' => 'en', 'slug' => 'private-fixture', 'title' => 'Private Fixture']);

        $this->get('/vi/thue-xe/?sort=price')->assertOk()
            ->assertSeeInOrder(['≈ 135.000 ₫ / ngày', '≈ 185.000 ₫ / ngày', '≈ 215.000 ₫ / ngày', '800.000 ₫ / ngày'])
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $filtered = $this->get('/en/motorbike-rental/?transmission=manual&type=dual_sport')->assertOk();
        $this->assertSame([$crf->id], $filtered->viewData('results')->pluck('rental_id')->all());
        $filtered->assertDontSee('Private Fixture')->assertSee('Clear filters');

        $empty = $this->get('/en/motorbike-rental/?transmission=semi_automatic&type=dual_sport')->assertOk();
        $empty->assertSee('No motorbikes match these filters.');
        $this->assertSame(4, $this->get('/en/motorbike-rental/')->viewData('results')->total());

        $this->get('/en/motorbike-rental/?bike_a='.$crf->id.'&bike_b='.$draft->id)->assertOk()
            ->assertSee('Choose two different motorbikes')->assertDontSee('Private Fixture');
        $this->get('/en/motorbike-rental/?bike_a='.$crf->id.'&bike_b='.$scooter->id)->assertOk()
            ->assertSee('rental-comparison-table', false)->assertSee('$30 USD / day')->assertSee('$5 USD / day');

        $viSlug = $scooter->translation(Locale::Vietnamese)->slug;
        $this->get('/vi/thue-xe/'.$viSlug)->assertOk()->assertSee('≈ 135.000 ₫ / ngày')
            ->assertSee('Giá quy đổi tham khảo')->assertDontSee('"offers"', false);
        $this->get('/vi/lien-he?service=hire&rental-id='.$scooter->id)->assertOk()
            ->assertSee('≈ 135.000 ₫ / ngày')->assertSee('name="rental_id" value="'.$scooter->id.'"', false);
        $this->assertSame(133335, $scooter->fresh()->price_vnd);
    }

    private function publishedRental(string $enTitle, string $viTitle): Rental
    {
        $rental = Rental::factory()->published()->create(['published_at' => now()->subDay()]);
        foreach (['en' => $enTitle, 'vi' => $viTitle] as $locale => $title) {
            $slug = 'fixture-rental-'.$rental->id.'-'.$locale;
            $rental->translations()->create([
                'locale' => $locale,
                'slug' => $slug,
                'title' => $title,
                'excerpt' => 'Fixture summary',
                'body' => 'Fixture body',
            ]);
            RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => $locale, 'slug' => $slug]);
        }

        return $rental;
    }

    private function readyData(): array
    {
        $cover = $this->uploadImage('cover.png', 'XR150L side view', 'Góc nghiêng Honda XR150L');
        $extra = $this->uploadImage('extra.png', 'XR150L dashboard', 'Đồng hồ Honda XR150L');

        return [
            'price_vnd' => 350000,
            'cover_media_id' => $cover->id,
            'gallery' => [['media_id' => $extra->id]],
            'en' => [
                'title' => 'Honda XR150L Dual Sport',
                'slug' => 'honda-xr150l',
                'excerpt' => 'Light dual-sport bike suited to highland roads.',
                'body' => 'Comfortable upright riding position for paved and rural routes.',
                'specifications' => "Engine: 150cc\nTransmission: 5-speed manual",
                'meta_title' => 'Honda XR150L Rental',
                'meta_description' => 'Rent a Honda XR150L in Buon Ma Thuot.',
            ],
            'vi' => [
                'title' => 'Honda XR150L Tây Nguyên',
                'slug' => 'honda-xr150l-tay-nguyen',
                'excerpt' => 'Xe côn tay gầm cao phù hợp đường đèo và đường nông thôn.',
                'body' => 'Tư thế lái thoải mái cho cả đường nhựa lẫn đường đất.',
                'specifications' => "Động cơ: 150cc\nHộp số: Côn tay 5 cấp",
                'meta_title' => 'Thuê xe Honda XR150L',
                'meta_description' => 'Thuê xe Honda XR150L tại Buôn Ma Thuột.',
            ],
        ];
    }

    private function uploadImage(string $name, string $enAlt, string $viAlt): Media
    {
        return app(StoreMedia::class)->handle(
            $this->owner,
            UploadedFile::fake()->image($name, 600, 400),
            ['en' => $enAlt, 'vi' => $viAlt],
        );
    }
}
