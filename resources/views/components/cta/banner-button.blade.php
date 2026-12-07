{{-- An article's editor-set banner button (label + URL from the admin). Off-site URLs open in a new tab. --}}
@props(['article', 'size' => 'lg'])
@php $external = $article->bannerButtonIsExternal(); @endphp
<x-ui.button :href="$article->banner_button_url" :size="$size" icon="heroicon-m-arrow-right" :target="$external ? '_blank' : null" :rel="$external ? 'noopener' : null" {{ $attributes }}>{{ $article->banner_button_label }}</x-ui.button>
