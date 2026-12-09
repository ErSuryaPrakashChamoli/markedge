<?php

use App\Cms\RichTextSanitizer;
use App\Cms\TaggedText;

it('reads the tag and text back from the Edit HTML dialog', function (string $html, string $tag, ?string $text) {
    expect(TaggedText::fromHtml($html, TaggedText::HEADING_TAGS, 'h2'))->toBe(['tag' => $tag, 'text' => $text]);
})->with([
    'new tag' => ['<h1>Ideas for <em>growing</em> teams</h1>', 'h1', 'Ideas for <em>growing</em> teams'],
    'upper case with attributes' => ["<P class=\"lead\">\n  Short note\n</P>", 'p', 'Short note'],
    'text only keeps the current tag' => ['Just words', 'h2', 'Just words'],
    'tag outside the list keeps the current tag' => ['<h6>Small</h6>', 'h2', '<h6>Small</h6>'],
    'two elements keep the current tag' => ['<h1>One</h1><h1>Two</h1>', 'h2', '<h1>One</h1><h1>Two</h1>'],
    'empty element clears the text' => ['<h3></h3>', 'h3', null],
    'empty dialog clears the text' => ['', 'h2', null],
]);

it('only accepts tags from the list', function () {
    expect(TaggedText::tag('H1', TaggedText::HEADING_TAGS, 'h2'))->toBe('h1')
        ->and(TaggedText::tag('div', TaggedText::HEADING_TAGS, 'h2'))->toBe('h2')
        ->and(TaggedText::tag(null, TaggedText::SUBHEADING_TAGS, 'p'))->toBe('p')
        ->and(TaggedText::tag('h1', TaggedText::SUBHEADING_TAGS, 'p'))->toBe('p');
});

it('keeps inline formatting and removes blocks, styles and scripts', function () {
    $html = app(RichTextSanitizer::class)->inline('<div style="color:red"><h1>Grow <strong>faster</strong></h1></div><br><a href="javascript:alert(1)" onclick="x()">link</a><script>alert(1)</script> & more');

    expect($html)
        ->toContain('Grow <strong>faster</strong>')
        ->toContain('faster</strong><br>')
        ->toContain('&amp; more')
        ->not->toContain('<h1')
        ->not->toContain('<div')
        ->not->toContain('style=')
        ->not->toContain('javascript:')
        ->not->toContain('onclick')
        ->not->toContain('<script');
});
