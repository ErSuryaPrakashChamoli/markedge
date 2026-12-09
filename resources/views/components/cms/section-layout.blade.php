{{--
    Prints a template's named section slots in the editor-chosen order (App\Cms\SectionLayout,
    the record's `section_order`). A slot missing from the order still renders, after the rest.
--}}
@props(['order' => []])
@php
    $sections = array_diff_key($__laravel_slots, ['__default' => true]);
    $remaining = array_diff(array_keys($sections), $order);
@endphp
@foreach ([...$order, ...$remaining] as $section)
    {{ $sections[$section] ?? '' }}
@endforeach
