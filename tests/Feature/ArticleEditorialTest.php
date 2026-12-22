<?php

namespace Tests\Feature;

use App\Actions\ArticlePublication;
use App\Actions\ManageArticleCategory;
use App\Actions\ManageArticleDraft;
use App\Actions\StoreMedia;
use App\Enums\AdminRole;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Filament\Resources\ArticleCategoryResource\Pages\CreateArticleCategory;
use App\Filament\Resources\ArticleResource\Pages\CreateArticle;
use App\Filament\Resources\ArticleResource\Pages\EditArticle;
use App\Filament\Resources\ArticleResource\Pages\ListArticles;
use App\Filament\Resources\ArticleResource\Pages\ViewArticle;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticlePublicSlug;
use App\Models\Media;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Models\Tour;
use App\Models\TourPublicSlug;
use App\Models\User;
use App\Services\HtmlSanitizer;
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

class ArticleEditorialTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->owner = User::factory()->create(['name' => 'Owner Rider', 'admin_role' => AdminRole::Owner]);
        $this->owner->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->editor = User::factory()->create(['name' => 'Editor Writer', 'admin_role' => AdminRole::Editor]);
    }

    public function test_html_sanitizer_preserves_safe_markup_and_strips_dangerous_tags_and_urls(): void
    {
        $sanitizer = app(HtmlSanitizer::class);
        $dirty = '<h2 onclick="alert(1)">Packing list</h2>'
            .'<p style="color:red">Bring <strong>rain gear</strong> and <em>gloves</em>.</p>'
            .'<script>alert("xss")</script>'
            .'<iframe src="https://evil.test"></iframe>'
            .'<svg onload="alert(2)"></svg>'
            .'<ul><li><a href="https://example.com/guide" onclick="steal()">Guide</a></li>'
            .'<li><a href="/en/tours/">Tours</a></li>'
            .'<li><a href="javascript:alert(3)">Bad JS</a></li>'
            .'<li><a href="//evil.test/phish">Protocol relative</a></li></ul>';

        $clean = $sanitizer->sanitize($dirty);

        $this->assertNotNull($clean);
        $this->assertStringContainsString('<h2>Packing list</h2>', $clean);
        $this->assertStringContainsString('<p>Bring <strong>rain gear</strong> and <em>gloves</em>.</p>', $clean);
        $this->assertStringContainsString('<a href="https://example.com/guide" rel="noopener noreferrer">Guide</a>', $clean);
        $this->assertStringContainsString('<a href="/en/tours/">Tours</a>', $clean);
        $this->assertStringContainsString('<li>Bad JS</li>', $clean);
        $this->assertStringContainsString('<li>Protocol relative</li>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('<svg', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('style=', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('//evil.test', $clean);
    }

    public function test_static_blog_preview_renders_when_no_managed_articles_are_published(): void
    {
        $this->get('/en/blog/')->assertOk()->assertSee('Planning a motorbike ride from Buon Ma Thuot');
        $this->get('/vi/blog/')->assertOk()->assertSee('Chuẩn bị chuyến đi xe máy từ Buôn Ma Thuột');
    }

    public function test_category_crud_and_editor_article_authoring_policies(): void
    {
        $this->actingAs($this->editor);
        Livewire::test(CreateArticleCategory::class)
            ->fillForm([
                'sort_order' => 1,
                'en' => ['name' => 'Riding Tips', 'slug' => 'riding-tips', 'description' => 'Road tips'],
                'vi' => ['name' => 'Kinh nghiệm lái xe', 'slug' => 'kinh-nghiem-lai-xe', 'description' => 'Mẹo đi đường'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = ArticleCategory::query()->with('translations')->firstOrFail();
        $this->assertTrue(Gate::forUser($this->editor)->denies('delete', $category));
        $this->assertTrue(Gate::forUser($this->owner)->allows('delete', $category));

        $data = $this->readyData($category);
        $data['en']['body'] = '<h2>Route</h2><p>Stay alert.</p><script>alert(1)</script>';
        Livewire::test(CreateArticle::class)
            ->fillForm($data)
            ->call('create')
            ->assertHasNoFormErrors();

        $article = Article::query()->with('translations')->firstOrFail();
        $this->assertSame(PublishStatus::Draft, $article->status);
        $this->assertSame($this->editor->id, $article->author_id);
        $this->assertSame('<h2>Route</h2><p>Stay alert.</p>', $article->translation(Locale::English)->body);
        $this->assertTrue(Gate::forUser($this->owner)->denies('delete', $category));

        Livewire::test(ListArticles::class)->callTableAction('duplicate', $article)->assertHasNoActionErrors();
        $this->assertDatabaseCount('articles', 2);

        try {
            app(ArticlePublication::class)->publish($this->editor, $article);
            $this->fail('Editor was able to publish an article.');
        } catch (AuthorizationException) {
            $this->assertSame(PublishStatus::Draft, $article->fresh()->status);
        }
    }

    public function test_incomplete_reserved_slug_or_archived_category_blocks_publication(): void
    {
        $category = $this->category('Travel Guide', 'Cẩm nang', 'travel-guide', 'cam-nang');
        $data = $this->readyData($category);
        $data['en']['slug'] = 'category';
        $data['en']['body'] = '<script>alert(1)</script>';
        unset($data['vi'], $data['cover_media_id']);
        $article = app(ManageArticleDraft::class)->save($this->owner, $data);

        try {
            app(ArticlePublication::class)->publish($this->owner, $article);
            $this->fail('An incomplete article was published.');
        } catch (ValidationException $error) {
            foreach (['cover_media_id', 'en.slug', 'en.body', 'vi.title'] as $field) {
                $this->assertArrayHasKey($field, $error->errors());
            }
        }
        $this->assertDatabaseEmpty('article_public_slugs');
        $this->assertDatabaseEmpty('audit_logs');

        // Archived category also blocks publish.
        $archived = $this->category('Old', 'Cũ', 'old-cat', 'cu');
        app(ManageArticleCategory::class)->save($this->owner, [
            'status' => PublishStatus::Archived->value,
            'en' => ['name' => 'Old', 'slug' => 'old-cat'],
            'vi' => ['name' => 'Cũ', 'slug' => 'cu'],
        ], $archived);
        $blocked = app(ManageArticleDraft::class)->save($this->owner, $this->readyData($archived));
        try {
            app(ArticlePublication::class)->publish($this->owner, $blocked);
            $this->fail('Article with archived category was published.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('article_category_id.en', $error->errors());
        }
    }

    public function test_private_preview_requires_auth_permission_and_valid_signature(): void
    {
        $category = $this->category('Travel Guide', 'Cẩm nang', 'travel-guide', 'cam-nang');
        $article = app(ManageArticleDraft::class)->save($this->owner, $this->readyData($category));
        $url = URL::temporarySignedRoute('filament.admin.articles.preview', now()->addMinutes(30), ['article' => $article, 'locale' => 'vi']);

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        $response = $this->actingAs($this->editor)->get($url)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Bản xem trước riêng tư')
            ->assertSee('Mùa mưa Tây Nguyên')
            ->assertDontSee('Riding in Rainy Season');
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);

        $this->get(route('filament.admin.articles.preview', ['article' => $article, 'locale' => 'vi']))->assertForbidden();
        $expired = URL::temporarySignedRoute('filament.admin.articles.preview', now()->subMinute(), ['article' => $article, 'locale' => 'vi']);
        $this->get($expired)->assertForbidden();
    }

    public function test_owner_publishes_updates_redirects_archives_and_filters_related_published_only(): void
    {
        $category = $this->category('Travel Guide', 'Cẩm nang du lịch', 'travel-guide', 'cam-nang-du-lich');
        $publishedTour = $this->tour('Highland Loop', 'Vòng Tây Nguyên', PublishStatus::Published);
        $draftTour = $this->tour('Secret Draft Tour', 'Tour nháp bí mật', PublishStatus::Draft);
        $publishedRental = $this->rental('Honda XR150L', 'Honda XR150L VI', PublishStatus::Published);
        $archivedRental = $this->rental('Archived Bike', 'Xe lưu trữ', PublishStatus::Archived);

        $data = $this->readyData($category);
        $data['related_tour_ids'] = [$publishedTour->id, $draftTour->id];
        $data['related_rental_ids'] = [$publishedRental->id, $archivedRental->id];
        $article = app(ManageArticleDraft::class)->save($this->owner, $data);

        $cover = $article->cover;
        $coverSize = max(array_keys($cover->variants));
        $coverUrl = route('media.articles.show', ['image' => $cover->public_id, 'size' => $coverSize], absolute: false);
        $this->get($coverUrl)->assertNotFound();

        $this->actingAs($this->owner);
        Livewire::test(ViewArticle::class, ['record' => $article->id])->callAction('publish')->assertHasNoActionErrors();
        $this->assertSame(PublishStatus::Published, $article->fresh()->status);
        $this->get($coverUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertTrue(Gate::forUser($this->editor)->denies('update', $cover));

        // List, search, and category pages in both locales.
        $this->get('/en/blog/')->assertOk()
            ->assertSee('Riding in Rainy Season')
            ->assertSee('/en/blog/category/travel-guide/')
            ->assertSee('/en/blog/rainy-season-guide/');
        $this->get('/vi/blog/')->assertOk()
            ->assertSee('Mùa mưa Tây Nguyên')
            ->assertSee('/vi/blog/danh-muc/cam-nang-du-lich/')
            ->assertSee('/vi/blog/mua-mua-tay-nguyen/');
        $this->get('/en/blog/category/travel-guide/')->assertOk()
            ->assertSee('<h1>Travel Guide</h1>', false)
            ->assertSee('name="description" content="Read Travel Guide from the Vietnam Easy Rider team.', false)
            ->assertSee('/vi/blog/danh-muc/cam-nang-du-lich/');
        $this->get('/vi/blog/danh-muc/travel-guide/')->assertNotFound();
        $this->get('/vi/blog/?q=Rainy')->assertOk()->assertSee('Chưa có bài viết phù hợp');
        $this->get('/en/blog/?q[]=Rainy&category[]=travel-guide')->assertOk()->assertSee('Riding in Rainy Season');

        // Detail renders sanitized rich text, author display, cover, and ONLY published related tours/rentals.
        $this->get('/en/blog/rainy-season-guide/')->assertOk()
            ->assertSee('<h1>Riding in Rainy Season</h1>', false)
            ->assertSee('By Central Highlands Team')
            ->assertSee('<h2>Before you go</h2>', false)
            ->assertSee($coverUrl)
            ->assertSee('/vi/blog/mua-mua-tay-nguyen/')
            ->assertSee('Highland Loop')
            ->assertDontSee('Secret Draft Tour')
            ->assertSee('Honda XR150L')
            ->assertDontSee('Archived Bike')
            ->assertDontSee('alert(9)', false);

        // Slug update creates 301 redirect in same locale; invalid update rolls back.
        $data['en']['slug'] = 'rainy-season-tips';
        Livewire::test(EditArticle::class, ['record' => $article->id])->fillForm($data)->call('save')->assertForbidden();
        Livewire::test(EditArticle::class, ['record' => $article->id])->fillForm($data)
            ->callAction(TestAction::make('updatePublished')->schemaComponent('form-actions', 'content'))->assertHasNoActionErrors();
        $this->get('/en/blog/rainy-season-guide/')->assertStatus(301)->assertRedirect('/en/blog/rainy-season-tips/');
        $this->get('/en/blog/rainy-season-tips/')->assertOk();

        // Another article cannot claim a historical slug.
        $other = $this->readyData($category);
        $other['en']['slug'] = 'rainy-season-guide';
        $other['vi']['slug'] = 'bai-khac';
        try {
            app(ManageArticleDraft::class)->save($this->owner, $other);
            $this->fail('Historical article slug was claimed.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('en.slug', $error->errors());
        }

        // Archive hides detail, redirects, and revokes public media; reopen returns to draft.
        Livewire::test(ViewArticle::class, ['record' => $article->id])->callAction('archive')->assertHasNoActionErrors();
        $this->get('/en/blog/rainy-season-guide/')->assertNotFound();
        $this->get('/en/blog/rainy-season-tips/')->assertNotFound();
        $this->get($coverUrl)->assertNotFound();

        Livewire::test(ViewArticle::class, ['record' => $article->id])->callAction('reopen')->assertHasNoActionErrors();
        $this->assertSame(PublishStatus::Draft, $article->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 4);
    }

    public function test_destination_guide_uses_editorial_workflow_and_localized_links(): void
    {
        $category = $this->category('Destination guides', 'Cẩm nang điểm đến', 'destinations', 'diem-den');
        $tour = $this->tour('Highland Loop', 'Vòng Tây Nguyên', PublishStatus::Published);
        $tour->forceFill(['quote_only' => true])->save();
        $draftTour = $this->tour('Secret Draft Tour', 'Tour nháp bí mật', PublishStatus::Draft);
        $data = $this->readyData($category);
        $data['destination_key'] = 'lak-lake';
        $data['related_tour_ids'] = [$tour->id, $draftTour->id];
        $article = app(ManageArticleDraft::class)->save($this->owner, $data);
        $duplicate = app(ManageArticleDraft::class)->duplicate($this->owner, $article);
        $this->assertNull($duplicate->destination_key);

        $en = '/en/blog/rainy-season-guide/';
        $vi = '/vi/blog/mua-mua-tay-nguyen/';
        $changed = '/en/blog/lak-lake-guide/';
        $preview = URL::temporarySignedRoute('filament.admin.articles.preview', now()->addMinutes(30), ['article' => $article, 'locale' => 'vi']);

        $this->get($en)->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee(rtrim($en, '/'));
        $this->get('/en/')->assertDontSee($en);
        $this->get($preview)->assertRedirect('/admin/login');
        $this->actingAs($this->editor)->get($preview)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Bản xem trước riêng tư')
            ->assertSee('Mùa mưa Tây Nguyên')
            ->assertDontSee('Tour nháp bí mật');

        $publication = app(ArticlePublication::class);
        $publication->publish($this->owner, $article);
        $this->get($en)->assertOk()->assertSee('Price on request')
            ->assertSee($vi)->assertDontSee('Secret Draft Tour');
        $this->get($vi)->assertOk()->assertSee('Vòng Tây Nguyên')
            ->assertSee($en)->assertDontSee('Tour nháp bí mật');
        $this->get('/en/')->assertSee($en)->assertSee('Riding in Rainy Season')
            ->assertDontSee('data-destination-guides', false);
        $this->get('/vi/tour/')->assertSee($vi)->assertDontSee('#destination-guides');
        $this->get('/sitemap.xml')->assertSee(rtrim($en, '/'))->assertSee(rtrim($vi, '/'));

        $data['en']['slug'] = 'lak-lake-guide';
        $data['related_tour_ids'] = [$draftTour->id];
        app(ManageArticleDraft::class)->updatePublished($this->owner, $article, $data);
        $this->get($en)->assertStatus(301)->assertRedirect($changed);
        $this->get($changed)->assertOk()->assertSee('/en/plan-your-tour')->assertDontSee('Secret Draft Tour');
        $this->get($vi)->assertOk()->assertSee($changed)->assertSee('/vi/thiet-ke-hanh-trinh');

        $publication->archive($this->owner, $article);
        $this->get($en)->assertNotFound();
        $this->get($changed)->assertNotFound();
        $this->get($vi)->assertNotFound();
        $this->get('/en/')->assertDontSee($changed);
        $this->get('/sitemap.xml')->assertDontSee(rtrim($changed, '/'))->assertDontSee(rtrim($vi, '/'));
    }

    public function test_tour_cards_show_one_guide_and_link_to_all_published_guides_on_the_itinerary(): void
    {
        $category = $this->category('Destinations', 'Điểm đến', 'destinations', 'diem-den');
        $tour = $this->tour('Mountain ride', 'Đường đèo', PublishStatus::Published);
        $data = $this->readyData($category);
        $data['related_tour_ids'] = [$tour->id];

        $this->get('/en/tours/')->assertOk()->assertDontSee('tour-card-guide');

        foreach (['lak-lake', 'da-lat', 'dray-nur'] as $key) {
            $data['destination_key'] = $key;
            foreach (['en', 'vi'] as $locale) {
                $data[$locale]['title'] = ($key === 'da-lat' ? 'Da Lat' : 'Highlands').' guide '.$locale;
                $data[$locale]['slug'] = $key.'-'.$locale;
            }
            $guide = app(ManageArticleDraft::class)->save($this->owner, $data);
            if ($key !== 'dray-nur') {
                app(ArticlePublication::class)->publish($this->owner, $guide);
            }
        }

        foreach (['en' => '/en/tours/', 'vi' => '/vi/tour/'] as $locale => $catalog) {
            $detail = $catalog.'tour-'.$tour->id.'-'.$locale.'/';
            $this->get($catalog)->assertOk()
                ->assertSeeInOrder(['tour-card-guide', "da-lat-$locale/", $detail.'#destination-guides', '>+1</a>', 'tour-details-link'], false)
                ->assertDontSee("lak-lake-$locale/")->assertDontSee("dray-nur-$locale/");
            $this->get($detail)->assertOk()
                ->assertSeeInOrder(['id="destination-guides"', "lak-lake-$locale/", "da-lat-$locale/"], false)
                ->assertDontSee("dray-nur-$locale/");
        }
    }

    public function test_blog_paginates_twelve_with_featured_first(): void
    {
        $this->freezeSecond();
        $category = $this->category('Guides', 'Hướng dẫn', 'guides', 'huong-dan');
        for ($i = 1; $i <= 12; $i++) {
            $this->publishedArticle($category, sprintf('Guide %02d', $i), sprintf('Bài %02d', $i));
        }
        $this->publishedArticle($category, 'Featured Top Guide', 'Bài nổi bật', featured: true);

        $this->get('/en/blog/')->assertOk()
            ->assertSeeInOrder(['Featured Top Guide', 'Guide 01'])
            ->assertDontSee('Guide 12')
            ->assertSee('page=2');
        $this->get('/en/blog/?page=2')->assertOk()
            ->assertSee('Guide 12')
            ->assertDontSee('Featured Top Guide');
    }

    private function category(string $en, string $vi, string $slugEn, string $slugVi): ArticleCategory
    {
        $category = ArticleCategory::factory()->create();
        $category->translations()->create(['locale' => 'en', 'name' => $en, 'slug' => $slugEn]);
        $category->translations()->create(['locale' => 'vi', 'name' => $vi, 'slug' => $slugVi]);

        return $category;
    }

    private function publishedArticle(ArticleCategory $category, string $enTitle, string $viTitle, bool $featured = false): Article
    {
        $article = Article::factory()->published()->create([
            'article_category_id' => $category->id,
            'is_featured' => $featured,
            'published_at' => now()->subDay(),
        ]);
        foreach (['en' => $enTitle, 'vi' => $viTitle] as $locale => $title) {
            $slug = 'fixture-article-'.$article->id.'-'.$locale;
            $article->translations()->create([
                'locale' => $locale, 'slug' => $slug, 'title' => $title,
                'excerpt' => 'Fixture excerpt', 'body' => '<p>Fixture body.</p>',
            ]);
            ArticlePublicSlug::query()->create(['article_id' => $article->id, 'locale' => $locale, 'slug' => $slug]);
        }

        return $article;
    }

    private function tour(string $en, string $vi, PublishStatus $status): Tour
    {
        $tour = Tour::factory()->create([
            'status' => $status,
            'published_at' => $status === PublishStatus::Published ? now()->subDay() : null,
        ]);
        foreach (['en' => $en, 'vi' => $vi] as $locale => $title) {
            $slug = 'tour-'.$tour->id.'-'.$locale;
            $tour->translations()->create([
                'locale' => $locale, 'slug' => $slug, 'title' => $title,
                'excerpt' => 'Tour summary', 'start_location' => 'Buon Ma Thuot', 'end_location' => 'Da Lat',
            ]);
            if ($status === PublishStatus::Published) {
                TourPublicSlug::query()->create(['tour_id' => $tour->id, 'locale' => $locale, 'slug' => $slug]);
            }
        }

        return $tour;
    }

    private function rental(string $en, string $vi, PublishStatus $status): Rental
    {
        $rental = Rental::factory()->create([
            'status' => $status,
            'published_at' => $status === PublishStatus::Published ? now()->subDay() : null,
        ]);
        foreach (['en' => $en, 'vi' => $vi] as $locale => $title) {
            $slug = 'rental-'.$rental->id.'-'.$locale;
            $rental->translations()->create([
                'locale' => $locale, 'slug' => $slug, 'title' => $title, 'excerpt' => 'Bike summary',
            ]);
            if ($status === PublishStatus::Published) {
                RentalPublicSlug::query()->create(['rental_id' => $rental->id, 'locale' => $locale, 'slug' => $slug]);
            }
        }

        return $rental;
    }

    private function readyData(ArticleCategory $category): array
    {
        $cover = app(StoreMedia::class)->handle(
            $this->owner,
            UploadedFile::fake()->image('guide.png', 600, 400),
            ['en' => 'Highland road in mist', 'vi' => 'Đường Tây Nguyên trong sương'],
        );

        return [
            'article_category_id' => $category->id,
            'author_display_name' => 'Central Highlands Team',
            'is_featured' => false,
            'cover_media_id' => $cover->id,
            'en' => [
                'title' => 'Riding in Rainy Season',
                'slug' => 'rainy-season-guide',
                'excerpt' => 'How to prepare for afternoon showers in the Central Highlands.',
                'body' => '<h2>Before you go</h2><p>Pack a light waterproof jacket.</p><script>alert(9)</script>',
                'meta_title' => 'Rainy Season Riding Guide',
                'meta_description' => 'Practical riding tips for rainy weather.',
            ],
            'vi' => [
                'title' => 'Mùa mưa Tây Nguyên',
                'slug' => 'mua-mua-tay-nguyen',
                'excerpt' => 'Chuẩn bị cho những cơn mưa chiều khi chạy xe máy ở Tây Nguyên.',
                'body' => '<h2>Chuẩn bị trước chuyến đi</h2><p>Mang áo mưa bộ gọn nhẹ và kiểm tra lốp xe.</p>',
                'meta_title' => 'Kinh nghiệm đi xe mùa mưa Tây Nguyên',
                'meta_description' => 'Lưu ý chạy xe máy an toàn mùa mưa.',
            ],
        ];
    }
}
