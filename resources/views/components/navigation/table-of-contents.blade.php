{{-- An article's "In this article" links. $entries: list of ['id', 'text', 'level' (2 or 3)] from App\Cms\TableOfContents. --}}
@props(['entries' => []])
<nav aria-labelledby="table-of-contents" data-toc {{ $attributes->merge(['class' => 'rounded-card border border-line bg-surface p-5']) }}>
    <p id="table-of-contents" class="text-eyebrow text-fg-muted">In this article</p>
    <ol class="mt-3 space-y-0.5 text-body-sm">
        @foreach ($entries as $entry)
            <li @class(['pl-4' => $entry['level'] === 3])>
                <a href="#{{ $entry['id'] }}" class="block border-l-2 border-line py-1.5 pl-3 text-fg-secondary transition-colors hover:border-fg-muted hover:text-fg aria-[current=location]:border-brand aria-[current=location]:font-medium aria-[current=location]:text-fg">{{ $entry['text'] }}</a>
            </li>
        @endforeach
    </ol>
</nav>
