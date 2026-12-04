<?php

use App\Filament\Pages\GlobalSettings;
use App\Models\LandingPage;
use App\Models\Page;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Cms\GoogleTagManager;
use App\Services\Cms\PreviewLink;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

const GTM_CONTAINER = 'GTM-ABC1234';

/**
 * The install code Tag Manager shows under Admin → Install Google Tag Manager: the head part, then the body part.
 */
function gtmInstallCode(string $containerId): string
{
    return <<<HTML
        <!-- Google Tag Manager -->
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
        new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
        j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
        'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
        })(window,document,'script','dataLayer','{$containerId}');</script>
        <!-- End Google Tag Manager -->
        <!-- Google Tag Manager (noscript) -->
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$containerId}"
        height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        <!-- End Google Tag Manager (noscript) -->
        HTML;
}

/**
 * The sources of one Content-Security-Policy directive, e.g. "script-src".
 *
 * @return list<string>
 */
function cspSources(TestResponse $response, string $directive): array
{
    foreach (explode('; ', (string) $response->headers->get('Content-Security-Policy')) as $policy) {
        $parts = explode(' ', $policy);

        if ($parts[0] === $directive) {
            return array_slice($parts, 1);
        }
    }

    return [];
}

function googleTagManagerMigration(): object
{
    return require glob(database_path('migrations/*_set_google_tag_manager_container_setting.php'))[0];
}

