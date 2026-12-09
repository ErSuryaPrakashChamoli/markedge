<?php

use App\Editorial\RevisionSnapshot;
use App\Media\StoredFileRenamer;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\Setting;
use App\Models\SocialLink;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<int, array{type: string, data: array<string, mixed>}>
 */
function imageBlocks(string $path): array
{
    return [['type' => 'image_content', 'data' => ['image' => $path, 'image_alt' => 'Team', 'is_enabled' => true, 'theme' => 'light']]];
}

it('renames a block picture and points the page and its revisions at the new file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('blocks/01JF3KQ8Z7.png', 'image');
    $page = Page::factory()->published()->create(['slug' => 'about-us', 'blocks' => imageBlocks('blocks/01JF3KQ8Z7.png')]);
    $updatedAt = $page->updated_at;
    $revision = ContentRevision::factory()->create([
        'revisionable_type' => $page->getMorphClass(),
        'revisionable_id' => $page->id,
        'version' => $page->revisions()->max('version') + 1,
        'snapshot' => ['attributes' => ['blocks' => imageBlocks('blocks/01JF3KQ8Z7.png')], 'seo' => null, 'media' => [], 'relations' => []],
    ]);

    $newPath = app(StoredFileRenamer::class)->rename('public', 'blocks/01JF3KQ8Z7.png', 'Our Team at Work');

    expect($newPath)->toBe('blocks/our-team-at-work.png');
    Storage::disk('public')->assertExists('blocks/our-team-at-work.png');
    Storage::disk('public')->assertMissing('blocks/01JF3KQ8Z7.png');
    expect($page->fresh())
        ->blocks->toBe(imageBlocks('blocks/our-team-at-work.png'))
        ->updated_at->toEqual($updatedAt);
    $revision->refresh();
    expect($revision->snapshot['attributes']['blocks'])->toBe(imageBlocks('blocks/our-team-at-work.png'))
        ->and($revision->checksum)->toBe(app(RevisionSnapshot::class)->checksum($revision->snapshot));
    $this->get('/about-us')
        ->assertSee('/storage/blocks/our-team-at-work.png', false)
        ->assertDontSee('01JF3KQ8Z7');
});

it('points settings and social links at the renamed file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('settings/01JF3KQ8Z7.png', 'image');
    Storage::disk('public')->put('social-icons/01JF3KR2M4.png', 'image');
    Setting::factory()->create(['key' => 'footer.logo', 'group' => 'footer', 'type' => 'image', 'value' => 'settings/01JF3KQ8Z7.png']);
    $link = SocialLink::factory()->create(['icon' => 'social-icons/01JF3KR2M4.png']);

    app(StoredFileRenamer::class)->rename('public', 'settings/01JF3KQ8Z7.png', 'markedge-logo-white');
    app(StoredFileRenamer::class)->rename('public', 'social-icons/01JF3KR2M4.png', 'tiktok');

    expect(Setting::valueOf('footer.logo'))->toBe('settings/markedge-logo-white.png')
        ->and($link->fresh()->icon)->toBe('social-icons/tiktok.png');
});

it('numbers the new name when the folder already has a file with that name', function () {
    Storage::fake('public');
    Storage::disk('public')->put('blocks/team.png', 'first');
    Storage::disk('public')->put('blocks/01JF3KQ8Z7.png', 'second');

    $newPath = app(StoredFileRenamer::class)->rename('public', 'blocks/01JF3KQ8Z7.png', 'team');

    expect($newPath)->toBe('blocks/team-2.png')
        ->and(Storage::disk('public')->get('blocks/team.png'))->toBe('first')
        ->and(Storage::disk('public')->get('blocks/team-2.png'))->toBe('second');
});

it('changes nothing when the file is missing from storage', function () {
    Storage::fake('public');
    $page = Page::factory()->create(['blocks' => imageBlocks('blocks/lost.png')]);

    expect(fn () => app(StoredFileRenamer::class)->rename('public', 'blocks/lost.png', 'found'))->toThrow(FileNotFoundException::class);

    expect($page->fresh()->blocks)->toBe(imageBlocks('blocks/lost.png'));
    Storage::disk('public')->assertMissing('blocks/found.png');
});
