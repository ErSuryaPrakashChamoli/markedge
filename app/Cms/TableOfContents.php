<?php

namespace App\Cms;

use Illuminate\Support\Str;

/**
 * The outline of a sanitised rich text, for an article's "In this article" navigation.
 *
 * Every h2 and h3 gets an id built from its text, unique on the page, so each heading can be linked
 * to; the entries list those headings in order. The ids are added after RichTextSanitizer has run,
 * because the purifier removes every attribute an editor could put on a heading.
 */
class TableOfContents
{
    /** Below this many headings the text is short enough to read without one. */
    public const int MIN_ENTRIES = 3;

    /** Ids the site layout already uses on an article page, so a heading never takes one of them. */
    private const array RESERVED_IDS = ['main', 'mobile-nav', 'mobile-search', 'newsletter-block', 'newsletter-footer', 'table-of-contents'];

    /**
     * @param  string  $html  The sanitised HTML, with an id on every heading in the entries.
     * @param  list<array{id: string, text: string, level: int}>  $entries
     */
    public function __construct(public readonly string $html, public readonly array $entries) {}

    /**
     * @param  string  $html  HTML already printed through RichTextSanitizer::sanitize(), whose headings carry no attributes.
     */
    public static function fromHtml(string $html): self
    {
        $entries = [];
        $usedIds = array_fill_keys(self::RESERVED_IDS, true);

        $html = preg_replace_callback('#<h([23])>(.*?)</h\1>#is', function (array $match) use (&$entries, &$usedIds): string {
            [$heading, $level, $inner] = $match;
            $text = self::plainText($inner);

            if ($text === '') {
                return $heading;
            }

            $id = self::uniqueId($text, $usedIds, count($entries) + 1);
            $entries[] = ['id' => $id, 'text' => $text, 'level' => (int) $level];

            return "<h{$level} id=\"{$id}\">{$inner}</h{$level}>";
        }, $html) ?? $html;

        return new self($html, $entries);
    }

    public function isWorthShowing(): bool
    {
        return count($this->entries) >= self::MIN_ENTRIES;
    }

    protected static function plainText(string $html): string
    {
        $text = html_entity_decode(strip_tags((string) preg_replace('#<br\s*/?>#i', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * A slug of the heading text, numbered when another heading already has it; headings with no
     * Latin letters or digits fall back to their position.
     *
     * @param  array<string, true>  $usedIds
     */
    protected static function uniqueId(string $text, array &$usedIds, int $position): string
    {
        $base = Str::slug($text) ?: 'section-'.$position;
        $id = $base;

        for ($suffix = 2; isset($usedIds[$id]); $suffix++) {
            $id = $base.'-'.$suffix;
        }

        $usedIds[$id] = true;

        return $id;
    }
}
