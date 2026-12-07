<?php

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use Livewire\Livewire;

it('lets a content manager add a banner button to an article', function () {
    $article = Article::factory()->create();
    $this->actingAs(adminUser('Content Manager'));

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm(['banner_button_label' => 'Book a demo', 'banner_button_url' => '/contact'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($article->refresh())
        ->banner_button_label->toBe('Book a demo')
        ->banner_button_url->toBe('/contact');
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

it('opens an external banner button URL in a new tab', function () {
    $article = Article::factory()->published()->create(['banner_button_label' => 'Download the report', 'banner_button_url' => 'https://example.org/report.pdf']);

    $html = $this->get('/insights/'.$article->slug)->assertOk()->getContent();

    expect($html)->toMatch('#<a href="https://example\.org/report\.pdf"[^>]*target="_blank" rel="noopener"[^>]*>\s*Download the report#');
});

it('hides the banner button when the label or URL is missing', function () {
    $article = Article::factory()->published()->create(['banner_button_label' => 'Orphan label', 'banner_button_url' => null]);

    $this->get('/insights/'.$article->slug)->assertOk()->assertDontSee('Orphan label');
});
