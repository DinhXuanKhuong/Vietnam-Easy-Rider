<?php

namespace App\Console\Commands;

use App\Actions\ArticlePublication;
use App\Actions\ManageArticleCategory;
use App\Actions\ManageArticleDraft;
use App\Enums\AdminRole;
use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\TourPublicSlug;
use App\Models\User;
use App\Services\ApprovedContentLoader;
use App\Services\PublicArticles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PrepareDestinationGuides extends Command
{
    protected $signature = 'content:prepare-destination-guides
        {--owner= : Active Owner account for the editorial audit}
        {--media-dir= : Source directory for approved images missing from the media library}
        {--publish-staging : Publish new articles for review on authenticated staging only}';

    protected $description = 'Create the seven destination guides as drafts without replacing editorial changes';

    public function handle(
        ApprovedContentLoader $content,
        ManageArticleCategory $categories,
        ManageArticleDraft $drafts,
        ArticlePublication $publication,
    ): int {
        $publish = (bool) $this->option('publish-staging');
        if ($publish && ! app()->environment('staging')) {
            $this->error('Automatic publication is restricted to staging.');

            return self::INVALID;
        }

        $owner = User::query()
            ->where('admin_role', AdminRole::Owner->value)
            ->where('is_active', true)
            ->when($this->option('owner'), fn ($query, $email) => $query->where('email', $email))
            ->orderBy('id')
            ->first();
        if (! $owner?->isOwner()) {
            $this->error('An active Owner account is required.');

            return self::FAILURE;
        }

        $specs = require database_path('content/destination-guides.php');
        $existing = Article::query()->whereIn('destination_key', array_keys($specs))->pluck('destination_key');
        $missing = array_diff_key($specs, $existing->flip()->all());
        if ($missing === []) {
            $this->info('All seven guides already exist. No editorial records were changed.');

            return self::SUCCESS;
        }

        $media = $content->syncMedia(
            $owner,
            $this->option('media-dir') ?: base_path('docs/ui-preview/media'),
            array_column($missing, 'cover'),
        );

        DB::transaction(function () use ($categories, $drafts, $publication, $owner, $missing, $media, $publish): void {
            $category = ArticleCategory::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', 'destination-guides'))
                ->first() ?? $categories->save($owner, [
                    'status' => PublishStatus::Published->value,
                    'sort_order' => 20,
                    'en' => ['slug' => 'destination-guides', 'name' => 'Destination guides'],
                    'vi' => ['slug' => 'cam-nang-diem-den', 'name' => 'Cẩm nang điểm đến'],
                ]);

            foreach ($missing as $key => $spec) {
                $tourIds = TourPublicSlug::query()->where('locale', 'en')
                    ->whereIn('slug', $spec['tours'])->distinct()->pluck('tour_id')->all();
                $article = $drafts->save($owner, [
                    'article_category_id' => $category->id,
                    'author_display_name' => 'Vietnam Easy Rider',
                    'destination_key' => $key,
                    'cover_media_id' => $media[$spec['cover']]->id,
                    'related_tour_ids' => $tourIds,
                    'en' => $this->translation($spec['en'], Locale::English),
                    'vi' => $this->translation($spec['vi'], Locale::Vietnamese),
                ]);

                if ($publish) {
                    $publication->publish($owner, $article);
                }

                foreach (Locale::cases() as $locale) {
                    $this->line(PublicArticles::url($locale, $spec[$locale->value]['slug']));
                }
            }
        });

        $this->info(count($missing).' destination guides '.($publish ? 'published on staging.' : 'created as drafts.'));

        return self::SUCCESS;
    }

    private function translation(array $copy, Locale $locale): array
    {
        $english = $locale === Locale::English;
        $body = '';
        foreach ([
            'visit' => $english ? 'How long to spend' : 'Nên dành bao lâu?',
            'travel' => $english ? 'Getting there and around' : 'Cách đi và kinh nghiệm di chuyển',
            'check' => $english ? 'Check before you go' : 'Cần xác nhận trước khi đi',
        ] as $field => $heading) {
            $body .= '<h2>'.e($heading).'</h2><p>'.e($copy[$field]).'</p>';
        }

        $body .= '<h2>'.($english ? 'Sources' : 'Nguồn tham khảo').'</h2><ul>';
        foreach ($copy['sources'] as $label => $url) {
            $body .= '<li><a href="'.e($url).'">'.e($label).'</a></li>';
        }

        return [
            'title' => $copy['title'],
            'slug' => $copy['slug'],
            'excerpt' => $copy['excerpt'],
            'body' => $body.'</ul>',
            'meta_title' => $copy['title'],
            'meta_description' => $copy['excerpt'],
        ];
    }
}
