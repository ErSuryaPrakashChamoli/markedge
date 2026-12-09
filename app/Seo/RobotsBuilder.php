<?php

namespace App\Seo;

use App\Services\Cms\Settings;

/**
 * robots.txt: the file saved in the admin (SEO → Robots.txt), or the built-in default while none is saved.
 * An environment that is not indexable always closes the whole site, whatever the admin saved. No other
 * CMS content reaches this file.
 */
class RobotsBuilder
{
    public const string SETTING_KEY = 'seo.robots_txt';

    /** @var array<int, string> */
    public const array PRIVATE_PATHS = ['/admin', '/preview', '/livewire', '/styleguide', '/go', '/up', '/health'];

    public function __construct(
        private readonly IndexabilityResolver $urls,
        private readonly Settings $settings,
    ) {}

    public function build(): string
    {
        if (! config('markedge.seo.indexable')) {
            return "User-agent: *\nDisallow: /\n";
        }

        return $this->customFile() ?? $this->defaultFile();
    }

    /**
     * The file saved in the admin; null while the site serves the default.
     */
    public function customFile(): ?string
    {
        $saved = $this->settings->get(self::SETTING_KEY);
        $text = is_string($saved) ? RobotsTxt::normalize($saved) : '';

        return $text !== '' ? $text : null;
    }

    /**
     * The built-in file for an indexable site: private routes closed, everything else open, sitemap linked.
     */
    public function defaultFile(): string
    {
        $lines = ['User-agent: *'];

        foreach (self::PRIVATE_PATHS as $path) {
            $lines[] = "Disallow: {$path}";
        }

        $lines[] = 'Allow: /';
        $lines[] = '';
        $lines[] = 'Sitemap: '.$this->urls->absolute('/sitemap.xml');

        return implode("\n", $lines)."\n";
    }

    /**
     * robots.txt files in the web root. A web server sends such a file itself before Laravel is reached,
     * so the file saved in the admin would never be served.
     *
     * @return list<string>
     */
    public function staticFiles(): array
    {
        return collect([public_path(), request()->server('DOCUMENT_ROOT')])
            ->filter(fn (mixed $root): bool => is_string($root) && $root !== '')
            ->map(fn (string $root): string => rtrim($root, '/').'/robots.txt')
            ->filter(fn (string $path): bool => is_file($path))
            ->map(fn (string $path): string => realpath($path) ?: $path)
            ->unique()
            ->values()
            ->all();
    }
}