function actingAsSettingsAdmin(): void
{
    test()->seed(RolesAndPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
    test()->actingAs(adminUser());
}

it('loads the container once in the head and once right after the body opens', function (Closure $path) {
    Setting::factory()->create(['key' => 'tracking.gtm_container_id', 'value' => GTM_CONTAINER]);

    $content = $this->get($path())->getContent();
    $head = str($content)->before('</head>')->toString();
    $bodyStart = str($content)->after('<body')->after('>')->ltrim()->toString();

    expect(substr_count($content, 'googletagmanager.com/gtm.js'))->toBe(1)
        ->and($head)->toContain("'dataLayer','".GTM_CONTAINER."'")
        ->and(substr_count($content, 'googletagmanager.com/ns.html'))->toBe(1)
        ->and($bodyStart)->toStartWith('<noscript><iframe src="https://www.googletagmanager.com/ns.html?id='.GTM_CONTAINER.'"');
})->with([
    'home page' => [fn (): string => '/'],
    'service page' => [fn (): string => '/services/'.Service::factory()->published()->create()->slug],
    'landing page' => [fn (): string => '/lp/'.LandingPage::factory()->published()->create()->slug],
    'page not found' => [fn (): string => '/no-such-page'],
]);

it('gives the container the page nonce and allows Tag Manager in the content security policy', function () {
    Setting::factory()->create(['key' => 'tracking.gtm_container_id', 'value' => GTM_CONTAINER]);

    $response = $this->get('/');
    preg_match("/'nonce-([^']+)'/", (string) $response->headers->get('Content-Security-Policy'), $nonce);

    expect($response->getContent())->toMatch('/<script nonce="'.preg_quote($nonce[1], '/').'">\(function\(w,d,s,l,i\)/')
        ->and(cspSources($response, 'script-src'))->toContain('https://www.googletagmanager.com')
        ->and(cspSources($response, 'connect-src'))->toContain('https://*.google-analytics.com')
        ->and(cspSources($response, 'frame-src'))->toContain('https://www.googletagmanager.com', 'https://www.youtube-nocookie.com');
});

it('leaves Tag Manager out of the page and the content security policy when the setting is empty or unusable', function (?string $value) {
    Setting::factory()->create(['key' => 'tracking.gtm_container_id', 'value' => $value]);

    $response = $this->get('/')->assertDontSee('googletagmanager', false);

    expect($response->headers->get('Content-Security-Policy'))->not->toContain('googletagmanager');
})->with([
    'empty' => [null],
    'Google Analytics ID' => ['G-ABC1234XYZ'],
    'ID followed by markup' => [GTM_CONTAINER.'"><script>alert(1)</script>'],
]);

it('runs the landing page dataLayer push before the container starts', function () {
    Setting::factory()->create(['key' => 'tracking.gtm_container_id', 'value' => GTM_CONTAINER]);
    $landingPage = LandingPage::factory()->published()->create(['tracking' => ['channel' => 'paid-search']]);

    $content = $this->get('/lp/'.$landingPage->slug)->getContent();

    expect(strpos($content, '"event":"landing_page_view"'))->toBeInt()->toBeLessThan(strpos($content, 'googletagmanager.com/gtm.js'));
});

it('leaves Tag Manager out of draft previews', function () {
    Setting::factory()->create(['key' => 'tracking.gtm_container_id', 'value' => GTM_CONTAINER]);
    actingAsSettingsAdmin();
    $draft = Page::factory()->create();

    $this->get(app(PreviewLink::class)->for($draft, auth()->id()))->assertOk()->assertDontSee('googletagmanager', false);
});

it('puts the container pasted in the admin on the website and follows later changes without a deployment', function () {
    actingAsSettingsAdmin();

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge', 'tracking__gtm_container_id' => gtmInstallCode(GTM_CONTAINER)])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf('tracking.gtm_container_id'))->toBe(GTM_CONTAINER);
    $this->get('/')->assertSee("'dataLayer','".GTM_CONTAINER."'", false);

    Livewire::test(GlobalSettings::class)
        ->fillForm(['tracking__gtm_container_id' => 'GTM-NEW5678'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/')->assertSee("'dataLayer','GTM-NEW5678'", false)->assertDontSee(GTM_CONTAINER, false);

    Livewire::test(GlobalSettings::class)
        ->fillForm(['tracking__gtm_container_id' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf('tracking.gtm_container_id'))->toBeNull();
    $this->get('/')->assertDontSee('googletagmanager', false);
});

it('rejects code that is not a single Tag Manager container', function (string $input) {
    actingAsSettingsAdmin();

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge', 'tracking__gtm_container_id' => $input])
        ->call('save')
        ->assertHasFormErrors(['tracking__gtm_container_id']);

    expect(Setting::valueOf('tracking.gtm_container_id'))->toBeNull();
})->with([
    'Google Analytics snippet' => ['<script async src="https://www.googletagmanager.com/gtag/js?id=G-ABC1234XYZ"></script>'],
    'two different containers' => [gtmInstallCode(GTM_CONTAINER).gtmInstallCode('GTM-NEW5678')],
]);

it('reduces pasted input to the container ID', function (?string $input, ?string $expected) {
    expect(GoogleTagManager::containerId($input))->toBe($expected);
})->with([
    'container ID' => [GTM_CONTAINER, GTM_CONTAINER],
    'lowercase ID with spaces around it' => ['  gtm-abc1234 ', GTM_CONTAINER],
    'full install code' => [gtmInstallCode(GTM_CONTAINER), GTM_CONTAINER],
    'head part only' => [str(gtmInstallCode(GTM_CONTAINER))->before('<!-- Google Tag Manager (noscript) -->')->toString(), GTM_CONTAINER],
    'noscript part only' => [str(gtmInstallCode(GTM_CONTAINER))->after('<!-- End Google Tag Manager -->')->toString(), GTM_CONTAINER],
    'empty' => [null, null],
    'Google Analytics ID' => ['G-ABC1234XYZ', null],
    'ID inside a script not from Tag Manager' => ['<script src="https://evil.example/x.js?id='.GTM_CONTAINER.'"></script>', null],
    'two different containers' => [gtmInstallCode(GTM_CONTAINER).gtmInstallCode('GTM-NEW5678'), null],
]);

it('fills in the Markedge container on an existing site without replacing one set in the admin', function (?string $saved, string $expected) {
    Setting::factory()->create(['key' => 'tracking.gtm_container_id', 'value' => $saved]);

    googleTagManagerMigration()->up();

    expect(Setting::valueOf('tracking.gtm_container_id'))->toBe($expected);
})->with([
    'not set yet' => [null, 'GTM-PRHV6W78'],
    'set in the admin' => ['GTM-NEW5678', 'GTM-NEW5678'],
]);

it('adds the container on an existing site that has no row for it', function () {
    Setting::factory()->create(['key' => 'company.name', 'value' => 'Markedge']);

    googleTagManagerMigration()->up();

    expect(Setting::valueOf('tracking.gtm_container_id'))->toBe('GTM-PRHV6W78');
});

it('leaves a fresh install to the settings seeder', function () {
    googleTagManagerMigration()->up();

    $this->assertDatabaseEmpty('settings');
});
