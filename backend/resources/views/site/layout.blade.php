<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>{{ isset($meta['title']) ? $meta['title'] . ' | Trilink Holdings' : '' }}@if (! isset($meta['title']))@yield('title')@endif</title>
  <meta name="description" content="{{ $meta['description'] ?? '' }}@if (! isset($meta['description']))@yield('description')@endif">
  @if (! empty($meta['robots']))<meta name="robots" content="{{ $meta['robots'] }}">@elseif ($__env->hasSection('robots'))<meta name="robots" content="@yield('robots')">@endif
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="google-site-verification" content="7DNWDUfqJm5bWf9cHyRVWPNjoqA1EhiK4t8cNxVjXHU">
  <meta name="theme-color" content="#0B0B0C">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Trilink">
  <link rel="canonical" href="{{ $meta['canonical'] ?? url()->current() }}">
  <meta property="og:site_name" content="Trilink Holdings">
  <meta property="og:type" content="{{ $meta['og_type'] ?? 'website' }}">
  <meta property="og:locale" content="en_LK">
  <meta property="og:title" content="{{ $meta['title'] ?? 'Trilink Holdings — Your Link to Better Deals' }}">
  <meta property="og:description" content="{{ $meta['description'] ?? 'Buy and sell properties and vehicles across Sri Lanka. Post your ad free.' }}">
  <meta property="og:image" content="{{ $meta['image'] ?? asset('assets/cover.png') }}">
  <meta property="og:url" content="{{ $meta['canonical'] ?? url()->current() }}">
  <meta name="twitter:card" content="summary_large_image">
  <script>document.documentElement.classList.add('js')</script>
  <style>.js .ssr-only{display:none!important}.ssr-only{max-width:1180px;margin:0 auto;padding:16px 20px}</style>
  <script type="application/ld+json">{!! \App\Support\Seo::graph(\App\Support\Seo::organization(), \App\Support\Seo::website()) !!}</script>
  @if (! empty($meta['jsonld']))<script type="application/ld+json">{!! $meta['jsonld'] !!}</script>
  @endif
  @stack('head')
  <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
  <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('assets/icon-64.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('assets/icon-180.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/pages.css') }}?v={{ filemtime(public_path('css/pages.css')) }}">
</head>
<body data-page="@yield('page')" @hasSection('cta') data-cta="@yield('cta')" @endif class="@yield('body_class')">
@yield('before')

@include('site.partials.ssr-header')

<main id="main" class="@yield('main_class')">
@yield('content')
</main>

@yield('after')

@include('site.partials.ssr-footer')

<script>window.BOOT = @json($boot);</script>
<script src="{{ asset('js/data.js') }}?v={{ filemtime(public_path('js/data.js')) }}"></script>
<script src="{{ asset('js/core.js') }}?v={{ filemtime(public_path('js/core.js')) }}"></script>
@stack('scripts')
</body>
</html>
