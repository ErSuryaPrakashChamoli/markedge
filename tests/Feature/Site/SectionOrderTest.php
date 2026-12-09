<?php

use App\Cms\SectionLayout;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Service;

it('uses the default order when nothing is saved', function () {
    expect(SectionLayout::resolve('page', null))->toBe(['blocks', 'form', 'faqs', 'cta']);
});

it('keeps a saved order and slots sections it does not mention in after their default neighbour', function () {
    expect(SectionLayout::resolve('page', ['cta', 'unknown', 'blocks', 'cta', 42]))
        ->toBe(['cta', 'blocks', 'form', 'faqs']);
});

it('stores nothing while the order matches the default', function () {
    $service = Service::factory()->create(['section_order' => SectionLayout::defaultOrder('service')]);

    expect($service->getRawOriginal('section_order'))->toBeNull()
        ->and($service->section_order)->toBe(SectionLayout::defaultOrder('service'));
});

it('stores a custom order and completes it when read', function () {
    $service = Service::factory()->create(['section_order' => ['faqs', 'overview']]);

    expect($service->fresh()->section_order)->toBe([
        'faqs', 'related_services', 'cta', 'overview', 'benefits', 'features', 'process', 'deliverables',
        'technologies', 'blocks', 'industries', 'solutions', 'products', 'case_studies', 'insights',
    ]);
});

it('renders a service page in the saved section order', function () {
    $service = Service::factory()->published()->create([
        'overview' => '<p>Overview copy alpha</p>',
        'benefits' => [['title' => 'Benefit copy beta', 'text' => 'Because']],
        'blocks' => [['type' => 'rich_text', 'data' => ['body' => '<p>Custom block gamma</p>']]],
        'section_order' => ['blocks', 'benefits', 'overview'],
    ]);

    $this->get('/services/'.$service->slug)
        ->assertOk()
        ->assertSeeInOrder(['Custom block gamma', 'Benefit copy beta', 'Overview copy alpha']);
});

it('renders a page in the default order until it is rearranged', function () {
    $page = Page::factory()->published()->create([
        'template' => 'default',
        'blocks' => [['type' => 'rich_text', 'data' => ['body' => '<p>Custom block delta</p>']]],
    ]);
    Faq::factory()->create(['faqable_type' => 'page', 'faqable_id' => $page->id, 'question' => 'Question epsilon?']);

    $this->get('/'.$page->slug)->assertOk()->assertSeeInOrder(['Custom block delta', 'Question epsilon?']);

    $page->update(['section_order' => ['faqs', 'blocks']]);

    $this->get('/'.$page->slug)->assertOk()->assertSeeInOrder(['Question epsilon?', 'Custom block delta']);
});
