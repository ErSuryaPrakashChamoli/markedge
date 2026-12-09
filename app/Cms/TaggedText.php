<?php

namespace App\Cms;

/**
 * A short piece of copy, such as a section heading or subheading, whose HTML element the admin picks
 * from a fixed list. The text may hold inline HTML (bold, italics, links, line breaks); the public
 * site prints it through RichTextSanitizer::inline() inside the chosen element.
 */
class TaggedText
{
    /** @var array<string, string> */
    public const array HEADING_TAGS = ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'Paragraph (p)'];

    /** @var array<string, string> */
    public const array SUBHEADING_TAGS = ['p' => 'Paragraph (p)', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4'];

    public const string DEFAULT_HEADING_TAG = 'h2';

    public const string DEFAULT_SUBHEADING_TAG = 'p';

    /**
     * The chosen tag when it is one of the allowed tags, otherwise the default.
     *
     * @param  array<string, string>  $allowedTags
     */
    public static function tag(mixed $tag, array $allowedTags, string $default): string
    {
        $tag = is_string($tag) ? strtolower(trim($tag)) : null;

        return $tag !== null && array_key_exists($tag, $allowedTags) ? $tag : $default;
    }

    /**
     * The element as it is shown in the admin's "Edit HTML" dialog, e.g. <h2>Ideas for growing businesses</h2>.
     */
    public static function toHtml(?string $text, string $tag): string
    {
        return blank($text) ? '' : "<{$tag}>".trim($text)."</{$tag}>";
    }

    /**
     * Reads the HTML written in the "Edit HTML" dialog back into a tag and the text inside it. When the
     * HTML is one allowed element its tag is used; otherwise the current tag stays and everything is text.
     *
     * @param  array<string, string>  $allowedTags
     * @return array{tag: string, text: string|null}
     */
    public static function fromHtml(?string $html, array $allowedTags, string $currentTag): array
    {
        $html = trim((string) $html);

        if (preg_match('#^<([a-z][a-z0-9]*)\b[^>]*>(.*)</\1\s*>$#is', $html, $match) === 1) {
            $tag = strtolower($match[1]);
            $inner = $match[2];

            if (array_key_exists($tag, $allowedTags) && preg_match("#</?{$tag}\\b#i", $inner) !== 1) {
                return ['tag' => $tag, 'text' => self::text($inner)];
            }
        }

        return ['tag' => $currentTag, 'text' => self::text($html)];
    }

    /**
     * The HTML on one line, as a single-line field stores it.
     */
    protected static function text(string $html): ?string
    {
        $text = trim((string) preg_replace('/\s*\R\s*/', ' ', $html));

        return $text === '' ? null : $text;
    }
}
