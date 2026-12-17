<?php

namespace App\Support;

use App\Enums\FaqGroup;
use App\Enums\Locale;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleCategoryTranslation;
use App\Models\ArticleTranslation;
use App\Models\Faq;
use App\Models\FaqTranslation;
use App\Models\LessonService;
use App\Models\LessonServiceTranslation;
use App\Models\Media;
use App\Models\MediaTranslation;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Region;
use App\Models\RegionTranslation;
use App\Models\Rental;
use App\Models\RentalTranslation;
use App\Models\Review;
use App\Models\ReviewTranslation;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Models\TourCategoryTranslation;
use App\Models\TourStop;
use App\Models\TourStopTranslation;
use App\Models\TourTranslation;
use BackedEnum;
use Closure;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class PublicCache
{
    /** @var array<string, list<string>> */
    private const CASCADES = [
        'tours' => ['home', 'sitemap', 'articles', 'faqs'],
        'rentals' => ['home', 'sitemap', 'articles'],
        'lessons' => ['home', 'sitemap'],
        'articles' => ['home', 'sitemap'],
        'pages' => ['home', 'sitemap'],
        'faqs' => ['home', 'sitemap'],
        'reviews' => ['home', 'sitemap'],
        'settings' => ['home', 'sitemap'],
        'redirects' => ['sitemap'],
    ];

    /** @var array<class-string<Model>, true> */
    private const ALLOWED_MODELS = [
        Article::class => true,
        ArticleCategory::class => true,
        ArticleCategoryTranslation::class => true,
        ArticleTranslation::class => true,
        Faq::class => true,
        FaqTranslation::class => true,
        LessonService::class => true,
        LessonServiceTranslation::class => true,
        Media::class => true,
        MediaTranslation::class => true,
        Page::class => true,
        PageTranslation::class => true,
        Region::class => true,
        RegionTranslation::class => true,
        Rental::class => true,
        RentalTranslation::class => true,
        Review::class => true,
        ReviewTranslation::class => true,
        Tour::class => true,
        TourCategory::class => true,
        TourCategoryTranslation::class => true,
        TourStop::class => true,
        TourStopTranslation::class => true,
        TourTranslation::class => true,
    ];

    /** @var array<class-string<BackedEnum>, true> */
    private const ALLOWED_ENUMS = [
        FaqGroup::class => true,
        Locale::class => true,
    ];

    public function ttl(?int $override = null): int
    {
        $configured = $override ?? (int) config('performance.public_cache_ttl', 45);

        return max(0, min(60, $configured));
    }

    public function version(string $namespace): int
    {
        try {
            $value = Cache::get($this->versionKey($namespace));

            return is_numeric($value) && (int) $value > 0 ? (int) $value : 1;
        } catch (Throwable $error) {
            report($error);

            return 1;
        }
    }

    public function key(string $namespace, string $suffix): string
    {
        return sprintf('ver:v%d:%s:%s', $this->version($namespace), $namespace, $suffix);
    }

    /** @param list<string> $namespaces */
    public function compositeKey(array $namespaces, string $suffix): string
    {
        $unique = array_values(array_unique($namespaces));
        sort($unique);
        $parts = array_map(fn (string $ns): string => $ns.'_v'.$this->version($ns), $unique);

        return 'ver:c:'.implode(':', $parts).':'.$suffix;
    }

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $resolver
     * @return TValue
     */
    public function remember(string $namespace, string $suffix, Closure $resolver, ?int $ttl = null): mixed
    {
        $seconds = $this->ttl($ttl);
        if ($seconds <= 0) {
            return $resolver();
        }

        try {
            $stored = Cache::remember(
                $this->key($namespace, $suffix),
                $seconds,
                fn (): mixed => $this->dehydrate($resolver()),
            );

            return $this->hydrate($stored);
        } catch (Throwable $error) {
            report($error);

            return $resolver();
        }
    }

    /**
     * @template TValue
     *
     * @param  list<string>  $namespaces
     * @param  Closure(): TValue  $resolver
     * @return TValue
     */
    public function rememberComposite(array $namespaces, string $suffix, Closure $resolver, ?int $ttl = null): mixed
    {
        $seconds = $this->ttl($ttl);
        if ($seconds <= 0) {
            return $resolver();
        }

        try {
            $stored = Cache::remember(
                $this->compositeKey($namespaces, $suffix),
                $seconds,
                fn (): mixed => $this->dehydrate($resolver()),
            );

            return $this->hydrate($stored);
        } catch (Throwable $error) {
            report($error);

            return $resolver();
        }
    }

    public function bump(string ...$namespaces): void
    {
        $targets = [];
        foreach ($namespaces as $namespace) {
            $targets[$namespace] = true;
            foreach (self::CASCADES[$namespace] ?? [] as $cascaded) {
                $targets[$cascaded] = true;
            }
        }

        foreach (array_keys($targets) as $namespace) {
            try {
                $key = $this->versionKey($namespace);
                $current = Cache::get($key);
                $next = is_numeric($current) && (int) $current > 0 ? ((int) $current) + 1 : 2;
                Cache::forever($key, $next);
            } catch (Throwable $error) {
                report($error);
            }
        }
    }

    public function bumpAfterCommit(string ...$namespaces): void
    {
        if (DB::transactionLevel() > 0) {
            DB::afterCommit(fn () => $this->bump(...$namespaces));

            return;
        }

        $this->bump(...$namespaces);
    }

    private function dehydrate(mixed $value): mixed
    {
        if ($value instanceof Model) {
            $class = $value::class;
            if (! isset(self::ALLOWED_MODELS[$class])) {
                throw new \RuntimeException("Model {$class} is not allowlisted for PublicCache.");
            }

            $relations = [];
            foreach ($value->getRelations() as $name => $relationValue) {
                $relations[$name] = $this->dehydrate($relationValue);
            }

            return [
                '__ver_dto' => 'model',
                'class' => $class,
                'attributes' => $value->getAttributes(),
                'relations' => $relations,
            ];
        }

        if ($value instanceof EloquentCollection) {
            return [
                '__ver_dto' => 'eloquent_collection',
                'items' => array_map($this->dehydrate(...), $value->all()),
            ];
        }

        if ($value instanceof BaseCollection) {
            return [
                '__ver_dto' => 'collection',
                'items' => array_map($this->dehydrate(...), $value->all()),
            ];
        }

        if ($value instanceof BackedEnum) {
            $class = $value::class;
            if (! isset(self::ALLOWED_ENUMS[$class])) {
                throw new \RuntimeException("Enum {$class} is not allowlisted for PublicCache.");
            }

            return [
                '__ver_dto' => 'enum',
                'class' => $class,
                'value' => $value->value,
            ];
        }

        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = $this->dehydrate($v);
            }

            return $out;
        }

        return $value;
    }

    private function hydrate(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $tag = $value['__ver_dto'] ?? null;

        if ($tag === 'model') {
            $class = $value['class'] ?? '';
            if (! is_string($class) || ! isset(self::ALLOWED_MODELS[$class])) {
                return null;
            }

            /** @var Model $model */
            $model = (new $class)->newFromBuilder($value['attributes'] ?? []);
            foreach ($value['relations'] ?? [] as $name => $rel) {
                $model->setRelation((string) $name, $this->hydrate($rel));
            }

            return $model;
        }

        if ($tag === 'eloquent_collection') {
            return new EloquentCollection(array_map($this->hydrate(...), $value['items'] ?? []));
        }

        if ($tag === 'collection') {
            return new BaseCollection(array_map($this->hydrate(...), $value['items'] ?? []));
        }

        if ($tag === 'enum') {
            $class = $value['class'] ?? '';
            if (! is_string($class) || ! isset(self::ALLOWED_ENUMS[$class])) {
                return null;
            }

            return $class::from($value['value']);
        }

        $out = [];
        foreach ($value as $k => $v) {
            $out[$k] = $this->hydrate($v);
        }

        return $out;
    }

    private function versionKey(string $namespace): string
    {
        return 'ver:ns:'.$namespace;
    }
}
