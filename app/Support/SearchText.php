<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SearchText
{
    /** @var array<string, array{list<string>, list<string>}> */
    private const FIELDS = [
        'tour_translations' => [['title', 'start_location', 'end_location'], ['excerpt', 'body']],
        'rental_translations' => [['title'], ['excerpt', 'body', 'specifications']],
        'lesson_service_translations' => [['title'], ['body']],
        'article_translations' => [['title'], ['excerpt', 'body']],
        'page_translations' => [['title'], ['summary', 'body']],
        'faq_translations' => [['question'], ['answer']],
    ];

    public static function normalize(string $text): string
    {
        $folded = Str::ascii(strtr($text, ['đ' => 'd', 'Đ' => 'D']), 'vi');

        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($folded)));
    }

    /** @return list<string> */
    public static function terms(string $query): array
    {
        $normalized = self::normalize($query);
        if ($normalized === '') {
            return [];
        }

        $aliases = [
            ['da lat', 'dalat'],
            ['ho chi minh city', 'tp ho chi minh', 'ho chi minh', 'sai gon', 'saigon', 'hcmc', 'tphcm', 'tp hcm'],
            ['buon ma thuot', 'buon me thuot', 'ban me thuot', 'bmt'],
            ['hoi an', 'hoian'],
            ['crf300l', 'crf 300 l', 'crf 300l', 'crf 300', 'crf300'],
        ];
        $terms = [$normalized];

        foreach ($aliases as $variants) {
            $pattern = '/\b(?:'.implode('|', $variants).')\b/';
            foreach ($terms as $candidate) {
                if (! preg_match($pattern, $candidate)) {
                    continue;
                }

                foreach ($variants as $variant) {
                    $terms[] = preg_replace($pattern, $variant, $candidate);
                }
            }

            // Keep query size bounded for phrases containing several aliases.
            $terms = array_slice(array_values(array_unique($terms)), 0, 24);
        }

        return array_values(array_unique($terms));
    }

    /** @return array{search_primary: string, search_text: string}|array{} */
    public static function document(string $table, array $attributes): array
    {
        if (! isset(self::FIELDS[$table])) {
            return [];
        }

        [$primaryFields, $detailFields] = self::FIELDS[$table];
        $read = static fn (string $field): string => self::normalize(
            html_entity_decode(preg_replace('/<[^>]*>/', ' ', (string) ($attributes[$field] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        );

        $primary = implode(' | ', array_map($read, $primaryFields));

        return [
            'search_primary' => $primary,
            'search_text' => $primary.' | '.implode(' | ', array_map($read, $detailFields)),
        ];
    }

    /** @param list<string> $terms */
    public static function filter(Builder $query, array $terms, bool $rank = true): Builder
    {
        if ($terms === []) {
            return $query->whereRaw('1 = 0');
        }

        $model = $query->getModel();
        $text = $model->qualifyColumn('search_text');
        $primary = $model->qualifyColumn('search_primary');
        $patterns = array_map(static fn (string $term): string => '%'.$term.'%', $terms);

        $query->where(function (Builder $matches) use ($patterns, $text): void {
            foreach ($patterns as $pattern) {
                $matches->orWhereLike($text, $pattern);
            }
        });

        if ($rank) {
            $aliasMatches = implode(' OR ', array_fill(0, count($patterns), "$primary LIKE ?"));
            $query->orderByRaw("CASE WHEN $primary LIKE ? THEN 0 WHEN $aliasMatches THEN 1 ELSE 2 END", [$patterns[0], ...$patterns]);
        }

        return $query;
    }
}
