@php($seo = $page['seo'])
<!DOCTYPE html>
<html lang="es-PE">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="robots" content="{{ $seo['robots'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta property="og:locale" content="es_PE">
    <meta property="og:site_name" content="{{ $shell['name'] }}">
    <meta property="og:type" content="{{ $seo['type'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta property="og:image" content="{{ $seo['image'] }}">
    @if ($seo['published'])
        <meta property="article:published_time" content="{{ $seo['published'] }}">
        <meta property="article:modified_time" content="{{ $seo['modified'] }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <script type="application/ld+json" id="site-schema">{!! json_encode($seo['schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @if ($page['name'] === 'home')
        <link rel="preload" as="image" href="{{ $shell['images']['office'] }}" fetchpriority="high">
    @endif
    @vite(['resources/css/site.css', 'resources/js/modules/site.js'])
</head>
<body>
    {{-- Contenido para buscadores y para la primera pintura; Vue lo reemplaza al montar --}}
    <div id="site">
        @include('homepage.content')
    </div>
    <script>
        window.__SITE_STATE__ = {{ Js::from(['shell' => $shell, 'page' => $page]) }};
    </script>
</body>
</html>
