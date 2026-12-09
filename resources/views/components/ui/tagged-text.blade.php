{{-- A heading or subheading in the element the admin chose (App\Cms\TaggedText), keeping only inline HTML. --}}
@props(['text' => null, 'tag' => null, 'tags' => \App\Cms\TaggedText::HEADING_TAGS, 'default' => \App\Cms\TaggedText::DEFAULT_HEADING_TAG])
@php
    $tag = \App\Cms\TaggedText::tag($tag, $tags, $default);
    $html = app(\App\Cms\RichTextSanitizer::class)->inline($text);
@endphp
@if ($html !== '')
    <{{ $tag }} {{ $attributes->class('[&_a]:underline [&_a]:underline-offset-2') }}>{!! $html !!}</{{ $tag }}>
@endif
