<?php

use App\Models\Article;

it('shows a table of contents that links to each section of a long article', function () {
    $article = Article::factory()->published()->create([
        'body' => '<h1>Why B2B search is different</h1><p>Text</p><h2 style="color: red">The three layers</h2><h3>Technical foundation</h3><p>Text</p><h2>Where to start</h2><p>Text</p>',
    ]);

    $html = $this->get('/insights/'.$article->slug)->assertOk()->assertSee('In this article')->getContent();

    expect($html)
        ->toContain('<a href="#why-b2b-search-is-different"')
        ->toContain('<a href="#technical-foundation"')
        ->toContain('<h2 id="why-b2b-search-is-different">Why B2B search is different</h2>')
        ->toContain('<h2 id="the-three-layers">The three layers</h2>')
        ->toContain('<h3 id="technical-foundation">Technical foundation</h3>')
        ->toContain('<h2 id="where-to-start">Where to start</h2>')
        ->not->toContain('style="color: red"');
});

it('leaves the table of contents out of a short article', function () {
    $article = Article::factory()->published()->create(['body' => '<h2>Only section</h2><p>Text</p><h2>Second section</h2><p>Text</p>']);

    $this->get('/insights/'.$article->slug)
        ->assertOk()
        ->assertDontSee('In this article')
        ->assertSee('<h2 id="only-section">Only section</h2>', false);
});

it('leaves the table of contents out when the editor has switched it off', function () {
    $article = Article::factory()->published()->create([
        'show_table_of_contents' => false,
        'body' => '<h2>First section</h2><p>Text</p><h2>Second section</h2><p>Text</p><h2>Third section</h2><p>Text</p>',
    ]);

    $this->get('/insights/'.$article->slug)
        ->assertOk()
        ->assertDontSee('In this article')
        ->assertSee('<h2 id="first-section">First section</h2>', false);
});
