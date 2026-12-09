<?php

use App\Enums\BannerButtonPosition;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

/** The admin-form tests act as a seeded Content Manager; tests outside tests/Feature/Filament seed roles themselves. */
beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
});

it('lets a content manager add a banner button to an article', function () {
    $article = Article::factory()->create();
    $this->actingAs(adminUser('Content Manager'));

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm(['banner_button_label' => 'Book a demo', 'banner_button_url' => '/contact', 'banner_button_position' => 'top_right'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($article->refresh())
        ->banner_button_label->toBe('Book a demo')
        ->banner_button_url->toBe('/contact')
        ->banner_button_position->toBe(BannerButtonPosition::TopRight);
});

it('places a new article\'s banner button at the bottom left by default', function () {
    expect(Article::factory()->create()->refresh()->banner_button_position)->toBe(BannerButtonPosition::BottomLeft);
});

it('requires the banner button label and URL together', function (array $data, string $error) {
    $this->actingAs(adminUser('Content Manager'));

    Livewire::test(CreateArticle::class)
        ->fillForm(['title' => 'Half a button', 'excerpt' => 'x', 'body' => '<p>x</p>', 'status' => 'draft', ...$data])
        ->call('create')
        ->assertHasFormErrors([$error => 'required_with']);
})->with([
    'label without URL' => [['banner_button_label' => 'Read more'], 'banner_button_url'],
    'URL without label' => [['banner_button_url' => '/contact'], 'banner_button_label'],
]);

it('rejects a banner button URL that is neither a site path nor an http URL', function () {
    $this->actingAs(adminUser('Content Manager'));

    Livewire::test(CreateArticle::class)
        ->fillForm(['title' => 'Bad link', 'excerpt' => 'x', 'body' => '<p>x</p>', 'status' => 'draft', 'banner_button_label' => 'Go', 'banner_button_url' => 'javascript:alert(1)'])
        ->call('create')
        ->assertHasFormErrors(['banner_button_url' => 'regex']);
});

it('shows the banner button in the article header', function () {
    $article = Article::factory()->published()->create(['banner_button_label' => 'Talk to an expert', 'banner_button_url' => '/contact']);

    $html = $this->get('/insights/'.$article->slug)->assertOk()->assertSee('Talk to an expert')->getContent();

    expect($html)->toMatch('#<a href="/contact"[^>]*>\s*Talk to an expert#')
        ->not->toMatch('#<a href="/contact"[^>]*target="_blank"#');
});

it('renders the banner button at the position chosen in the admin', function (string $position, string $pattern) {
    $article = Article::factory()->published()->create(['banner_button_label' => 'Book a demo', 'banner_button_url' => '/contact', 'banner_button_position' => $position]);

    $html = $this->get('/insights/'.$article->slug)->assertOk()->getContent();

    expect($html)->toMatch($pattern)
        ->and(substr_count($html, 'Book a demo'))->toBe(1);
})->with([
    'top left, above the title' => ['top_left', '#<div class="mb-6">\s*<a href="/contact"#'],
    'top right, in the breadcrumb row' => ['top_right', '#</nav>\s*<a href="/contact"#'],
    'middle right, beside the title' => ['middle_right', '#lg:justify-between lg:gap-10">.*<div class="mt-8 lg:mt-0 lg:shrink-0">\s*<a href="/contact"#s'],
    'bottom left' => ['bottom_left', '#<div class="mt-8 flex">\s*<a href="/contact"#'],
    'bottom center' => ['bottom_center', '#<div class="mt-8 flex justify-center">\s*<a href="/contact"#'],
    'bottom right' => ['bottom_right', '#<div class="mt-8 flex justify-end">\s*<a href="/contact"#'],
]);

it('opens an external banner button URL in a new tab', function () {
    $article = Article::factory()->published()->create(['banner_button_label' => 'Download the report', 'banner_button_url' => 'https://example.org/report.pdf']);

    $html = $this->get('/insights/'.$article->slug)->assertOk()->getContent();

    expect($html)->toMatch('#<a href="https://example\.org/report\.pdf"[^>]*target="_blank" rel="noopener"[^>]*>\s*Download the report#');
});

it('hides the banner button when the label or URL is missing', function () {
    $article = Article::factory()->published()->create(['banner_button_label' => 'Orphan label', 'banner_button_url' => null]);

    $this->get('/insights/'.$article->slug)->assertOk()->assertDontSee('Orphan label');
});
