<?php

use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\Service;
use App\Models\Setting;
use App\Models\SocialLink;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * A hero block with three slides followed by a picture block, the shapes the admin saves.
 *
 * @param  array{first: string, second: string, third: string, picture: string}  $paths
 * @return array<int, array{type: string, data: array<string, mixed>}>
 */
function idNamedHeroBlocks(array $paths): array
{
    return [
        ['type' => 'hero', 'data' => ['headline' => 'Technology that moves business forward', 'slides' => [
            ['image' => $paths['first'], 'image_alt' => 'Engineers reviewing a release', 'heading' => 'Software built around your process'],
            ['image' => $paths['second'], 'image_alt' => null, 'heading' => '<strong>Infrastructure</strong> that stays up'],
            ['image' => $paths['third'], 'image_alt' => '', 'heading' => null],
        ]]],
        ['type' => 'image_content', 'data' => ['image' => $paths['picture'], 'image_alt' => null, 'is_enabled' => true, 'theme' => 'light']],
    ];
}

it('renames media library files to the name they were uploaded with and shows the new address on the website', function () {
    Storage::fake('public');
    $service = Service::factory()->published()->create(['slug' => 'cloud-migration', 'name' => 'Cloud Migration']);
    $uploaded = $service->addMedia(UploadedFile::fake()->image('upload.jpg', 1600, 900))
        ->usingFileName('01M4B3HXK739HWQJ36P5199DMN.jpg')->usingName('Team Workshop 2026')->toMediaCollection('hero');
    $unnamed = $service->addMedia(UploadedFile::fake()->image('upload.jpg'))
        ->usingFileName('01M4B43FJE42CZB6SE9BN8C51D.jpg')->usingName('01M4B43FJE42CZB6SE9BN8C51D')->toMediaCollection('og_image');

    $this->artisan('markedge:rename-id-files')
        ->expectsOutputToContain("{$uploaded->id}/01M4B3HXK739HWQJ36P5199DMN.jpg -> {$uploaded->id}/team-workshop-2026.jpg")
        ->expectsOutputToContain('Renamed 2 files.')
        ->assertSuccessful();

    expect($uploaded->fresh()->file_name)->toBe('team-workshop-2026.jpg')
        ->and($unnamed->fresh()->file_name)->toBe('cloud-migration-og-image.jpg');
    Storage::disk('public')->assertExists(["{$uploaded->id}/team-workshop-2026.jpg", "{$uploaded->id}/conversions/team-workshop-2026-hero.webp"]);
    Storage::disk('public')->assertMissing(["{$uploaded->id}/01M4B3HXK739HWQJ36P5199DMN.jpg", "{$uploaded->id}/conversions/01M4B3HXK739HWQJ36P5199DMN-hero.webp"]);
    $this->get('/services/cloud-migration')
        ->assertSee("/storage/{$uploaded->id}/conversions/team-workshop-2026-hero.webp", false)
        ->assertDontSee('01M4B3HXK739HWQJ36P5199DMN');
});

it('names block pictures after their alt text, else the nearest heading, else the page title', function () {
    Storage::fake('public');
    Storage::disk('public')->put('blocks/hero/01M521MPXW1GTGZ1F7H7PFQDBW.png', 'first');
    Storage::disk('public')->put('blocks/hero/01M521NQ3SR8B0K5X7T2V4YZ6A.png', 'second');
    Storage::disk('public')->put('blocks/hero/01M521PA0B2C4D6E8F0G2H4J6K.png', 'third');
    Storage::disk('public')->put('blocks/01M521P9D4E6G8H0J2K4M6N8P0.webp', 'picture');
    $page = Page::factory()->create(['title' => 'About Markedge', 'blocks' => idNamedHeroBlocks([
        'first' => 'blocks/hero/01M521MPXW1GTGZ1F7H7PFQDBW.png',
        'second' => 'blocks/hero/01M521NQ3SR8B0K5X7T2V4YZ6A.png',
        'third' => 'blocks/hero/01M521PA0B2C4D6E8F0G2H4J6K.png',
        'picture' => 'blocks/01M521P9D4E6G8H0J2K4M6N8P0.webp',
    ])]);

    $this->artisan('markedge:rename-id-files')->assertSuccessful();

    $renamed = [
        'first' => 'blocks/hero/engineers-reviewing-a-release.png',
        'second' => 'blocks/hero/infrastructure-that-stays-up.png',
        'third' => 'blocks/hero/technology-that-moves-business-forward.png',
        'picture' => 'blocks/about-markedge.webp',
    ];
    expect($page->fresh()->blocks)->toBe(idNamedHeroBlocks($renamed))
        ->and(Storage::disk('public')->get($renamed['first']))->toBe('first')
        ->and(Storage::disk('public')->get($renamed['second']))->toBe('second')
        ->and(Storage::disk('public')->get($renamed['third']))->toBe('third')
        ->and(Storage::disk('public')->get($renamed['picture']))->toBe('picture');
});

