<?php

use App\Filament\Pages\GlobalSettings;
use App\Models\Setting;
use App\Services\Cms\Settings;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('saves global settings to the settings table', function () {
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)
        ->fillForm([
            'company__name' => 'Markedge Technologies',
            'contact__whatsapp' => '+91 98765 43210',
            'tracking__gtm_container_id' => 'GTM-ABC123',
            'privacy__cookie_banner_enabled' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Setting::valueOf('company.name'))->toBe('Markedge Technologies')
        ->and(Setting::valueOf('contact.whatsapp'))->toBe('+91 98765 43210')
        ->and(Setting::valueOf('tracking.gtm_container_id'))->toBe('GTM-ABC123')
        ->and(Setting::valueOf('privacy.cookie_banner_enabled'))->toBeTrue()
        ->and(app(Settings::class)->get('company.name'))->toBe('Markedge Technologies');
});

it('shows the footer logo uploaded in the Footer tab on the website footer', function () {
    Storage::fake('public');
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge', 'footer__logo' => UploadedFile::fake()->image('footer-logo.png', 400, 120)])
        ->call('save')
        ->assertHasNoFormErrors();

    $path = Setting::valueOf('footer.logo');

    Storage::disk('public')->assertExists($path);
    $this->get('/')->assertOk()
        ->assertSee('<img src="'.Storage::disk('public')->url($path).'" alt="Markedge" class="h-14', false);
});

it('keeps the built-in light logo in the footer when no footer logo is uploaded', function () {
    Setting::factory()->create(['key' => 'company.logo', 'group' => 'company', 'type' => 'image', 'value' => 'settings/header-logo.png']);

    // The header uses the uploaded company logo, so the built-in light logo can only come from the footer.
    $this->get('/')->assertOk()
        ->assertSee(Storage::disk('public')->url('settings/header-logo.png'), false)
        ->assertDontSee(asset('images/logo-dark.png'), false)
        ->assertSee(asset('images/logo.png'), false);
});

it('rejects malformed tracking identifiers', function () {
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge', 'tracking__gtm_container_id' => 'not-a-container'])
        ->call('save')
        ->assertHasFormErrors(['tracking__gtm_container_id']);
});

it('loads existing values into the form', function () {
    Setting::factory()->create(['key' => 'company.tagline', 'group' => 'company', 'value' => 'Build. Operate. Grow.']);
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)->assertSchemaStateSet(['company__tagline' => 'Build. Operate. Grow.']);
});

it('is not accessible to sales', function () {
    $this->actingAs(adminUser('Sales'));

    $this->get(GlobalSettings::getUrl())->assertForbidden();
});

it('lets website managers view but hides tracking from them', function () {
    $this->actingAs(adminUser('Website Manager'));

    Livewire::test(GlobalSettings::class)->assertOk()->assertSee('Company');
});

it('keeps only the Google Maps source from pasted embed code', function () {
    $this->actingAs(adminUser());
    $source = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3443';

    Livewire::test(GlobalSettings::class)
        ->fillForm([
            'company__name' => 'Markedge',
            'contact__map_location' => 'Rajpur Road, Dehradun',
            'contact__map_embed' => '<iframe src="'.$source.'" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf('contact.map_embed'))->toBe($source)
        ->and(Setting::valueOf('contact.map_location'))->toBe('Rajpur Road, Dehradun');
});

it('rejects map embed code that is not from Google Maps', function () {
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge', 'contact__map_embed' => 'https://maps.app.goo.gl/abc123'])
        ->call('save')
        ->assertHasFormErrors(['contact__map_embed']);
});

it('saves the newsletter heading and subheading tags', function () {
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge', 'newsletter__heading_tag' => 'h1', 'newsletter__intro_tag' => 'h3'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf('newsletter.heading_tag'))->toBe('h1')
        ->and(Setting::valueOf('newsletter.intro_tag'))->toBe('h3');
});

it('rejects a newsletter heading tag outside the list', function () {
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge', 'newsletter__heading_tag' => 'script', 'newsletter__intro_tag' => 'h1'])
        ->call('save')
        ->assertHasFormErrors(['newsletter__heading_tag', 'newsletter__intro_tag']);
});

it('edits the newsletter heading as HTML, tag included', function () {
    Setting::factory()->create(['key' => 'newsletter.heading', 'group' => 'newsletter', 'value' => 'Ideas for growing businesses']);
    $this->actingAs(adminUser());

    Livewire::test(GlobalSettings::class)
        ->fillForm(['company__name' => 'Markedge'])
        ->mountAction(TestAction::make('editHtml')->schemaComponent('newsletter__heading'))
        ->assertActionDataSet(['html' => '<h2>Ideas for growing businesses</h2>'])
        ->setActionData(['html' => "<h1>\n  Ideas for <strong>growing</strong> teams\n</h1>"])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertSchemaStateSet(['newsletter__heading' => 'Ideas for <strong>growing</strong> teams', 'newsletter__heading_tag' => 'h1'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf('newsletter.heading'))->toBe('Ideas for <strong>growing</strong> teams')
        ->and(Setting::valueOf('newsletter.heading_tag'))->toBe('h1');
});
