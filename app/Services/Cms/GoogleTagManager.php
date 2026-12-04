<?php

namespace App\Services\Cms;

/**
 * Google Tag Manager container for the public site. A pasted install snippet is reduced to its
 * container ID, so no markup from the setting ever reaches the page; the site prints Google's own
 * snippet around that ID.
 */
class GoogleTagManager
{
    /**
     * The container ID from a bare ID or Google's install snippet; null when the input holds neither,
     * or names more than one container.
     */
    public static function containerId(?string $input): ?string
    {
        $input = trim((string) $input);

        if (preg_match('/^GTM-[A-Z0-9]{4,12}$/iD', $input) === 1) {
            return strtoupper($input);
        }

        if (! str_contains($input, 'googletagmanager.com/')) {
            return null;
        }

        preg_match_all('/\bGTM-[A-Z0-9]{4,12}\b/i', $input, $matches);
        $containerIds = array_values(array_unique(array_map(strtoupper(...), $matches[0])));

        return count($containerIds) === 1 ? $containerIds[0] : null;
    }
}
