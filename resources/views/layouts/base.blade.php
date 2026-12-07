<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $meta['full_title'] ?? 'SETEBAN-GO' }}</title>
    @if(!empty($meta['description']))
    <meta name="description" content="{{ $meta['description'] }}">
    @endif
    @if(!empty($meta['canonical']))
    <link rel="canonical" href="{{ $meta['canonical'] }}">
    @endif
    <meta property="og:locale" content="{{ $meta['locale'] ?? 'pt_BR' }}">
    <meta property="og:type" content="{{ $meta['og_type'] ?? 'website' }}">
    <meta property="og:site_name" content="{{ $meta['site_name'] ?? 'SETEBAN-GO' }}">
    <meta property="og:title" content="{{ $meta['full_title'] ?? 'SETEBAN-GO' }}">
    @if(!empty($meta['description']))
    <meta property="og:description" content="{{ $meta['description'] }}">
    @endif
    @if(!empty($meta['og_image']))
    <meta property="og:image" content="{{ $meta['og_image'] }}">
    <meta property="og:image:width" content="{{ $meta['og_image_width'] ?? 1200 }}">
    <meta property="og:image:height" content="{{ $meta['og_image_height'] ?? 630 }}">
    <meta property="og:image:alt" content="{{ $meta['og_image_alt'] ?? 'SETEBAN-GO' }}">
    @endif
    <meta name="twitter:card" content="{{ $meta['twitter_card'] ?? 'summary_large_image' }}">
    <link rel="icon" type="image/svg+xml" href="/brand/simbolo.svg">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="flex min-h-screen flex-col bg-white text-primary-900">
    <a href="#conteudo-principal" class="skip-link">Ir para o conteúdo principal</a>

    <header class="border-b border-neutral-200 bg-white">
        <div class="container flex flex-wrap items-center justify-between gap-4 py-4">
            <a href="/" class="inline-flex items-center no-underline" aria-label="SETEBAN-GO — Página inicial">
                <img src="/brand/logo-horizontal.svg" alt="SETEBAN-GO — Seminário Teológico Batista Nacional de Goiás" class="h-10 w-auto" width="267" height="40">
            </a>
            <nav aria-label="Navegação principal" class="flex flex-wrap items-center gap-1">
                <a href="/" class="nav-link" @if(($currentPath ?? '') === '/') aria-current="page" @endif>Início</a>
                <a href="/o-seminario" class="nav-link" @if(($currentPath ?? '') === '/o-seminario') aria-current="page" @endif>O Seminário</a>
                <a href="/cursos" class="nav-link" @if(($currentPath ?? '') === '/cursos') aria-current="page" @endif>Cursos</a>
                <a href="/o-seminario/unidades" class="nav-link" @if(($currentPath ?? '') === '/o-seminario/unidades') aria-current="page" @endif>Unidades</a>
                <a href="/contato" class="nav-link" @if(($currentPath ?? '') === '/contato') aria-current="page" @endif>Contato</a>
                <a href="/matriculas" class="btn-primary btn-sm ml-2">Pré-inscrição</a>
            </nav>
        </div>
    </header>

    <main id="conteudo-principal" class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-primary-900 py-8 text-primary-200">
        <div class="container flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
            <img src="/brand/logo-horizontal-branco.svg" alt="SETEBAN-GO" class="h-9 w-auto" width="240" height="36">
            <p class="text-small">
                {{ $site['nome_completo'] ?? 'Seminário Teológico Batista Nacional de Goiás' }} · Mantido pela CBN-GO desde 1982.
            </p>
        </div>
    </footer>
</body>
</html>
