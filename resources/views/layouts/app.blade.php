<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $meta['full_title'] ?? 'SETEBAN-GO')</title>
    @if(!empty($meta['description']) || isset($__env))
    <meta name="description" content="@yield('description', $meta['description'] ?? '')">
    @endif
    @if(!empty($meta['canonical']))
    <link rel="canonical" href="{{ $meta['canonical'] }}">
    @endif
    <meta name="robots" content="@yield('robots', $meta['robots'] ?? 'index, follow')">

    <meta property="og:locale" content="{{ $meta['locale'] ?? 'pt_BR' }}">
    <meta property="og:type" content="{{ $meta['og_type'] ?? 'website' }}">
    <meta property="og:site_name" content="{{ $meta['site_name'] ?? 'SETEBAN-GO' }}">
    <meta property="og:title" content="@yield('title', $meta['full_title'] ?? 'SETEBAN-GO')">
    @if(!empty($meta['description']))
    <meta property="og:description" content="@yield('description', $meta['description'])">
    @endif
    @if(!empty($meta['canonical']))
    <meta property="og:url" content="{{ $meta['canonical'] }}">
    @endif
    @if(!empty($meta['og_image']))
    <meta property="og:image" content="{{ $meta['og_image'] }}">
    @if(!empty($meta['og_image_width']) && !empty($meta['og_image_height']))
    <meta property="og:image:width" content="{{ $meta['og_image_width'] }}">
    <meta property="og:image:height" content="{{ $meta['og_image_height'] }}">
    @endif
    <meta property="og:image:alt" content="{{ $meta['og_image_alt'] ?? 'SETEBAN-GO' }}">
    @endif
    @if(!empty($meta['article_published_time']))
    <meta property="article:published_time" content="{{ $meta['article_published_time'] }}">
    @endif
    @if(!empty($meta['article_modified_time']))
    <meta property="article:modified_time" content="{{ $meta['article_modified_time'] }}">
    @endif
    @if(!empty($meta['article_section']))
    <meta property="article:section" content="{{ $meta['article_section'] }}">
    @endif
    @if(!empty($meta['prev_url']))
    <link rel="prev" href="{{ $meta['prev_url'] }}">
    @endif
    @if(!empty($meta['next_url']))
    <link rel="next" href="{{ $meta['next_url'] }}">
    @endif
    <link rel="alternate" type="application/rss+xml" title="Blog do {{ $meta['site_name'] ?? 'SETEBAN-GO' }}" href="/blog/feed.xml">

    <meta name="twitter:card" content="{{ $meta['twitter_card'] ?? 'summary_large_image' }}">
    <meta name="twitter:title" content="@yield('title', $meta['full_title'] ?? 'SETEBAN-GO')">
    @if(!empty($meta['description']))
    <meta name="twitter:description" content="@yield('description', $meta['description'])">
    @endif
    @if(!empty($meta['og_image']))
    <meta name="twitter:image" content="{{ $meta['og_image'] }}">
    <meta name="twitter:image:alt" content="{{ $meta['og_image_alt'] ?? 'SETEBAN-GO' }}">
    @endif

    @foreach($jsonLdBlocks ?? [] as $jsonLd)
    <script type="application/ld+json">{!! $jsonLd !!}</script>
    @endforeach

    <link rel="preload" href="/fonts/montserrat-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="icon" type="image/svg+xml" href="/brand/simbolo.svg">
    <link rel="stylesheet" href="{{ $assetCssUrl ?? '/assets/app.css' }}">
    <script src="{{ $assetJsUrl ?? '/assets/app.js' }}" defer></script>
    @yield('head')
</head>
<body class="flex min-h-screen flex-col bg-white text-primary-900">
    <a href="#conteudo" class="skip-link">Pular para o conteúdo</a>

    @include('partials.header')

    <main id="conteudo" class="flex-1">
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.whatsapp-float')
    @yield('scripts')
</body>
</html>
