<?php

namespace Tests\Feature;

use App\Actions\ManageTourDraft;
use App\Actions\StoreMedia;
use App\Enums\AdminRole;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Filament\Resources\TourResource\Pages\CreateTour;
use App\Filament\Resources\TourResource\Pages\EditTour;
use App\Filament\Resources\TourResource\Pages\ListTours;
use App\Models\Region;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\User;
use App\Services\FeaturedTours;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TourAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_editor_creates_and_reorders_a_bilingual_tour_using_the_admin_form(): void
    {
        $editor = User::factory()->create(['admin_role' => AdminRole::Editor]);
        $cover = app(StoreMedia::class)->handle($editor, UploadedFile::fake()->image('cover.png'), ['en' => 'Cover']);
        $dayImage = app(StoreMedia::class)->handle($editor, UploadedFile::fake()->image('day.png'), ['vi' => 'Ảnh hành trình']);
        $data = $this->formData();
        $data['cover_media_id'] = $cover->id;
        $data['gallery'] = [['media_id' => $cover->id], ['media_id' => $dayImage->id]];
        $data['days'][0]['media_id'] = $dayImage->id;

        $this->actingAs($editor)->get('/admin/tours/create')->assertOk()
            ->assertSee('Draft checklist')->assertSee('An itinerary entry for each day');
        Livewire::test(CreateTour::class)->fillForm($data)->call('create')->assertHasNoFormErrors();

        $tour = Tour::query()->sole();
        $this->assertSame(PublishStatus::Draft, $tour->status);
        $this->assertSame(2000000, $tour->price_vnd);
        $this->assertSame('Hành trình Tây Nguyên', $tour->translation(Locale::Vietnamese)?->title);
        $this->assertSame(['Hotel'], $tour->translation(Locale::English)?->included);
        $this->assertSame('Highlands ride SEO', $tour->translation(Locale::English)?->meta_title);
        $this->assertSame($cover->id, $tour->cover_media_id);
        $this->assertSame($dayImage->id, $tour->days()->first()->media_id);
        $this->assertSame([$cover->id, $dayImage->id], $tour->gallery->modelKeys());
        $this->assertSame([1, 2], $tour->stops->pluck('position')->all());

        Livewire::test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm(['days' => array_reverse($data['days']), 'stops' => array_reverse($data['stops']), 'gallery' => array_reverse($data['gallery'])])
            ->call('save')
            ->assertHasNoFormErrors();

        $tour->refresh();
        $this->assertSame(['Finish', 'Start'], $tour->days->map(fn ($day) => $day->translations->sole()->title)->all());
        $this->assertSame(['Second stop', 'First stop'], $tour->stops->map(fn ($stop) => $stop->translations->sole()->name)->all());
        $this->assertSame([$dayImage->id, $cover->id], $tour->gallery->modelKeys());
    }

    public function test_owner_can_save_the_featured_tour_order_and_editor_cannot(): void
    {
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $editor = User::factory()->create(['admin_role' => AdminRole::Editor]);
        $first = Tour::factory()->create(['status' => PublishStatus::Published, 'published_at' => now()]);
        $second = Tour::factory()->create(['status' => PublishStatus::Published, 'published_at' => now()]);
        $draft = Tour::factory()->create();
        $featured = app(FeaturedTours::class);

        $this->actingAs($owner);
        Livewire::test(ListTours::class)
            ->assertActionVisible('featuredTours')
            ->callAction('featuredTours', data: ['tours' => [['tour_id' => $second->id], ['tour_id' => $first->id]]])
            ->assertHasNoActionErrors();
        $this->assertSame([$second->id, $first->id], $featured->ids());
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $owner->id, 'action' => 'tours.featured_order.update']);

        Livewire::test(ListTours::class)
            ->callAction('featuredTours', data: ['tours' => [['tour_id' => $first->id], ['tour_id' => $first->id]]])
            ->assertHasActionErrors();
        Livewire::test(ListTours::class)
            ->callAction('featuredTours', data: ['tours' => [['tour_id' => $draft->id]]])
            ->assertHasActionErrors();
        $this->assertSame([$second->id, $first->id], $featured->ids());

        $this->actingAs($editor);
        Livewire::test(ListTours::class)->assertActionHidden('featuredTours');
        $this->expectException(AuthorizationException::class);
        $featured->save($editor, [$first->id]);
    }

    public function test_duplicate_action_copies_content_and_new_slugs_without_publishing(): void
    {
        $editor = User::factory()->create(['admin_role' => AdminRole::Editor]);
        $photo = app(StoreMedia::class)->handle($editor, UploadedFile::fake()->image('duplicate.png'), ['en' => 'Copy photo']);
        $data = $this->formData();
        $data['cover_media_id'] = $photo->id;
        $data['gallery'] = [['media_id' => $photo->id]];
        $tour = app(ManageTourDraft::class)->save($editor, $data);
        $tour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()])->save();

        $this->actingAs($editor)->get('/admin/tours/'.$tour->id)->assertOk();
        $this->get('/admin/tours/'.$tour->id.'/edit')->assertForbidden();

        Livewire::test(ListTours::class)
            ->callAction(TestAction::make('duplicate')->table($tour))
            ->assertHasNoActionErrors();

        $copy = Tour::query()->whereKeyNot($tour->id)->sole();
        $this->assertSame(PublishStatus::Draft, $copy->status);
        $this->assertNull($copy->published_at);
        $this->assertCount(2, $copy->days);
        $this->assertCount(2, $copy->stops);
        $this->assertSame($photo->id, $copy->cover_media_id);
        $this->assertSame([$photo->id], $copy->gallery->modelKeys());
        foreach (Locale::cases() as $locale) {
            $this->assertSame($tour->translation($locale)->title, $copy->translation($locale)->title);
            $this->assertNotSame($tour->translation($locale)->slug, $copy->translation($locale)->slug);
        }
    }

    public function test_editor_cannot_delete_drafts_but_owner_can_delete_a_complete_draft(): void
    {
        $editor = User::factory()->create(['admin_role' => AdminRole::Editor]);
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $action = app(ManageTourDraft::class);
        $tour = $action->save($editor, $this->formData());

        $this->actingAs($editor);
        Livewire::test(EditTour::class, ['record' => $tour->id])->assertActionHidden('delete');
        try {
            $action->delete($editor, $tour);
            $this->fail('Editor must not be able to delete a draft.');
        } catch (AuthorizationException) {
            $this->assertModelExists($tour);
        }

        $this->actingAs($owner);
        Livewire::test(EditTour::class, ['record' => $tour->id])->callAction('delete')->assertHasNoActionErrors();
        $this->assertModelMissing($tour);
        $this->assertDatabaseEmpty('tour_days');
        $this->assertDatabaseEmpty('tour_stops');
    }

    public function test_duplicate_slug_does_not_leave_a_partial_tour(): void
    {
        $editor = User::factory()->create(['admin_role' => AdminRole::Editor]);
        $data = $this->formData();
        app(ManageTourDraft::class)->save($editor, $data);

        $this->actingAs($editor);
        Livewire::test(CreateTour::class)->fillForm($data)->call('create')->assertHasErrors(['data.en.slug']);
        $this->assertDatabaseCount('tours', 1);
    }

    private function formData(): array
    {
        return [
            'region_id' => Region::factory()->create()->id,
            'tour_category_id' => TourCategory::factory()->create()->id,
            'duration_days' => 2,
            'duration_nights' => 1,
            'price_vnd' => 2000000,
            'price_unit' => 'person',
            'en' => [
                'title' => 'Highlands ride', 'slug' => 'highlands-ride', 'included' => ['Hotel'],
                'excerpt' => 'Two days in the highlands.', 'body' => 'Ride from Buon Ma Thuot to Da Lat.',
                'start_location' => 'Buon Ma Thuot', 'end_location' => 'Da Lat', 'meta_title' => 'Highlands ride SEO',
            ],
            'vi' => [
                'title' => 'Hành trình Tây Nguyên', 'slug' => 'hanh-trinh-tay-nguyen',
                'excerpt' => 'Hai ngày ở Tây Nguyên.', 'body' => 'Đi từ Buôn Ma Thuột đến Đà Lạt.',
                'start_location' => 'Buôn Ma Thuột', 'end_location' => 'Đà Lạt',
            ],
            'days' => [
                ['en' => ['title' => 'Start', 'destination' => 'Lak Lake']],
                ['en' => ['title' => 'Finish', 'destination' => 'Da Lat']],
            ],
            'stops' => [
                ['latitude' => '12.500000', 'longitude' => '108.000000', 'en' => ['name' => 'First stop']],
                ['latitude' => '11.900000', 'longitude' => '108.400000', 'en' => ['name' => 'Second stop']],
            ],
        ];
    }
}
