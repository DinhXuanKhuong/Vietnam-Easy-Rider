<?php

namespace Tests\Feature;

use App\Actions\SaveTourMedia;
use App\Actions\StoreMedia;
use App\Enums\AdminRole;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Filament\Resources\MediaResource\Pages\CreateMedia;
use App\Models\Media;
use App\Models\Tour;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
        Storage::fake('public');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_upload_creates_private_webp_and_localized_alt_text(): void
    {
        $editor = User::factory()->create(['admin_role' => AdminRole::Editor]);
        $this->actingAs($editor)->get('/admin/media/create')->assertOk();

        Livewire::test(CreateMedia::class)
            ->set('data.upload', [UploadedFile::fake()->image('sample.png', 320, 240)])
            ->set('data.alt_en', 'Highlands')
            ->set('data.alt_vi', 'Tây Nguyên')
            ->call('create')
            ->assertHasNoErrors();

        $media = Media::query()->sole();
        $this->assertSame('Highlands', $media->altText(Locale::English));
        $this->assertSame('Tây Nguyên', $media->altText(Locale::Vietnamese));
        $this->assertSame(['width' => 240, 'height' => 180], $media->variants[240]);
        $this->assertSame(['width' => 320, 'height' => 240], $media->variants[320]);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get('/admin/media')->assertOk()->assertSee($media->public_id);
    }

    public function test_raw_upload_is_reencoded_without_trailing_content(): void
    {
        $file = UploadedFile::fake()->image('misleading.jpg', 800, 400);
        $bytes = file_get_contents($file->getPathname());
        $media = $this->store(UploadedFile::fake()->createWithContent('misleading.svg', $bytes.'private-metadata-canary'));

        $this->assertSame([240, 480, 768, 800], array_keys($media->variants));
        $this->assertSame('image/jpeg', $media->mime_type);
        foreach (Storage::disk('media')->allFiles() as $path) {
            $variant = Storage::disk('media')->get($path);
            $this->assertSame('WEBP', substr($variant, 8, 4));
            $this->assertStringNotContainsString('private-metadata-canary', $variant);
        }
    }

    public function test_upload_rejects_mismatched_corrupt_oversize_and_excessive_pixel_inputs(): void
    {
        $file = UploadedFile::fake()->image('header.png');
        $header = substr(file_get_contents($file->getPathname()), 0, 33);

        foreach ([
            UploadedFile::fake()->createWithContent('not-a-photo.png', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            UploadedFile::fake()->createWithContent('truncated.png', $header),
            UploadedFile::fake()->image('huge.png', 4000, 3100),
            UploadedFile::fake()->image('large.png')->size(StoreMedia::MAX_KIB + 1),
        ] as $upload) {
            try {
                $this->store($upload);
                $this->fail('Invalid upload accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('upload', $error->errors());
            }
        }

        $this->assertDatabaseEmpty('media');
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    public function test_failed_upload_can_be_retried_without_removing_any_existing_asset(): void
    {
        $original = $this->store(UploadedFile::fake()->image('saved.png'));
        $before = Storage::disk('media')->allFiles();
        $this->assertNotEmpty($before);
        $upload = UploadedFile::fake()->image('retry.png');

        try {
            $this->store($upload, ['vi' => str_repeat('x', 256)]);
            $this->fail('Invalid alt text accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('media', 1);
            $this->assertSame($before, Storage::disk('media')->allFiles());
        }

        $retried = $this->store($upload, ['vi' => 'Ảnh thử']);
        $this->assertNotSame($original->path, $retried->path);
        $this->assertDatabaseCount('media', 2);
        Storage::disk('media')->assertExists($before);
    }

    public function test_media_is_public_only_while_referenced_by_a_published_tour(): void
    {
        $cover = $this->store(UploadedFile::fake()->image('cover.png', 400, 300));
        $gallery = $this->store(UploadedFile::fake()->image('gallery.png', 400, 300));
        $tour = Tour::factory()->create();
        $editor = User::factory()->create(['admin_role' => AdminRole::Editor]);
        $coverUrl = route('media.tours.show', ['image' => $cover->public_id, 'size' => 240]);
        $galleryUrl = route('media.tours.show', ['image' => $gallery->public_id, 'size' => 240]);
        $preview = route('filament.admin.media.preview', ['image' => $cover->public_id, 'size' => 240]);

        $this->get($preview)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($preview)->assertForbidden();
        $this->actingAs($editor)->get($preview)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertStringContainsString('no-store', $this->get($preview)->headers->get('Cache-Control'));
        $owner = User::factory()->create(['admin_role' => AdminRole::Owner]);
        $this->actingAs($owner)->get($preview)
            ->assertRedirect(route('filament.admin.auth.multi-factor-authentication.set-up-required'));
        $this->actingAs($editor);

        app(SaveTourMedia::class)->handle($editor, $tour, $cover->id, [$gallery->id, $cover->id]);
        $this->assertSame([$gallery->id, $cover->id], $tour->gallery()->pluck('media.id')->all());
        app(SaveTourMedia::class)->handle($editor, $tour, $cover->id, [$cover->id, $gallery->id]);
        $this->assertSame([$cover->id, $gallery->id], $tour->gallery()->pluck('media.id')->all());
        app(SaveTourMedia::class)->handle($editor, $tour, $cover->id, [$gallery->id]);
        $this->get($coverUrl)->assertNotFound();
        $this->get($galleryUrl)->assertNotFound();

        $tour->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subMinute()])->save();
        $this->get('/admin/media/'.$cover->id.'/edit')->assertForbidden();
        auth()->forgetUser();
        $this->get($coverUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get($galleryUrl)->assertOk();
        $this->get(route('media.tours.show', ['image' => $cover->public_id, 'size' => 123]))->assertNotFound();

        $tour->forceFill(['status' => PublishStatus::Archived])->save();
        $this->get($coverUrl)->assertNotFound();
        $this->get($galleryUrl)->assertNotFound();
    }

    private function store(UploadedFile $upload, array $alt = []): Media
    {
        $actor = User::factory()->create(['admin_role' => AdminRole::Editor]);

        return app(StoreMedia::class)->handle($actor, $upload, $alt);
    }
}
