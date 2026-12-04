{{--
    Google Tag Manager from Global Settings → Tracking, printed once by the app layout: the loader in the head,
    the noscript fallback right after <body>. Only the validated container ID comes from the setting; the
    loader is Google's nonce-aware snippet, so Tag Manager passes the CSP nonce on to the tags it adds.
--}}
@props(['noscript' => false])
@inject('settings', 'App\Services\Cms\Settings')
@php
    $containerId = $settings->googleTagManagerId();
@endphp
@if ($containerId && $noscript)
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $containerId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@elseif ($containerId)
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;var n=d.querySelector('[nonce]');n&&j.setAttribute('nonce',n.nonce||n.getAttribute('nonce'));f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@js($containerId));</script>
@endif
