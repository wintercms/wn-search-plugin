<?php

namespace Winter\Search\Classes;

use Winter\Storm\Support\Facades\Config;
use Winter\Storm\Support\Str;

/**
 * Splits a search query into words for the database and collection engines and for relevance
 * scoring: lower case, accents folded, stop words dropped, light plural stemming, and each word's
 * synonyms from the `search.synonyms` config.
 *
 * @author Winter CMS
 */
class QueryWords
{
    /**
     * @var string[] The query's words.
     */
    public array $words = [];

    /**
     * @var array<string, string[]> Each word's synonyms (not including the word itself).
     */
    public array $synonyms = [];

    public function __construct(public readonly string $query, ?array $synonymGroups = null, ?array $stopWords = null)
    {
        $stopWords ??= (array) Config::get('search.stop_words', []);
        $all = static::split($query);
        $this->words = array_values(array_unique(array_filter($all, fn ($word) => !in_array($word, $stopWords, true))));

        // A query of only stop words ("how do I") still searches for them.
        if (!count($this->words)) {
            $this->words = array_values(array_unique($all));
        }

        $map = static::synonymMap($synonymGroups ?? (array) Config::get('search.synonyms', []));
        foreach ($this->words as $word) {
            $this->synonyms[$word] = array_values(array_diff($map[$word] ?? [], [$word]));
        }
    }

    public static function make(string $query): static
    {
        return new static($query);
    }

    /**
     * Each word with its synonyms: [word => [word, synonym, ...]].
     *
     * @return array<string, string[]>
     */
    public function alternatives(): array
    {
        $alternatives = [];
        foreach ($this->words as $word) {
            $alternatives[$word] = array_merge([$word], $this->synonyms[$word] ?? []);
        }

        return $alternatives;
    }

    /**
     * Folded, stemmed words of any text.
     *
     * @return string[]
     */
    public static function split(string $text): array
    {
        $text = Str::lower(Str::ascii(html_entity_decode($text, ENT_QUOTES | ENT_HTML5)));
        $words = preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return Config::get('search.stemming', true)
            ? array_map([static::class, 'stem'], $words)
            : $words;
    }

    /**
     * Light English plural stemming, so "buses" finds "bus" and "fees" finds "fee". Stems are
     * matched as substrings, so "bus" still finds "buses".
     */
    public static function stem(string $word): string
    {
        $length = strlen($word);

        if ($length > 4 && str_ends_with($word, 'ies')) {
            return substr($word, 0, -3) . 'y';
        }
        if ($length > 4 && preg_match('/(ss|x|ch|sh|us)es$/', $word)) {
            return substr($word, 0, -2);
        }
        if ($length > 3 && str_ends_with($word, 's') && !preg_match('/(ss|us|is)$/', $word)) {
            return substr($word, 0, -1);
        }

        return $word;
    }

    /**
     * Synonym groups (lists of single words) as a word => equivalents map. Entries of more than
     * one word are ignored.
     *
     * @param array<int, string[]> $groups
     * @return array<string, string[]>
     */
    public static function synonymMap(array $groups): array
    {
        $map = [];

        foreach ($groups as $group) {
            $words = [];
            foreach ((array) $group as $entry) {
                $parts = static::split((string) $entry);
                if (count($parts) === 1) {
                    $words[] = $parts[0];
                }
            }
            $words = array_values(array_unique($words));
            foreach ($words as $word) {
                $map[$word] = array_values(array_unique(array_merge($map[$word] ?? [], $words)));
            }
        }

        return $map;
    }
}
