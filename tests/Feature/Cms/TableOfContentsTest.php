<?php

use App\Cms\TableOfContents;

it('gives each section heading an id and lists the headings in order', function () {
    $toc = TableOfContents::fromHtml('<h2>Why B2B search is different</h2><p>Text</p><h3>Technical foundation</h3><p>Text</p><h4>Not listed</h4><h2>Where to start</h2>');

    expect($toc->entries)->toBe([
        ['id' => 'why-b2b-search-is-different', 'text' => 'Why B2B search is different', 'level' => 2],
        ['id' => 'technical-foundation', 'text' => 'Technical foundation', 'level' => 3],
        ['id' => 'where-to-start', 'text' => 'Where to start', 'level' => 2],
    ])->and($toc->html)
        ->toContain('<h2 id="why-b2b-search-is-different">Why B2B search is different</h2>')
        ->toContain('<h3 id="technical-foundation">Technical foundation</h3>')
        ->toContain('<h4>Not listed</h4>');
});

it('lists the plain text of a heading and keeps its inline formatting on the page', function () {
    $toc = TableOfContents::fromHtml('<h2><strong>Q&amp;A</strong> with<br />our team</h2>');

    expect($toc->entries)->toBe([['id' => 'qa-with-our-team', 'text' => 'Q&A with our team', 'level' => 2]])
        ->and($toc->html)->toBe('<h2 id="qa-with-our-team"><strong>Q&amp;A</strong> with<br />our team</h2>');
});

it('keeps ids unique among repeated headings and away from ids the layout uses', function () {
    $toc = TableOfContents::fromHtml('<h2>Overview</h2><h3>Overview</h3><h2>Main</h2>');

    expect(array_column($toc->entries, 'id'))->toBe(['overview', 'overview-2', 'main-2']);
});

it('numbers a heading whose text gives no slug and skips a heading with no text', function () {
    $toc = TableOfContents::fromHtml('<h2>🚀</h2><h2><img src="/a.png" alt=""></h2>');

    expect($toc->entries)->toBe([['id' => 'section-1', 'text' => '🚀', 'level' => 2]])
        ->and($toc->html)->toContain('<h2><img src="/a.png" alt=""></h2>');
});

it('is worth showing only once the text has enough headings', function (int $headings, bool $worthShowing) {
    $html = str_repeat('<h2>Section</h2><p>Text</p>', $headings);

    expect(TableOfContents::fromHtml($html)->isWorthShowing())->toBe($worthShowing);
})->with([
    'no headings' => [0, false],
    'two headings' => [TableOfContents::MIN_ENTRIES - 1, false],
    'enough headings' => [TableOfContents::MIN_ENTRIES, true],
]);
