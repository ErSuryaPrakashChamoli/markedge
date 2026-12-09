<?php

use App\Filament\Pages\RobotsEditor;
use App\Models\Setting;
use App\Seo\RobotsBuilder;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

const CUSTOM_ROBOTS = "User-agent: *\nDisallow: /admin\nDisallow: /internal-reports\nAllow: /\n\nUser-agent: GPTBot\nDisallow: /\n\nSitemap: https://www.markedge.example/sitemap.xml\n";

it('serves the robots.txt saved in the admin and follows later changes without a deployment', function () {
    $this->actingAs(adminUser('SEO Manager'));

    Livewire::test(RobotsEditor::class)
        ->fillForm(['content' => CUSTOM_ROBOTS])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Setting::valueOf(RobotsBuilder::SETTING_KEY))->toBe(CUSTOM_ROBOTS)
        ->and($this->get('/robots.txt')->assertOk()->getContent())->toBe(CUSTOM_ROBOTS);

    Livewire::test(RobotsEditor::class)
        ->assertSchemaStateSet(['content' => CUSTOM_ROBOTS])
        ->fillForm(['content' => "User-agent: *\nDisallow: /drafts\n"])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->get('/robots.txt')->getContent())->toBe("User-agent: *\nDisallow: /drafts\n");
});

it('tidies line endings and spacing before saving', function () {
    $this->actingAs(adminUser('SEO Manager'));

    Livewire::test(RobotsEditor::class)
        ->fillForm(['content' => "\xEF\xBB\xBF\r\n  User-agent: *  \r\nDisallow: /drafts\t\r\n\r\n\r\n"])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf(RobotsBuilder::SETTING_KEY))->toBe("User-agent: *\nDisallow: /drafts\n");
});

it('opens on the built-in file and keeps following it when saved unchanged', function () {
    Setting::factory()->create(['key' => 'seo.canonical_host', 'value' => 'https://www.markedge.example']);
    $this->actingAs(adminUser('SEO Manager'));
    $default = app(RobotsBuilder::class)->defaultFile();

    Livewire::test(RobotsEditor::class)
        ->assertSchemaStateSet(['content' => $default])
        ->assertActionHidden('restoreDefault')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf(RobotsBuilder::SETTING_KEY))->toBeNull()
        ->and($this->get('/robots.txt')->getContent())->toBe($default)->toContain('Sitemap: https://www.markedge.example/sitemap.xml');
});

it('restores the built-in file', function () {
    Setting::factory()->create(['key' => RobotsBuilder::SETTING_KEY, 'group' => 'seo', 'type' => 'textarea', 'value' => CUSTOM_ROBOTS]);
    $this->actingAs(adminUser('SEO Manager'));

    Livewire::test(RobotsEditor::class)
        ->assertActionVisible('restoreDefault')
        ->callAction('restoreDefault')
        ->assertNotified()
        ->assertSchemaStateSet(['content' => app(RobotsBuilder::class)->defaultFile()]);

    expect(Setting::valueOf(RobotsBuilder::SETTING_KEY))->toBeNull()
        ->and($this->get('/robots.txt')->getContent())->toContain('Disallow: /preview')->not->toContain('internal-reports');
});

it('rejects rules that crawlers would misread or ignore', function (string $content, string $message) {
    $this->actingAs(adminUser('SEO Manager'));

    Livewire::test(RobotsEditor::class)
        ->fillForm(['content' => $content])
        ->call('save')
        ->assertHasFormErrors(['content'])
        ->assertSee($message);

    expect(Setting::valueOf(RobotsBuilder::SETTING_KEY))->toBeNull();
})->with([
    'line without a field' => ["User-agent: *\nDisallow /private", 'Line 2: Write each rule as'],
    'full address as a path' => ["User-agent: *\nDisallow: https://www.markedge.example/private", 'Line 2: Paths start with'],
    'rule before any user agent' => ["Disallow: /private\nUser-agent: *", 'Line 1: Allow and Disallow rules only count after'],
    'relative sitemap' => ["User-agent: *\nAllow: /\nSitemap: /sitemap.xml", 'Line 3: Sitemap needs a full address'],
    'empty user agent' => ["User-agent:\nAllow: /", 'Line 1: Name a crawler'],
    'empty file' => ['', 'required'],
]);

it('saves a file that blocks the whole website only after confirmation', function () {
    $this->actingAs(adminUser('SEO Manager'));
    $blockEverything = "User-agent: *\nDisallow: /\n";

    Livewire::test(RobotsEditor::class)
        ->fillForm(['content' => $blockEverything])
        ->call('save')
        ->assertHasFormErrors(['confirm_blocks_search_engines' => 'accepted']);

    expect(Setting::valueOf(RobotsBuilder::SETTING_KEY))->toBeNull();

    Livewire::test(RobotsEditor::class)
        ->fillForm(['content' => $blockEverything, 'confirm_blocks_search_engines' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->get('/robots.txt')->getContent())->toBe($blockEverything);
});

it('does not ask for confirmation when only one AI crawler is blocked', function () {
    $this->actingAs(adminUser('SEO Manager'));

    Livewire::test(RobotsEditor::class)
        ->fillForm(['content' => CUSTOM_ROBOTS])
        ->assertFormFieldHidden('confirm_blocks_search_engines')
        ->call('save')
        ->assertHasNoFormErrors();
});

it('warns that a closed environment serves Disallow everything whatever is saved', function () {
    config(['markedge.seo.indexable' => false]);
    Setting::factory()->create(['key' => RobotsBuilder::SETTING_KEY, 'group' => 'seo', 'type' => 'textarea', 'value' => CUSTOM_ROBOTS]);
    $this->actingAs(adminUser('SEO Manager'));

    Livewire::test(RobotsEditor::class)->assertOk()->assertSee('Search engines are blocked on this environment');

    expect($this->get('/robots.txt')->getContent())->toBe("User-agent: *\nDisallow: /\n");
});

it('warns when a robots.txt file in the web root would be sent instead of the saved one', function () {
    $this->actingAs(adminUser('SEO Manager'));
    $webRoot = storage_path('framework/testing/robots-web-root');
    File::ensureDirectoryExists($webRoot);
    app()->usePublicPath($webRoot);

    try {
        Livewire::test(RobotsEditor::class)->assertDontSee('A robots.txt file on the server is sent instead of this one');

        File::put($webRoot.'/robots.txt', "User-agent: *\nDisallow:\n");

        Livewire::test(RobotsEditor::class)
            ->assertSee('A robots.txt file on the server is sent instead of this one')
            ->assertSee(realpath($webRoot.'/robots.txt'));
    } finally {
        File::deleteDirectory($webRoot);
    }
});

it('lets website managers edit robots.txt', function () {
    $this->actingAs(adminUser('Website Manager'));

    $this->get(RobotsEditor::getUrl())->assertOk()->assertSee('Save robots.txt');
});

it('is not accessible without SEO access', function (string $role) {
    $this->actingAs(adminUser($role));

    $this->get(RobotsEditor::getUrl())->assertForbidden();
})->with(['Sales', 'Marketing Manager', 'Content Manager']);

it('shows the file read-only to users who may view SEO but not change it', function () {
    Role::findOrCreate('SEO Viewer', 'web')->givePermissionTo('seo.view_any');
    $this->actingAs(adminUser('SEO Viewer'));

    Livewire::test(RobotsEditor::class)
        ->assertOk()
        ->assertFormFieldDisabled('content')
        ->assertActionHidden('save')
        ->call('save')
        ->assertForbidden();

    expect(Setting::valueOf(RobotsBuilder::SETTING_KEY))->toBeNull();
});
