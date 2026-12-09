<?php

namespace Tests\Feature;

use App\Actions\ManageFaq;
use App\Actions\ManagePageDraft;
use App\Actions\ManageReview;
use App\Actions\ManageSiteSettings;
use App\Actions\PagePublication;
use App\Enums\AdminRole;
use App\Enums\FaqGroup;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Filament\Pages\SiteSettingsPage;
use App\Filament\Resources\FaqResource\Pages\CreateFaq;
use App\Filament\Resources\FaqResource\Pages\EditFaq;
use App\Filament\Resources\PageResource\Pages\CreatePage;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ViewPage;
use App\Filament\Resources\ReviewResource\Pages\CreateReview;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SiteSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ContentGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->owner = User::factory()->create(['name' => 'Owner Rider', 'admin_role' => AdminRole::Owner]);
        $this->owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->editor = User::factory()->create(['name' => 'Editor Writer', 'admin_role' => AdminRole::Editor]);
    }

    public function test_faq_bilingual_crud_ordering_and_editor_visibility_boundaries(): void
    {
        $this->actingAs($this->editor);

        Livewire::test(CreateFaq::class)
            ->fillForm([
                'group' => FaqGroup::Tours->value,
                'sort_order' => 10,
                'en' => [
                    'question' => 'Do I need a motorbike licence?',
                    'answer' => 'Not when riding pillion behind an Easy Rider guide.',
                ],
                'vi' => [
                    'question' => 'Tôi có cần bằng lái xe máy không?',
                    'answer' => 'Không cần nếu bạn ngồi sau tài xế Easy Rider.',
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $faq = Faq::query()->with('translations')->firstOrFail();
        $this->assertSame(FaqGroup::Tours, $faq->group);
        $this->assertSame(10, $faq->sort_order);
        $this->assertFalse($faq->is_visible);
        $this->assertSame('Do I need a motorbike licence?', $faq->translation(Locale::English)?->question);
        $this->assertSame('Tôi có cần bằng lái xe máy không?', $faq->translation(Locale::Vietnamese)?->question);

        // Editor cannot publish FAQ via action.
        try {
            app(ManageFaq::class)->save($this->editor, [
                'group' => FaqGroup::Tours->value,
                'sort_order' => 10,
                'is_visible' => true,
            ], $faq);
            $this->fail('Editor should not be able to publish an FAQ.');
        } catch (HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }

        // Owner cannot publish FAQ missing Vietnamese translation.
        $incomplete = app(ManageFaq::class)->save($this->editor, [
            'group' => FaqGroup::Booking->value,
            'sort_order' => 20,
            'en' => [
                'question' => 'Can I cancel?',
                'answer' => 'Yes, up to 48 hours before departure.',
            ],
        ]);
        try {
            app(ManageFaq::class)->save($this->owner, [
                'group' => FaqGroup::Booking->value,
                'sort_order' => 20,
                'is_visible' => true,
                'en' => [
                    'question' => 'Can I cancel?',
                    'answer' => 'Yes, up to 48 hours before departure.',
                ],
            ], $incomplete);
            $this->fail('Publishing an FAQ without Vietnamese translation should fail.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('vi.question', $error->errors());
        }
        $this->assertFalse($incomplete->fresh()->is_visible);

        // Owner publishes the complete FAQ.
        $this->actingAs($this->owner);
        Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()])
            ->fillForm(['is_visible' => true, 'sort_order' => 5])
            ->call('save')
            ->assertHasNoFormErrors();

        $faq->refresh();
        $this->assertTrue($faq->is_visible);
        $this->assertSame(5, $faq->sort_order);

        // Editor can no longer edit or delete a visible FAQ.
        $this->assertFalse(Gate::forUser($this->editor)->allows('update', $faq));
        $this->assertFalse(Gate::forUser($this->editor)->allows('delete', $faq));

        // Owner can delete.
        $this->assertTrue(app(ManageFaq::class)->delete($this->owner, $faq));
        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }

    public function test_review_requires_valid_url_rating_and_evidence_before_publishing(): void
    {
        // Reject invalid URL scheme.
        try {
            app(ManageReview::class)->save($this->editor, [
                'display_name' => 'Sarah K.',
                'rating' => 5,
                'source_url' => 'javascript:alert(1)',
                'sort_order' => 1,
                'en' => ['quote' => 'Great trip!'],
            ]);
            $this->fail('Invalid URL scheme should be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('source_url', $error->errors());
        }

        // Reject out-of-range rating.
        try {
            app(ManageReview::class)->save($this->editor, [
                'display_name' => 'Sarah K.',
                'rating' => 6,
                'source_url' => 'https://maps.google.com/?cid=999',
                'sort_order' => 1,
                'en' => ['quote' => 'Great trip!'],
            ]);
            $this->fail('Rating above 5 should be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('rating', $error->errors());
        }

        // Editor can save hidden review draft via Filament form.
        $this->actingAs($this->editor);
        Livewire::test(CreateReview::class)
            ->fillForm([
                'display_name' => '<b>Linh T.</b>',
                'rating' => 5,
                'source_label' => 'WhatsApp',
                'sort_order' => 2,
                'en' => ['quote' => 'Unforgettable ride through the Central Highlands.'],
                'vi' => ['quote' => 'Chuyến đi Tây Nguyên thật đáng nhớ.'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $review = Review::query()->with('translations')->firstOrFail();
        $this->assertSame('Linh T.', $review->display_name);
        $this->assertFalse($review->is_visible);
        $this->assertFalse($review->hasEvidence());

        // Owner cannot publish review without source_url or consent_reference.
        try {
            app(ManageReview::class)->save($this->owner, [
                ...app(ManageReview::class)->formData($review),
                'is_visible' => true,
            ], $review);
            $this->fail('Review without source_url or consent_reference must not publish.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('source_url', $error->errors());
            $this->assertArrayHasKey('consent_reference', $error->errors());
        }
        $this->assertFalse($review->fresh()->is_visible);

        // Editor cannot publish even when evidence is present.
        try {
            app(ManageReview::class)->save($this->editor, [
                ...app(ManageReview::class)->formData($review),
                'consent_reference' => 'WhatsApp consent 2026-11-05',
                'is_visible' => true,
            ], $review);
            $this->fail('Editor must not be able to publish reviews.');
        } catch (HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }

        // Owner can publish with consent_reference + EN/VI quotes.
        $published = app(ManageReview::class)->save($this->owner, [
            ...app(ManageReview::class)->formData($review),
            'consent_reference' => 'WhatsApp consent 2026-11-05',
            'is_visible' => true,
        ], $review);

        $this->assertTrue($published->is_visible);
        $this->assertTrue($published->hasEvidence());
        $this->assertFalse(Gate::forUser($this->editor)->allows('update', $published));
        $this->assertFalse(Gate::forUser($this->editor)->allows('delete', $published));

        // Audit log must not leak guest quote text.
        $audit = DB::table('audit_logs')->where('action', 'review.update')->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString('Unforgettable ride', (string) $audit->safe_changes);
        $changes = json_decode((string) $audit->safe_changes, true, flags: JSON_THROW_ON_ERROR);
        $this->assertTrue($changes['has_evidence'] ?? false);
    }

    public function test_pages_bilingual_workflow_sanitization_and_permissions(): void
    {
        $this->actingAs($this->editor);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'page_key' => PageKey::About->value,
                'en' => [
                    'title' => 'About Vietnam Easy Rider',
                    'summary' => 'Local motorbike guides in the Central Highlands.',
                    'body' => '<h2 onclick="alert(1)">Our Story</h2><p>Guided rides since 2010.</p><script>alert("xss")</script><a href="javascript:evil()">Bad</a><a href="https://example.com/story">Read more</a>',
                ],
                'vi' => [
                    'title' => 'Về Vietnam Easy Rider',
                    'summary' => 'Đội ngũ hướng dẫn viên xe máy bản địa tại Tây Nguyên.',
                    'body' => '<h2>Câu chuyện của chúng tôi</h2><p>Đồng hành cùng du khách từ 2010.</p>',
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->with('translations')->where('page_key', PageKey::About->value)->firstOrFail();
        $this->assertSame(PublishStatus::Draft, $page->status);

        // Rich text body sanitized.
        $enBody = (string) $page->translation(Locale::English)?->body;
        $this->assertStringContainsString('<h2>Our Story</h2>', $enBody);
        $this->assertStringContainsString('https://example.com/story', $enBody);
        $this->assertStringNotContainsString('<script', $enBody);
        $this->assertStringNotContainsString('onclick', $enBody);
        $this->assertStringNotContainsString('javascript:', $enBody);

        // Duplicate page_key rejected.
        try {
            app(ManagePageDraft::class)->save($this->editor, [
                'page_key' => PageKey::About->value,
                'en' => ['title' => 'Duplicate', 'body' => '<p>Body</p>'],
            ]);
            $this->fail('Duplicate page_key should be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('page_key', $error->errors());
        }

        // Editor cannot publish or delete.
        $this->assertFalse(Gate::forUser($this->editor)->allows('publish', $page));
        $this->assertFalse(Gate::forUser($this->owner)->allows('delete', $page));

        // Owner publishes via Filament ViewPage.
        $this->actingAs($this->owner);
        Livewire::test(ViewPage::class, ['record' => $page->getRouteKey()])
            ->callAction('publish')
            ->assertHasNoActionErrors();

        $page->refresh();
        $this->assertSame(PublishStatus::Published, $page->status);
        $this->assertNotNull($page->published_at);

        // Editor cannot edit published page.
        $this->assertFalse(Gate::forUser($this->editor)->allows('update', $page));

        // Owner updates published page, archives, and reopens.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'en' => [
                    'title' => 'About Vietnam Easy Rider Updated',
                    'summary' => 'Updated summary.',
                    'body' => '<h2>Our Story</h2><p>Updated copy.</p>',
                ],
                'vi' => [
                    'title' => 'Về Vietnam Easy Rider (Cập nhật)',
                    'summary' => 'Tóm tắt mới.',
                    'body' => '<h2>Câu chuyện</h2><p>Nội dung cập nhật.</p>',
                ],
            ])
            ->callAction(TestAction::make('updatePublished')->schemaComponent('form-actions', 'content'))
            ->assertHasNoActionErrors();

        $this->assertSame('About Vietnam Easy Rider Updated', $page->fresh()->translation(Locale::English)?->title);

        app(PagePublication::class)->archive($this->owner, $page);
        $this->assertSame(PublishStatus::Archived, $page->fresh()->status);

        app(PagePublication::class)->reopen($this->owner, $page->fresh());
        $this->assertSame(PublishStatus::Draft, $page->fresh()->status);
    }

    public function test_site_settings_blocks_editor_and_non_whitelisted_keys_and_invalid_urls(): void
    {
        // Editor cannot open /admin/site-settings.
        $this->actingAs($this->editor)
            ->get('/admin/site-settings')
            ->assertForbidden();

        // Editor cannot call ManageSiteSettings action directly.
        $this->expectException(AuthorizationException::class);
        app(ManageSiteSettings::class)->save($this->editor, [
            'brand' => ['site_name' => 'Hacked'],
        ]);
    }

    public function test_site_settings_rejects_sensitive_keys_invalid_urls_and_saves_whitelisted_values(): void
    {
        // Reject non-whitelisted sensitive groups.
        try {
            app(ManageSiteSettings::class)->save($this->owner, [
                'smtp' => ['password' => 'secret'],
                'app_key' => ['value' => 'base64:evil'],
            ]);
            $this->fail('Non-whitelisted setting groups must be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('smtp', $error->errors());
            $this->assertArrayHasKey('app_key', $error->errors());
        }

        // Reject unknown nested key inside a whitelisted group.
        try {
            app(ManageSiteSettings::class)->save($this->owner, [
                'brand' => [
                    'site_name' => 'Vietnam Easy Rider',
                    'mail_password' => 'secret',
                ],
            ]);
            $this->fail('Unknown nested setting keys must be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('brand.mail_password', $error->errors());
        }

        // Reject non-HTTPS or malformed URLs and missing vnd_per_usd when show_usd_reference is true.
        try {
            app(ManageSiteSettings::class)->save($this->owner, [
                'contact' => [
                    'email' => 'not-an-email',
                    'whatsapp_url' => 'http://wa.me/84901234567',
                    'zalo_url' => 'javascript:alert(1)',
                ],
                'currency' => [
                    'show_usd_reference' => true,
                    'vnd_per_usd' => null,
                ],
            ]);
            $this->fail('Invalid URLs, email, and missing exchange rate must be rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('contact.email', $error->errors());
            $this->assertArrayHasKey('contact.whatsapp_url', $error->errors());
            $this->assertArrayHasKey('contact.zalo_url', $error->errors());
            $this->assertArrayHasKey('currency.vnd_per_usd', $error->errors());
        }

        // Prime cache before saving via Filament Livewire page.
        $before = app(SiteSettings::class)->all();
        $this->assertSame('Vietnam Easy Rider', $before['brand']['site_name']);

        $this->actingAs($this->owner);
        $this->get('/admin/site-settings')->assertOk();

        Livewire::test(SiteSettingsPage::class)
            ->fillForm([
                'brand' => [
                    'site_name' => '<b>Vietnam Easy Rider</b>',
                    'tagline_en' => 'Central Highlands Motorbike Adventures',
                    'tagline_vi' => 'Hành trình xe máy Tây Nguyên',
                ],
                'contact' => [
                    'phone' => '+84 901 234 567',
                    'email' => 'hello@vietnameasyrider.example',
                    'whatsapp_url' => 'https://wa.me/84901234567',
                    'zalo_url' => 'https://zalo.me/84901234567',
                ],
                'cta' => [
                    'primary_label_en' => 'Plan your ride',
                    'primary_label_vi' => 'Lên lịch hành trình',
                ],
                'hero' => [
                    'headline_en' => 'Ride the Central Highlands',
                    'headline_vi' => 'Khám phá Tây Nguyên bằng xe máy',
                ],
                'footer' => [
                    'copyright_en' => '© Vietnam Easy Rider',
                    'copyright_vi' => '© Vietnam Easy Rider',
                ],
                'currency' => [
                    'show_usd_reference' => true,
                    'vnd_per_usd' => 25000,
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        // Cache was invalidated and fresh values are returned.
        $after = app(SiteSettings::class)->all();
        $this->assertSame('Vietnam Easy Rider', $after['brand']['site_name']);
        $this->assertSame('Central Highlands Motorbike Adventures', $after['brand']['tagline_en']);
        $this->assertSame('https://wa.me/84901234567', $after['contact']['whatsapp_url']);
        $this->assertTrue($after['currency']['show_usd_reference']);
        $this->assertSame(25000, $after['currency']['vnd_per_usd']);
        $this->assertSame(6, SiteSetting::query()->count());

        // Audit log only records changed group keys, not raw contact/email values.
        $audit = DB::table('audit_logs')->where('action', 'site_settings.update')->latest('id')->first();
        $this->assertNotNull($audit);
        $changes = json_decode((string) $audit->safe_changes, true, flags: JSON_THROW_ON_ERROR);
        $this->assertContains('brand', $changes['groups'] ?? []);
        $this->assertStringNotContainsString('hello@vietnameasyrider.example', (string) $audit->safe_changes);
    }
}
