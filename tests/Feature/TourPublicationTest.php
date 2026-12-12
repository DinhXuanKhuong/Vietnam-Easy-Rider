<?php

namespace Tests\Feature;

use App\Actions\ManageTourDraft;
use App\Actions\StoreMedia;
use App\Actions\TourPublication;
use App\Enums\AdminRole;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Filament\Resources\TourResource\Pages\EditTour;
use App\Filament\Resources\TourResource\Pages\ViewTour;
use App\Models\Region;
use App\Models\TourCategory;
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

class TourPublicationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $this->owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    }

    public function test_incomplete_or_legacy_tour_is_not_published(): void
    {
        $data = $this->readyData();
        $data['en']['slug'] = 'buon-ma-thuot-to-nha-trang';
        unset($data['vi'], $data['price_vnd'], $data['cover_media_id'], $data['days']);
        $tour = app(ManageTourDraft::class)->save($this->owner, $data);

        try {
            app(TourPublication::class)->publish($this->owner, $tour);
            $this->fail('An incomplete draft was published.');
        } catch (ValidationException $error) {
            foreach (['price_vnd', 'cover_media_id', 'days', 'vi.title', 'en.slug'] as $field) {
                $this->assertArrayHasKey($field, $error->errors());
            }
        }

        $this->assertSame(PublishStatus::Draft, $tour->fresh()->status);
        $this->assertDatabaseEmpty('tour_public_slugs');
        $this->assertDatabaseEmpty('audit_logs');
    }

    public function test_missing_image_variant_and_itinerary_translation_block_publication(): void
    {
        $data = $this->readyData();
        unset($data['days'][0]['vi']);
        $tour = app(ManageTourDraft::class)->save($this->owner, $data);
        Storage::disk('media')->deleteDirectory($tour->cover->path);
        $tour->cover->translations()->where('locale', 'vi')->delete();

        try {
            app(TourPublication::class)->publish($this->owner, $tour);
            $this->fail('A tour with incomplete text and missing image files was published.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('days.0.vi', $error->errors());
            $this->assertArrayHasKey('media.'.$tour->cover_media_id, $error->errors());
            $this->assertArrayHasKey('media.'.$tour->cover_media_id.'.vi', $error->errors());
        }

        $this->assertSame(PublishStatus::Draft, $tour->fresh()->status);
    }

    public function test_preview_requires_authentication_permission_and_a_valid_signature(): void
    {
        $tour = app(ManageTourDraft::class)->save($this->owner, $this->readyData());
        $url = URL::temporarySignedRoute('filament.admin.tours.preview', now()->addMinutes(30), ['tour' => $tour, 'locale' => 'vi']);
        $this->get($url)->assertRedirect('/admin/login');
        $this->get('/en/tours/forest-loop/')->assertNotFound();
        $this->get('/en/tours/')->assertDontSee('Forest loop');

        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        $editor = User::factory()->create(['admin_role' => AdminRole::Editor]);
        $this->actingAs($editor)->get($url)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Bản xem trước riêng tư')
            ->assertSee('Vòng quanh rừng')
            ->assertDontSee('booking-shortcut')
            ->assertDontSee('Forest loop');
        $header = $this->get($url)->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $header);
        $this->assertStringContainsString('private', $header);
        $this->get(route('filament.admin.tours.preview', ['tour' => $tour, 'locale' => 'vi']))->assertForbidden();
        $expired = URL::temporarySignedRoute('filament.admin.tours.preview', now()->subMinute(), ['tour' => $tour, 'locale' => 'vi']);
        $this->get($expired)->assertForbidden();

        try {
            app(TourPublication::class)->publish($editor, $tour);
            $this->fail('Editor was able to publish a tour.');
        } catch (AuthorizationException) {
            $this->assertSame(PublishStatus::Draft, $tour->fresh()->status);
        }
    }

    public function test_owner_publishes_updates_and_archives_through_filament(): void
    {
        $data = $this->readyData();
        $tour = app(ManageTourDraft::class)->save($this->owner, $data);
        $this->get('/en/tours/')->assertDontSee('Forest loop');
        $this->actingAs($this->owner);
        Livewire::test(ViewTour::class, ['record' => $tour->id])->callAction('publish')->assertHasNoActionErrors();
        $this->assertSame(PublishStatus::Published, $tour->fresh()->status);
        $this->get('/en/tours/')->assertSee('/en/tours/forest-loop/');
        $this->get('/vi/tour/vong-quanh-rung/')->assertOk()->assertSee('Vòng quanh rừng')->assertSee('2.000.000');
        $this->get('/en/tours/forest-loop/')->assertOk()->assertSee('Forest loop')->assertSee('$77 USD');

        $data['en']['slug'] = 'forest-loop-v2';
        $data['price_vnd'] = 3000000;
        Livewire::test(EditTour::class, ['record' => $tour->id])->fillForm($data)->call('save')->assertForbidden();
        $this->get('/en/tours/forest-loop/')->assertOk()->assertSee('$77 USD');
        Livewire::test(EditTour::class, ['record' => $tour->id])->fillForm($data)
            ->callAction(TestAction::make('updatePublished')->schemaComponent('form-actions', 'content'))->assertHasNoActionErrors();
        $this->get('/en/tours/forest-loop/')->assertStatus(301)->assertRedirect('/en/tours/forest-loop-v2/');

        $data['en']['slug'] = 'forest-loop-v3';
        app(ManageTourDraft::class)->updatePublished($this->owner, $tour, $data);
        $this->get('/en/tours/forest-loop/')->assertStatus(301)->assertRedirect('/en/tours/forest-loop-v3/');
        $this->get('/en/tours/forest-loop-v2/')->assertStatus(301)->assertRedirect('/en/tours/forest-loop-v3/');
        $this->get('/vi/tour/vong-quanh-rung/')->assertOk()->assertSee('3.000.000');
        $this->get('/en/tours/forest-loop-v3/')->assertOk()->assertSee('$115 USD');
        $this->get('/en/contact/?service=tours&tour-slug=forest-loop-v3')->assertSee('I’m interested in this route: Forest loop.');

        Livewire::test(ViewTour::class, ['record' => $tour->id])->callAction('archive')->assertHasNoActionErrors();
        $this->get('/en/tours/forest-loop/')->assertNotFound();
        $this->get('/en/tours/forest-loop-v3/')->assertNotFound();
        $this->get('/vi/tour/')->assertDontSee('Vòng quanh rừng');
        Livewire::test(ViewTour::class, ['record' => $tour->id])->callAction('reopen')->assertHasNoActionErrors();
        $this->assertSame(PublishStatus::Draft, $tour->fresh()->status);
        $this->get('/en/tours/forest-loop-v3/')->assertNotFound();
        $this->assertTrue(Gate::forUser($this->owner)->denies('delete', $tour->fresh()));
        $this->assertDatabaseCount('audit_logs', 5);
    }

    public function test_historical_slug_cannot_be_claimed_by_another_tour_and_invalid_updates_roll_back(): void
    {
        $data = $this->readyData();
        $manager = app(ManageTourDraft::class);
        $tour = $manager->save($this->owner, $data);
        app(TourPublication::class)->publish($this->owner, $tour);

        $data['en']['slug'] = 'forest-loop-v2';
        $manager->updatePublished($this->owner, $tour, $data);
        $broken = $data;
        $broken['en']['slug'] = 'broken-path';
        $broken['cover_media_id'] = null;
        try {
            $manager->updatePublished($this->owner, $tour, $broken);
            $this->fail('An invalid update went live.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('cover_media_id', $error->errors());
        }
        $this->get('/en/tours/broken-path/')->assertNotFound();
        $this->get('/en/tours/forest-loop-v2/')->assertOk();
        $this->assertDatabaseCount('audit_logs', 2);

        $data['en']['slug'] = 'forest-loop';
        $data['vi']['slug'] = 'slug-khac';
        $this->expectException(ValidationException::class);
        $manager->save($this->owner, $data);
    }

    private function readyData(): array
    {
        $region = Region::factory()->create();
        $category = TourCategory::factory()->create();
        foreach (Locale::cases() as $locale) {
            foreach ([$region, $category] as $term) {
                $term->translations()->create(['locale' => $locale, 'name' => 'Highlands', 'slug' => 'fixture-highlands']);
            }
        }
        $cover = app(StoreMedia::class)->handle($this->owner, UploadedFile::fake()->image('cover.png'), ['en' => 'Forest', 'vi' => 'Rừng']);

        return [
            'region_id' => $region->id, 'tour_category_id' => $category->id,
            'duration_days' => 1, 'duration_nights' => 0, 'price_vnd' => 2000000, 'price_unit' => 'person',
            'cover_media_id' => $cover->id,
            'en' => ['title' => 'Forest loop', 'slug' => 'forest-loop', 'excerpt' => 'A forest ride',
                'body' => 'Explore the highlands.', 'start_location' => 'Buon Ma Thuot', 'end_location' => 'Buon Ma Thuot'],
            'vi' => ['title' => 'Vòng quanh rừng', 'slug' => 'vong-quanh-rung', 'excerpt' => 'Tour đường rừng',
                'body' => 'Khám phá Tây Nguyên.', 'start_location' => 'Buôn Ma Thuột', 'end_location' => 'Buôn Ma Thuột'],
            'days' => [[
                'en' => ['title' => 'The ride', 'description' => 'Visit the forest.', 'destination' => 'Forest'],
                'vi' => ['title' => 'Ngày đi', 'description' => 'Ghé thăm rừng.', 'destination' => 'Rừng'],
            ]],
        ];
    }
}
