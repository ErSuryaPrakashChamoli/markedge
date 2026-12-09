<?php

use App\Filament\Pages\GlobalSettings;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Page;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * @return array<int, array{type: string, data: array<string, mixed>}>
 */
function pictureBlock(string $path): array
{
    return [['type' => 'image_content', 'data' => ['image' => $path, 'image_alt' => 'Team', 'is_enabled' => true, 'theme' => 'light']]];
}

it('stores admin uploads under the uploaded file name instead of a random ID', function () {
    Storage::fake('public');
    $this->actingAs(adminUser());
    $product = Product::factory()->create();

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['logo' => [UploadedFile::fake()->image('Brand Logo.png')]])
        ->call('save')
        ->assertHasNoFormErrors();
    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => 'Gallery',
            'template' => 'default',
            'blocks' => [
                ['type' => 'image_content', 'data' => ['image' => [UploadedFile::fake()->image('Team Photo.png')], 'image_alt' => 'Team', 'is_enabled' => true, 'theme' => 'light']],
                ['type' => 'image_content', 'data' => ['image' => [UploadedFile::fake()->image('Team Photo.png')], 'image_alt' => 'Team', 'is_enabled' => true, 'theme' => 'light']],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect($product->fresh()->getFirstMedia('logo')->file_name)->toBe('brand-logo.png')
        ->and(array_column(array_column(Page::query()->where('slug', 'gallery')->sole()->blocks, 'data'), 'image'))->toBe(['blocks/team-photo.png', 'blocks/team-photo-2.png']);
});

it('renames a media file and its conversions from the Media Library and shows the new name on the website', function () {
    Storage::fake('public');
    $this->actingAs(adminUser());
    $service = Service::factory()->published()->create(['slug' => 'seo']);
    $media = $service->addMedia(UploadedFile::fake()->image('old-photo.jpg', 1600, 900))->toMediaCollection('hero');

    Livewire::test(EditMedia::class, ['record' => $media->getRouteKey()])
        ->assertSchemaStateSet(['file_name' => 'old-photo'])
        ->fillForm(['file_name' => 'Team Workshop', 'custom_properties.alt' => 'Our team in a workshop'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($media->fresh())
        ->file_name->toBe('team-workshop.jpg')
        ->getCustomProperty('alt')->toBe('Our team in a workshop');
    Storage::disk('public')->assertExists(["{$media->id}/team-workshop.jpg", "{$media->id}/conversions/team-workshop-hero.webp"]);
    Storage::disk('public')->assertMissing(["{$media->id}/old-photo.jpg", "{$media->id}/conversions/old-photo-hero.webp"]);
    $this->get('/services/seo')
        ->assertSee("/storage/{$media->id}/conversions/team-workshop-hero.webp", false)
        ->assertDontSee('old-photo');
});

it('renames a media file from the upload field of the record that owns it', function () {
    Storage::fake('public');
    $this->actingAs(adminUser('Website Manager'));
    $service = Service::factory()->create();
    $media = $service->addMedia(UploadedFile::fake()->image('01JF3KQ8Z7.jpg'))->toMediaCollection('hero');

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->callAction(TestAction::make('renameFile')->schemaComponent('hero'), data: ['name' => 'SEO audit dashboard'])
        ->assertHasNoActionErrors()
        ->assertNotified('File renamed');

    expect($media->fresh()->file_name)->toBe('seo-audit-dashboard.jpg');
    Storage::disk('public')->assertExists("{$media->id}/seo-audit-dashboard.jpg");
});

it('renames a block picture from its field and keeps the form on the new file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('blocks/01JF3KQ8Z7.png', 'image');
    $this->actingAs(adminUser('Website Manager'));
    $page = Page::factory()->create(['blocks' => pictureBlock('blocks/01JF3KQ8Z7.png')]);
    $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
    $block = array_key_first($component->get('data.blocks'));

    $component
        ->callAction(TestAction::make('renameFile')->schemaComponent("blocks.{$block}.data.image"), data: ['name' => 'Our Team'])
        ->assertHasNoActionErrors()
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->fresh()->blocks[0]['data']['image'])->toBe('blocks/our-team.png');
    Storage::disk('public')->assertExists('blocks/our-team.png');
    Storage::disk('public')->assertMissing('blocks/01JF3KQ8Z7.png');
});

it('does not offer to rename a file outside the field upload folder', function () {
    Storage::fake('public');
    Storage::disk('public')->put('settings/logo.png', 'image');
    $this->actingAs(adminUser('Website Manager'));
    $page = Page::factory()->create(['blocks' => pictureBlock('settings/logo.png')]);
    $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
    $block = array_key_first($component->get('data.blocks'));

    $component->assertActionDoesNotExist(TestAction::make('renameFile')->schemaComponent("blocks.{$block}.data.image"));
});

it('renames the footer logo from settings and shows the new address in the website footer', function () {
    Storage::fake('public');
    Storage::disk('public')->put('settings/01JF3KQ8Z7.png', 'image');
    Setting::factory()->create(['key' => 'footer.logo', 'group' => 'footer', 'type' => 'image', 'value' => 'settings/01JF3KQ8Z7.png']);
    $this->actingAs(adminUser('Website Manager'));
    $this->get('/')->assertSee('/storage/settings/01JF3KQ8Z7.png', false);

    Livewire::test(GlobalSettings::class)
        ->callAction(TestAction::make('renameFile')->schemaComponent('footer__logo'), data: ['name' => 'Markedge logo white'])
        ->assertHasNoActionErrors();

    expect(Setting::valueOf('footer.logo'))->toBe('settings/markedge-logo-white.png');
    $this->get('/')
        ->assertSee('/storage/settings/markedge-logo-white.png', false)
        ->assertDontSee('01JF3KQ8Z7');
});

it('does not offer to rename settings files to users who cannot change settings', function () {
    Storage::fake('public');
    Storage::disk('public')->put('settings/footer.png', 'image');
    Setting::factory()->create(['key' => 'footer.logo', 'group' => 'footer', 'type' => 'image', 'value' => 'settings/footer.png']);
    $this->actingAs(adminUser('Marketing Manager'));

    Livewire::test(GlobalSettings::class)
        ->assertActionDoesNotExist(TestAction::make('renameFile')->schemaComponent('footer__logo'));
});