it('keeps names from long alt text short', function () {
    Storage::fake('public');
    Storage::disk('public')->put('blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png', 'image');
    Page::factory()->create(['blocks' => [['type' => 'image_content', 'data' => [
        'image' => 'blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png',
        'image_alt' => 'Our engineers and designers planning a customer portal together on a whiteboard in the Noida office',
    ]]]]);

    $this->artisan('markedge:rename-id-files')->assertSuccessful();

    Storage::disk('public')->assertExists('blocks/our-engineers-and-designers-planning-a-customer-portal.png');
});

it('names settings pictures after the setting and social icons after the network', function () {
    Storage::fake('public');
    Storage::disk('public')->put('settings/01M521MPXW1GTGZ1F7H7PFQDBW.png', 'logo');
    Storage::disk('public')->put('social-icons/01M521NQ3SR8B0K5X7T2V4YZ6A.png', 'icon');
    Setting::factory()->create(['key' => 'footer.logo', 'group' => 'footer', 'type' => 'image', 'value' => 'settings/01M521MPXW1GTGZ1F7H7PFQDBW.png']);
    $link = SocialLink::factory()->create(['label' => 'X (Twitter)', 'icon' => 'social-icons/01M521NQ3SR8B0K5X7T2V4YZ6A.png']);

    $this->artisan('markedge:rename-id-files')->assertSuccessful();

    expect(Setting::valueOf('footer.logo'))->toBe('settings/footer-logo.png')
        ->and($link->fresh()->icon)->toBe('social-icons/x-twitter-icon.png');
    Storage::disk('public')->assertExists(['settings/footer-logo.png', 'social-icons/x-twitter-icon.png']);
});

it('names a picture used only in an older version from that version', function () {
    Storage::fake('public');
    Storage::disk('public')->put('blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png', 'image');
    $page = Page::factory()->create(['title' => 'Careers', 'blocks' => []]);
    $revision = ContentRevision::factory()->create([
        'revisionable_type' => $page->getMorphClass(),
        'revisionable_id' => $page->id,
        'version' => $page->revisions()->max('version') + 1,
        'snapshot' => ['attributes' => ['title' => 'Careers', 'blocks' => [['type' => 'image_content', 'data' => ['image' => 'blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png']]]], 'seo' => null, 'media' => [], 'relations' => []],
    ]);

    $this->artisan('markedge:rename-id-files')->assertSuccessful();

    expect($revision->fresh()->snapshot['attributes']['blocks'][0]['data']['image'])->toBe('blocks/careers.png');
    Storage::disk('public')->assertExists('blocks/careers.png');
});

it('leaves readable names, unused files and files missing from storage as they are', function () {
    Storage::fake('public');
    Storage::disk('public')->put('blocks/team-photo.png', 'named');
    Storage::disk('public')->put('blocks/01M521NQ3SR8B0K5X7T2V4YZ6A.png', 'unused');
    $page = Page::factory()->create(['blocks' => [
        ['type' => 'image_content', 'data' => ['image' => 'blocks/team-photo.png', 'image_alt' => 'Team']],
        ['type' => 'image_content', 'data' => ['image' => 'blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png', 'image_alt' => 'Lost picture']],
    ]]);
    $blocks = $page->blocks;

    $this->artisan('markedge:rename-id-files')
        ->expectsOutputToContain('blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png -> missing from storage, left as it is')
        ->expectsOutputToContain('Skipped 1 file missing from storage.')
        ->assertSuccessful();

    expect($page->fresh()->blocks)->toBe($blocks)
        ->and(Storage::disk('public')->allFiles())->toEqualCanonicalizing(['blocks/team-photo.png', 'blocks/01M521NQ3SR8B0K5X7T2V4YZ6A.png']);
});

it('only lists the new names in a dry run', function () {
    Storage::fake('public');
    Storage::disk('public')->put('blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png', 'image');
    $page = Page::factory()->create(['blocks' => [['type' => 'image_content', 'data' => ['image' => 'blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png', 'image_alt' => 'Team']]]]);

    $this->artisan('markedge:rename-id-files', ['--dry-run' => true])
        ->expectsOutputToContain('blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png -> blocks/team.png')
        ->expectsOutputToContain('Would rename 1 file. Nothing was changed.')
        ->assertSuccessful();

    expect($page->fresh()->blocks[0]['data']['image'])->toBe('blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png');
    Storage::disk('public')->assertExists('blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png');
    Storage::disk('public')->assertMissing('blocks/team.png');
});

it('has nothing to do once every file has a readable name', function () {
    Storage::fake('public');
    Storage::disk('public')->put('blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png', 'image');
    Page::factory()->create(['blocks' => [['type' => 'image_content', 'data' => ['image' => 'blocks/01M521MPXW1GTGZ1F7H7PFQDBW.png', 'image_alt' => 'Team']]]]);

    $this->artisan('markedge:rename-id-files')->assertSuccessful();
    $this->artisan('markedge:rename-id-files')
        ->expectsOutputToContain('No uploaded file in use is named by an ID.')
        ->assertSuccessful();

    expect(Storage::disk('public')->allFiles())->toBe(['blocks/team.png']);
});
