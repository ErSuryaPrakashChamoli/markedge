<?php

use App\Models\Setting;
use App\Seo\RobotsBuilder;
use App\Seo\RobotsTxt;

it('allows public crawling, blocks private routes and references the sitemap when indexable', function () {
    Setting::factory()->create(['key' => 'seo.canonical_host', 'value' => 'https://www.markedge.example']);

    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('User-agent: *')
        ->assertSee('Disallow: /admin')
        ->assertSee('Disallow: /preview')
        ->assertSee('Allow: /')
        ->assertSee('Sitemap: https://www.markedge.example/sitemap.xml')
        ->assertDontSee('Disallow: /'."\n", false);
});

it('blocks everything when the environment is not indexable', function () {
    config(['markedge.seo.indexable' => false]);

    $content = $this->get('/robots.txt')->assertOk()->getContent();

    expect($content)->toBe("User-agent: *\nDisallow: /\n");
});

it('never includes CMS content in robots directives', function () {
    Setting::factory()->create(['key' => 'company.name', 'value' => "Evil\nAllow: /admin"]);

    $content = $this->get('/robots.txt')->getContent();

    expect($content)->not->toContain('Evil')->and(substr_count($content, 'Allow: /admin'))->toBe(0);
});

it('serves the file saved in the admin in place of the default', function () {
    Setting::factory()->create(['key' => RobotsBuilder::SETTING_KEY, 'value' => "User-agent: *\nDisallow: /drafts\n"]);

    expect($this->get('/robots.txt')->assertOk()->getContent())->toBe("User-agent: *\nDisallow: /drafts\n");
});

it('serves the default when the saved file holds only whitespace', function () {
    Setting::factory()->create(['key' => RobotsBuilder::SETTING_KEY, 'value' => "  \n\n"]);

    expect($this->get('/robots.txt')->getContent())->toBe(app(RobotsBuilder::class)->defaultFile());
});

it('spots files that close the whole website to search engines', function (string $content, bool $blocks) {
    expect(RobotsTxt::blocksSearchEngines($content))->toBe($blocks);
})->with([
    'every crawler blocked' => ["User-agent: *\nDisallow: /", true],
    'wildcard path' => ["user-agent: *\ndisallow: /*", true],
    'Googlebot blocked' => ["User-agent: Googlebot\nDisallow: /", true],
    'Googlebot blocked in a shared group' => ["User-agent: GPTBot\nUser-agent: Googlebot\nDisallow: /", true],
    'commented out' => ["User-agent: *\n# Disallow: /", false],
    'reopened by Allow' => ["User-agent: *\nDisallow: /\nAllow: /", false],
    'reopened in a later group for the same crawler' => ["User-agent: *\nDisallow: /\n\nUser-agent: *\nAllow: /", false],
    'one folder blocked' => ["User-agent: *\nDisallow: /admin", false],
    'only an AI crawler blocked' => ["User-agent: *\nAllow: /\n\nUser-agent: GPTBot\nDisallow: /", false],
    'rule before any user agent' => ["Disallow: /\nUser-agent: *\nAllow: /", false],
    'empty Disallow allows everything' => ["User-agent: *\nDisallow:", false],
]);

it('accepts a well-formed file', function () {
    $content = "# Markedge\nUser-agent: *\nDisallow: /admin # private\nDisallow:\nAllow: /*.css\$\nCrawl-delay: 5\n\nSitemap: https://www.markedge.example/sitemap.xml";

    expect(RobotsTxt::problems($content))->toBe([]);
});

it('makes browsers and CDNs check back on every request, so a saved change shows at once', function () {
    $first = $this->get('/robots.txt')->assertOk()->assertHeader('Cache-Control', 'no-cache, public');
    $etag = $first->headers->get('ETag');

    expect($etag)->not->toBeEmpty();
    $this->get('/robots.txt', ['If-None-Match' => $etag])->assertStatus(304)->assertContent('');

    Setting::factory()->create(['key' => RobotsBuilder::SETTING_KEY, 'value' => "User-agent: *\nDisallow: /drafts\n"]);

    $changed = $this->get('/robots.txt', ['If-None-Match' => $etag])->assertOk();

    expect($changed->getContent())->toBe("User-agent: *\nDisallow: /drafts\n")
        ->and($changed->headers->get('ETag'))->not->toBe($etag);
});
