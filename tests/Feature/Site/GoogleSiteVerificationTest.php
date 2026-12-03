<?php

use App\Filament\Pages\GlobalSettings;
use App\Models\Setting;
use App\Services\Cms\GoogleSiteVerification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

const GOOGLE_CODE = '67fd6kkIJHtWFICG09dxps4Ra5aqfJ3ah5rD0wmq6L8';

function googleVerificationMigration(): object
{
    return require glob(database_path('migrations/*_set_google_site_verification_setting.php'))[0];
}

it('prints the saved verification code in the head of the home page', function () {
    Setting::factory()->create(['key' => 'tracking.google_site_verification', 'value' => GOOGLE_CODE]);

    $head = str($this->get('/')->assertOk()->getContent())->before('</head>')->toString();

    expect(substr_count($head, '<meta name="google-site-verification" content="'.GOOGLE_CODE.'">'))->toBe(1);
});

it('leaves the tag out when the setting is empty or unusable', function (?string $value) {
    Setting::factory()->create(['key' => 'tracking.google_site_verification', 'value' => $value]);

    $this->get('/')->assertOk()->assertDontSee('google-site-verification', false);
})->with([
    'empty' => [null],
    'markup' => ['"><script>alert(1)</script>'],
]);

it('puts the tag pasted in the admin on the website and removes it when the field is cleared', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge', 'tracking__google_site_verification' => '<meta name="google-site-verification" content="'.GOOGLE_CODE.'" />'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf('tracking.google_site_verification'))->toBe(GOOGLE_CODE);
    $this->get('/')->assertSee('<meta name="google-site-verification" content="'.GOOGLE_CODE.'">', false);

    Livewire::test(GlobalSettings::class)
        ->fillForm(['tracking__google_site_verification' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf('tracking.google_site_verification'))->toBeNull();
    $this->get('/')->assertDontSee('google-site-verification', false);
});

it('rejects a tag that is not from Google Search Console', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge', 'tracking__google_site_verification' => '<meta name="msvalidate.01" content="'.GOOGLE_CODE.'" />'])
        ->call('save')
        ->assertHasFormErrors(['tracking__google_site_verification']);

    expect(Setting::valueOf('tracking.google_site_verification'))->toBeNull();
});

it('reduces pasted input to the verification code', function (?string $input, ?string $expected) {
    expect(GoogleSiteVerification::code($input))->toBe($expected);
})->with([
    'full tag' => ['<meta name="google-site-verification" content="'.GOOGLE_CODE.'" />', GOOGLE_CODE],
    'single quotes, attributes swapped' => ["<meta content='".GOOGLE_CODE."' name='google-site-verification'>", GOOGLE_CODE],
    'bare code with spaces around it' => ['  '.GOOGLE_CODE."\n", GOOGLE_CODE],
    'empty' => [null, null],
    'tag for another service' => ['<meta name="msvalidate.01" content="'.GOOGLE_CODE.'" />', null],
    'tag followed by a script' => ['<meta name="google-site-verification" content="'.GOOGLE_CODE.'" /><script>alert(1)</script>', null],
    'verification file name' => ['google67fd6kkIJHtWFICG09.html', null],
    'too short' => ['abc123', null],
]);

it('fills in the code on an existing site without replacing one set in the admin', function (?string $saved, string $expected) {
    Setting::factory()->create(['key' => 'tracking.google_site_verification', 'value' => $saved]);

    googleVerificationMigration()->up();

    expect(Setting::valueOf('tracking.google_site_verification'))->toBe($expected);
})->with([
    'not set yet' => [null, GOOGLE_CODE],
    'set in the admin' => ['another-code-from-search-console', 'another-code-from-search-console'],
]);

it('adds the setting on an existing site that has no row for it', function () {
    Setting::factory()->create(['key' => 'company.name', 'value' => 'Markedge']);

    googleVerificationMigration()->up();

    expect(Setting::valueOf('tracking.google_site_verification'))->toBe(GOOGLE_CODE);
});
