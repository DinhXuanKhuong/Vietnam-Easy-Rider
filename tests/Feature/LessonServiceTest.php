<?php

namespace Tests\Feature;

use App\Actions\LessonServicePublication;
use App\Actions\ManageLessonService;
use App\Actions\StoreMedia;
use App\Enums\AdminRole;
use App\Enums\LessonPriceUnit;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Filament\Resources\LessonServiceResource\Pages\CreateLessonService;
use App\Filament\Resources\LessonServiceResource\Pages\EditLessonService;
use App\Filament\Resources\LessonServiceResource\Pages\ViewLessonService;
use App\Models\LessonService;
use App\Models\Media;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class LessonServiceTest extends TestCase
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

    public function test_static_lessons_page_renders_when_no_managed_service_is_published(): void
    {
        $this->get('/en/riding-lessons/')->assertOk()->assertSee('Learn to ride at your own pace.');
        $this->get('/vi/day-lai-xe/')->assertOk()->assertSee('Học lái theo nhịp của bạn.');
    }

    public function test_singleton_rule_and_editor_draft_permissions_are_enforced(): void
    {
        $data = $this->readyData();
        $data['en']['body'] = '<script>alert(1)</script>Practice smooth starts and braking.';

        $this->actingAs($this->editor);
        Livewire::test(CreateLessonService::class)
            ->fillForm($data)
            ->call('create')
            ->assertHasNoFormErrors();

        $service = LessonService::query()->with('translations')->firstOrFail();
        $this->assertSame(PublishStatus::Draft, $service->status);
        $this->assertSame(500000, $service->price_vnd);
        $this->assertSame(LessonPriceUnit::Session, $service->price_unit);
        $this->assertSame('alert(1)Practice smooth starts and braking.', $service->translation(Locale::English)->body);

        // Second record is blocked by policy, action, and DB unique constraint.
        $this->assertTrue(Gate::forUser($this->owner)->denies('create', LessonService::class));
        $this->assertTrue(Gate::forUser($this->owner)->denies('delete', $service));
        try {
            app(ManageLessonService::class)->save($this->owner, $this->readyData());
            $this->fail('A second lesson service record was created.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('lesson_services', 1);
        }
        $this->expectException(UniqueConstraintViolationException::class);
        LessonService::query()->create(['price_vnd' => 600000, 'price_unit' => LessonPriceUnit::Course]);
    }

    public function test_incomplete_or_broken_media_blocks_publication_but_null_cover_is_allowed(): void
    {
        $incomplete = $this->readyData();
        unset($incomplete['vi'], $incomplete['price_vnd']);
        $service = app(ManageLessonService::class)->save($this->owner, $incomplete);

        try {
            app(LessonServicePublication::class)->publish($this->owner, $service);
            $this->fail('An incomplete lesson service was published.');
        } catch (ValidationException $error) {
            foreach (['price_vnd', 'vi.title', 'vi.body'] as $field) {
                $this->assertArrayHasKey($field, $error->errors());
            }
        }
        $this->assertSame(PublishStatus::Draft, $service->fresh()->status);

        // Broken attached cover blocks publish.
        $withCover = $this->readyData();
        $service = app(ManageLessonService::class)->save($this->owner, $withCover, $service);
        Storage::disk('media')->deleteDirectory($service->cover->path);
        $service->cover->translations()->where('locale', 'vi')->delete();
        try {
            app(LessonServicePublication::class)->publish($this->owner, $service);
            $this->fail('Broken cover image did not block publication.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('media.'.$service->cover_media_id, $error->errors());
            $this->assertArrayHasKey('media.'.$service->cover_media_id.'.vi', $error->errors());
        }

        // Optional cover (null) can be published cleanly.
        $withoutCover = $this->readyData(withCover: false);
        $service = app(ManageLessonService::class)->save($this->owner, $withoutCover, $service);
        app(LessonServicePublication::class)->publish($this->owner, $service);
        $this->assertSame(PublishStatus::Published, $service->fresh()->status);
        $this->get('/en/riding-lessons/')->assertOk()->assertSee('Beginner Motorbike Lessons');
    }

    public function test_private_preview_requires_auth_permission_and_valid_signature(): void
    {
        $service = app(ManageLessonService::class)->save($this->owner, $this->readyData());
        $url = URL::temporarySignedRoute('filament.admin.lessons.preview', now()->addMinutes(30), ['lessonService' => $service, 'locale' => 'vi']);

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        $response = $this->actingAs($this->editor)->get($url)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Bản xem trước riêng tư')
            ->assertSee('Khóa học lái xe máy cơ bản')
            ->assertDontSee('Beginner Motorbike Lessons');
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);

        $this->get(route('filament.admin.lessons.preview', ['lessonService' => $service, 'locale' => 'vi']))->assertForbidden();
        $expired = URL::temporarySignedRoute('filament.admin.lessons.preview', now()->subMinute(), ['lessonService' => $service, 'locale' => 'vi']);
        $this->get($expired)->assertForbidden();

        try {
            app(LessonServicePublication::class)->publish($this->editor, $service);
            $this->fail('Editor was able to publish riding lessons.');
        } catch (AuthorizationException) {
            $this->assertSame(PublishStatus::Draft, $service->fresh()->status);
        }
    }

    public function test_owner_publishes_updates_and_archives_lessons_across_both_locales(): void
    {
        $data = $this->readyData();
        $service = app(ManageLessonService::class)->save($this->owner, $data);
        $cover = $service->cover;
        $coverSize = max(array_keys($cover->variants));
        $coverUrl = route('media.lessons.show', ['image' => $cover->public_id, 'size' => $coverSize], absolute: false);

        // Draft media is private and public page still falls back to static preview.
        $this->get($coverUrl)->assertNotFound();
        $this->get('/en/riding-lessons/')->assertOk()->assertDontSee('Beginner Motorbike Lessons');

        $this->actingAs($this->owner);
        Livewire::test(ViewLessonService::class, ['record' => $service->id])->callAction('publish')->assertHasNoActionErrors();
        $this->assertSame(PublishStatus::Published, $service->fresh()->status);
        $this->get($coverUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertTrue(Gate::forUser($this->editor)->denies('update', $cover));

        // Both locales render updated content, price/unit, cover, language switch, and lessons CTA.
        $this->get('/en/riding-lessons/')->assertOk()
            ->assertSee('<h1>Beginner Motorbike Lessons</h1>', false)
            ->assertSee('500,000 VND / session')
            ->assertSee($coverUrl)
            ->assertSee('data-language-switch href="/vi/day-lai-xe/"', false)
            ->assertSee('/en/contact?service=lessons')
            ->assertSee('/en/motorbike-rental/')
            ->assertSee('/en/tours/');
        $this->get('/vi/day-lai-xe/')->assertOk()
            ->assertSee('<h1>Khóa học lái xe máy cơ bản</h1>', false)
            ->assertSee('500.000 ₫ / buổi')
            ->assertSee('data-language-switch href="/en/riding-lessons/"', false)
            ->assertSee('/vi/lien-he?service=lessons');

        // Contact CTA selects lessons service and preserves it when switching language.
        $this->get('/en/contact?service=lessons')->assertOk()
            ->assertSee('<option value="lessons" selected>', false)
            ->assertSee('data-language-switch href="/vi/lien-he?service=lessons"', false);
        $this->get('/vi/lien-he?service=lessons')->assertOk()
            ->assertSee('<option value="lessons" selected>', false)
            ->assertSee('data-language-switch href="/en/contact?service=lessons"', false);

        // Direct save on published record is forbidden; confirmed public update updates both locales.
        $data['price_vnd'] = 1800000;
        $data['price_unit'] = LessonPriceUnit::Course->value;
        $data['en']['price_unit_label'] = '3-session course';
        $data['vi']['price_unit_label'] = 'khóa 3 buổi';
        $data['en']['title'] = 'Complete Riding Course';
        $data['vi']['title'] = 'Khóa học lái xe trọn gói';
        Livewire::test(EditLessonService::class, ['record' => $service->id])->fillForm($data)->call('save')->assertForbidden();
        Livewire::test(EditLessonService::class, ['record' => $service->id])->fillForm($data)
            ->callAction(TestAction::make('updatePublished')->schemaComponent('form-actions', 'content'))->assertHasNoActionErrors();

        $this->get('/en/riding-lessons/')->assertOk()
            ->assertSee('Complete Riding Course')
            ->assertSee('1,800,000 VND / 3-session course');
        $this->get('/vi/day-lai-xe/')->assertOk()
            ->assertSee('Khóa học lái xe trọn gói')
            ->assertSee('1.800.000 ₫ / khóa 3 buổi');

        // Invalid public update rolls back cleanly.
        $broken = $data;
        $broken['price_vnd'] = null;
        try {
            app(ManageLessonService::class)->updatePublished($this->owner, $service, $broken);
            $this->fail('An invalid public update went live.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('price_vnd', $error->errors());
        }
        $this->get('/en/riding-lessons/')->assertOk()->assertSee('1,800,000 VND / 3-session course');

        // Archive falls back to static page and revokes public media; reopen returns to draft.
        Livewire::test(ViewLessonService::class, ['record' => $service->id])->callAction('archive')->assertHasNoActionErrors();
        $this->get('/en/riding-lessons/')->assertOk()->assertDontSee('Complete Riding Course');
        $this->get($coverUrl)->assertNotFound();

        Livewire::test(ViewLessonService::class, ['record' => $service->id])->callAction('reopen')->assertHasNoActionErrors();
        $this->assertSame(PublishStatus::Draft, $service->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 4);
    }

    private function readyData(bool $withCover = true): array
    {
        $cover = $withCover ? $this->uploadImage('lesson.png', 'Rider practising slow turns', 'Học viên tập vào cua chậm') : null;

        return [
            'price_vnd' => 500000,
            'price_unit' => LessonPriceUnit::Session->value,
            'cover_media_id' => $cover?->id,
            'en' => [
                'title' => 'Beginner Motorbike Lessons',
                'price_unit_label' => null,
                'body' => 'One-on-one practice covering controls, braking and slow-speed balance.',
                'meta_title' => 'Motorbike Riding Lessons',
                'meta_description' => 'Learn to ride a motorbike in Buon Ma Thuot.',
            ],
            'vi' => [
                'title' => 'Khóa học lái xe máy cơ bản',
                'price_unit_label' => null,
                'body' => 'Hướng dẫn 1 kèm 1 làm quen thao tác xe, phanh và giữ thăng bằng tốc độ thấp.',
                'meta_title' => 'Dạy lái xe máy cơ bản',
                'meta_description' => 'Học lái xe máy an toàn tại Buôn Ma Thuột.',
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
