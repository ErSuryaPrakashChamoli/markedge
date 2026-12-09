<?php

use App\Cms\SectionLayout;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Page;
use App\Models\Service;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

/**
 * @param  array<int, string>  $keys
 * @return array<int, array{key: string}>
 */
function sectionOrderItems(array $keys): array
{
    return array_map(fn (string $key): array => ['key' => $key], $keys);
}

it('moves a section down with the arrow and saves the new order', function () {
    $service = Service::factory()->create();
    $this->actingAs(adminUser());

    $component = Livewire::test(EditService::class, ['record' => $service->getRouteKey()]);
    $items = $component->get('data.section_order');

    expect(array_column($items, 'key'))->toBe(SectionLayout::defaultOrder('service'));

    $component
        ->callAction(TestAction::make('moveDown')->schemaComponent('section_order')->arguments(['item' => array_key_first($items)]))
        ->call('save')
        ->assertHasNoFormErrors();

    expect(array_slice($service->fresh()->section_order, 0, 3))->toBe(['benefits', 'overview', 'features']);
});

it('saves the page layout order', function () {
    $undoRepeaterFake = Repeater::fake();
    $page = Page::factory()->create();
    $this->actingAs(adminUser());

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['section_order' => sectionOrderItems(['faqs', 'cta', 'blocks', 'form'])])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->fresh()->section_order)->toBe(['faqs', 'cta', 'blocks', 'form']);

    $undoRepeaterFake();
});

it('hides the page layout field on the home page, which renders custom sections only', function () {
    $home = Page::factory()->create(['slug' => 'home']);
    $this->actingAs(adminUser());

    Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
        ->assertFormFieldHidden('section_order');
});
