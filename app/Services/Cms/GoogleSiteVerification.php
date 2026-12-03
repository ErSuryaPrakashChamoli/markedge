<?php

namespace App\Services\Cms;

/**
 * Google Search Console ownership code. A pasted HTML tag is reduced to its content value, so no
 * markup from the setting ever reaches the page.
 */
class GoogleSiteVerification
{
    /**
     * The code from Google's "HTML tag" snippet or a bare code; null when the input is neither.
     */
    public static function code(?string $input): ?string
    {
        $input = trim((string) $input);

        if (str_starts_with($input, '<')) {
            if (preg_match('/^<meta\b[^<>]*>$/i', $input) !== 1
                || preg_match('/\bname\s*=\s*["\']google-site-verification["\']/i', $input) !== 1
                || preg_match('/\bcontent\s*=\s*["\']([^"\']+)["\']/i', $input, $matches) !== 1) {
                return null;
            }

            $input = trim($matches[1]);
        }

        return preg_match('/^[A-Za-z0-9_-]{20,100}$/D', $input) === 1 ? $input : null;
    }
}
