@extends('layouts.app')

@section('content')
@php
    $trail = [['label' => 'Início', 'href' => '/'], ['label' => 'Blog', 'href' => '/blog']];
    if (!empty($post['categoria']['slug'])) {
        $trail[] = ['label' => $post['categoria']['nome'], 'href' => '/blog/categoria/' . $post['categoria']['slug']];
    }
    $trail[] = ['label' => $post['titulo']];
    $cover = $post['capa'] ?? null;
    $shareText = $post['titulo'] . ' — ' . $shareUrl;
@endphp

@if($isPreview)
    <div class="bg-accent-50 py-3 text-center text-small text-accent-800" role="status">
        <strong>Pré-visualização.</strong> Esta postagem ainda não está publicada; o link expira e não aparece em buscadores.
    </div>
@endif

<article>
    <header class="bg-primary-900 py-12 text-white md:py-16">
        <div class="container max-w-4xl">
            @include('partials.breadcrumb', ['items' => $trail])
            @if(!empty($post['categoria']['nome']))
                <p class="mt-4"><a href="/blog/categoria/{{ $post['categoria']['slug'] }}" class="badge-presencial no-underline">{{ $post['categoria']['nome'] }}</a></p>
            @endif
            <h1 class="mt-3 text-white">{{ $post['titulo'] }}</h1>
            <p class="mt-4 text-primary-200">
                @if(!empty($post['autor']))
                    Por <span class="font-semibold text-white">{{ $post['autor'] }}</span>
                @endif
                @if(!empty($post['autor']) && !empty($post['data_exibicao']))
                    ·
                @endif
                @if(!empty($post['data_exibicao']))
                    <time datetime="{{ $post['publicado_em'] }}">{{ $post['data_exibicao'] }}</time>
                @endif
            </p>
        </div>
    </header>

    <div class="section pt-10">
        <div class="container max-w-4xl">
            @if(!empty($cover['src']))
                <figure class="mb-10 overflow-hidden rounded-card bg-neutral-100">
                    <img class="h-auto w-full" src="{{ $cover['src'] }}" alt="{{ $cover['alt'] ?? '' }}"
                         @if(!empty($cover['largura'])) width="{{ $cover['largura'] }}" @endif
                         @if(!empty($cover['altura'])) height="{{ $cover['altura'] }}" @endif
                         fetchpriority="high">
                </figure>
            @endif

            <div class="prose-seteban blog-body">
                {!! $post['corpo'] !!}
            </div>

            @unless($isPreview)
                <aside class="mt-12 border-t border-neutral-200 pt-6" aria-labelledby="compartilhar-titulo">
                    <h2 id="compartilhar-titulo" class="text-h4">Compartilhe esta postagem</h2>
                    <ul class="mt-3 flex flex-wrap gap-3">
                        <li><a class="share-btn" href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener">WhatsApp<span class="sr-only"> (abre em nova aba)</span></a></li>
                        <li><a class="share-btn" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($shareUrl) }}" target="_blank" rel="noopener">Facebook<span class="sr-only"> (abre em nova aba)</span></a></li>
                        <li><button type="button" class="share-btn" data-copy-link="{{ $shareUrl }}">Copiar link</button></li>
                    </ul>
                    <p class="mt-2 text-small text-success-700" data-copy-status aria-live="polite"></p>
                </aside>
            @endunless
        </div>
    </div>
</article>

@if($related !== [])
    <section class="section-alt" aria-labelledby="leia-tambem">
        <div class="container">
            <h2 id="leia-tambem">Leia também</h2>
            <ul class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($related as $item)
                    <li>@include('partials.post-card', ['post' => $item, 'headingLevel' => 3])</li>
                @endforeach
            </ul>
            <p class="mt-8"><a href="/blog" class="btn-outline">Ver todas as postagens</a></p>
        </div>
    </section>
@endif
@endsection
