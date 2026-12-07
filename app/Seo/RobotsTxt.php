<?php

namespace App\Seo;

/**
 * robots.txt text written in the admin: tidied for serving, checked line by line, and read for rules that
 * would close the whole site to search engines. Parsing follows Google's rules: field names ignore case,
 * "#" starts a comment, and a group is one or more User-agent lines followed by their rules.
 */
class RobotsTxt
{
    /** Longest file the editor accepts; well under Google's 500 KiB limit. */
    public const int MAX_LENGTH = 50000;

    /** @var list<string> Crawlers whose full block would take the site out of search results. */
    public const array SEARCH_ENGINE_AGENTS = ['*', 'googlebot', 'bingbot'];

    /** @var list<string> Allow/Disallow values that match every URL on the site. */
    private const array WHOLE_SITE_PATHS = ['/', '/*', '*'];

    /**
     * Unix line endings, no byte order mark, no spaces around lines, no blank lines at either end, and a
     * final newline. Empty input stays empty.
     */
    public static function normalize(?string $text): string
    {
        $lines = array_map(trim(...), self::lines((string) $text));
        $text = trim(implode("\n", $lines), "\n");

        return $text === '' ? '' : $text."\n";
    }

    /**
     * Mistakes that make crawlers misread or ignore a rule, as "Line N: …" messages in file order.
     *
     * @return list<string>
     */
    public static function problems(string $text): array
    {
        $problems = [];
        $hasUserAgent = false;

        foreach (self::contentLines($text) as $number => $line) {
            $directive = self::directive($line);

            if ($directive === null) {
                $problems[] = "Line {$number}: Write each rule as \"Field: value\", e.g. \"Disallow: /private\".";

                continue;
            }

            [$field, $value] = $directive;

            $problem = match ($field) {
                'user-agent' => $value === '' ? 'Name a crawler after "User-agent:", or * for every crawler.' : null,
                'allow', 'disallow' => match (true) {
                    ! $hasUserAgent => 'Allow and Disallow rules only count after a "User-agent:" line.',
                    $value !== '' && ! in_array($value[0], ['/', '*'], true) => 'Paths start with "/", e.g. "Disallow: /private", not a full address.',
                    default => null,
                },
                'sitemap' => self::isAbsoluteUrl($value) ? null : 'Sitemap needs a full address, e.g. "Sitemap: https://www.example.com/sitemap.xml".',
                default => null,
            };

            $hasUserAgent = $hasUserAgent || $field === 'user-agent';

            if ($problem !== null) {
                $problems[] = "Line {$number}: {$problem}";
            }
        }

        return $problems;
    }

    /**
     * Whether Google, Bing or every crawler is told to stay off the whole site, with no matching Allow
     * rule to reopen it. Groups naming the same crawler are merged, as crawlers do.
     */
    public static function blocksSearchEngines(string $text): bool
    {
        /** @var array<string, array{allow?: true, disallow?: true}> $wholeSite */
        $wholeSite = [];
        $agents = [];
        $inRules = false;

        foreach (self::contentLines($text) as $line) {
            [$field, $value] = self::directive($line) ?? ['', ''];

            if ($field === 'user-agent') {
                $agents = $inRules ? [] : $agents;
                $agents[] = strtolower($value);
                $inRules = false;

                continue;
            }

            if (! in_array($field, ['allow', 'disallow'], true)) {
                continue;
            }

            $inRules = true;

            if (in_array($value, self::WHOLE_SITE_PATHS, true)) {
                foreach ($agents as $agent) {
                    $wholeSite[$agent][$field] = true;
                }
            }
        }

        foreach (self::SEARCH_ENGINE_AGENTS as $agent) {
            if (isset($wholeSite[$agent]['disallow']) && ! isset($wholeSite[$agent]['allow'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lines that hold anything besides a comment, keyed by line number, with the comment removed.
     *
     * @return array<int, string>
     */
    private static function contentLines(string $text): array
    {
        $lines = [];

        foreach (self::lines($text) as $index => $line) {
            $line = trim(explode('#', $line, 2)[0]);

            if ($line !== '') {
                $lines[$index + 1] = $line;
            }
        }

        return $lines;
    }

    /**
     * Every line as typed, without the byte order mark some editors put in front of pasted text.
     *
     * @return list<string>
     */
    private static function lines(string $text): array
    {
        return preg_split('/\R/', preg_replace('/^\xEF\xBB\xBF/', '', $text));
    }

    /**
     * The lowercase field name and the value of a "Field: value" line; null for any other line.
     *
     * @return array{0: string, 1: string}|null
     */
    private static function directive(string $line): ?array
    {
        if (preg_match('/^([A-Za-z][A-Za-z0-9_-]*)\s*:\s*(.*)$/D', $line, $matches) !== 1) {
            return null;
        }

        return [strtolower($matches[1]), trim($matches[2])];
    }

    private static function isAbsoluteUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}
