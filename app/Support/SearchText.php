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

    private const ALIASES = [
        ['da lat', 'dalat'],
        ['ho chi minh city', 'tp ho chi minh', 'ho chi minh', 'sai gon', 'saigon', 'hcmc', 'tphcm', 'tp hcm'],
        ['buon ma thuot', 'buon me thuot', 'ban me thuot', 'bmt'],
        ['hoi an', 'hoian'],
        ['crf300l', 'crf 300 l', 'crf 300l', 'crf 300', 'crf300'],
        ['air blade', 'airblade'],
    ];

    private const DESTINATIONS = [
        'nha trang', 'lak lake', 'ho lak', 'dray nur', 'mui ne',
        'mang den', 'pleiku', 'kon tum', 'da nang',
        'honda lead', 'honda pcx', 'honda ace', 'suzuki en', 'yamaha scooter',
    ];

    public static function normalize(string $text): string
    {
        $folded = Str::ascii(strtr($text, ['đ' => 'd', 'Đ' => 'D']), 'vi');

        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($folded)));
    }

    /** @return array{exact: list<string>, nearby: list<string>} */
    public static function terms(string $query): array
    {
        $normalized = self::normalize($query);
        if ($normalized === '') {
            return ['exact' => [], 'nearby' => []];
        }

        $exact = self::expandAliases($normalized);
        $corrected = self::correctTypos($normalized);

        return [
            'exact' => $exact,
            'nearby' => $corrected === $normalized ? [] : array_values(array_diff(self::expandAliases($corrected), $exact)),
        ];
    }

    /** @return list<string> */
    private static function expandAliases(string $normalized): array
    {
        $terms = [$normalized];

        foreach (self::ALIASES as $variants) {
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

    private static function correctTypos(string $query): string
    {
        $groups = [...self::ALIASES, ...array_map(static fn (string $place): array => [$place], self::DESTINATIONS)];
        $words = explode(' ', $query);
        $last = count($words);
        $corrected = [];

        for ($start = 0; $start < $last;) {
            for ($width = min(4, $last - $start); $width > 0; $width--) {
                $part = implode(' ', array_slice($words, $start, $width));
                $match = self::closestTerm($part, $groups);
                if ($match !== null) {
                    $corrected[] = $match;
                    $start += $width;

                    continue 2;
                }
            }

            $corrected[] = $words[$start++];
        }

        return implode(' ', $corrected);
    }

    /** @param list<list<string>> $groups */
    private static function closestTerm(string $phrase, array $groups): ?string
    {
        $compact = str_replace(' ', '', $phrase);
        $length = strlen($compact);
        $digits = preg_replace('/[^0-9]/', '', $compact);
        $best = $length >= 10 ? 3 : 2;
        $matches = [];

        foreach ($groups as $id => $variants) {
            foreach ($variants as $variant) {
                $candidate = str_replace(' ', '', $variant);
                if ($compact === $candidate) {
                    return $phrase === $variant ? $phrase : $variant;
                }
                if (min($length, strlen($candidate)) < 5 || preg_replace('/[^0-9]/', '', $candidate) !== $digits) {
                    continue;
                }

                $distance = levenshtein($compact, $candidate);
                if ($distance === 2 && self::adjacentLettersSwapped($compact, $candidate)) {
                    $distance = 1;
                }
                if ($distance > $best || $distance > ($length >= 10 ? 2 : 1)) {
                    continue;
                }
                if ($distance < $best) {
                    $best = $distance;
                    $matches = [];
                }
                $matches[$id] = $variants[0];
            }
        }

        return count($matches) === 1 ? reset($matches) : null;
    }

    private static function adjacentLettersSwapped(string $word, string $candidate): bool
    {
        if (strlen($word) !== strlen($candidate)) {
            return false;
        }

        $first = strspn($word ^ $candidate, "\0");
        if ($first >= strlen($word) - 1) {
            return false;
        }

        return substr_replace($word, $word[$first + 1].$word[$first], $first, 2) === $candidate;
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

    /** @param array{exact: list<string>, nearby: list<string>} $terms */
    public static function filter(Builder $query, array $terms, bool $rank = true): Builder
    {
        if ($terms['exact'] === []) {
            return $query->whereRaw('1 = 0');
        }

        $model = $query->getModel();
        $text = $model->qualifyColumn('search_text');
        $primary = $model->qualifyColumn('search_primary');
        $asPattern = static fn (string $term): string => '%'.$term.'%';
        $patterns = array_map($asPattern, $terms['exact']);
        $nearby = array_map($asPattern, $terms['nearby']);

        $query->where(function (Builder $matches) use ($patterns, $nearby, $text): void {
            foreach ([...$patterns, ...$nearby] as $pattern) {
                $matches->orWhereLike($text, $pattern);
            }
        });

        if ($rank) {
            $titleMatches = implode(' OR ', array_fill(0, count($patterns), "$primary LIKE ?"));
            if ($nearby === []) {
                return $query->orderByRaw("CASE WHEN $primary LIKE ? THEN 0 WHEN $titleMatches THEN 1 ELSE 2 END", [$patterns[0], ...$patterns]);
            }

            $exactMatches = implode(' OR ', array_fill(0, count($patterns), "$text LIKE ?"));
            $query->orderByRaw(
                "CASE WHEN $primary LIKE ? THEN 0 WHEN $titleMatches THEN 1 WHEN $exactMatches THEN 2 ELSE 3 END",
                [$patterns[0], ...$patterns, ...$patterns],
            );
        }

        return $query;
    }
}
