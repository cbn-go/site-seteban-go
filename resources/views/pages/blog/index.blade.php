@extends('layouts.app')

@section('content')
@php
    $pageUrl = static fn (int $n): string => $basePath . ($n > 1 ? '?pagina=' . $n : '');
    $trail = [['label' => 'Início', 'href' => '/']];
    if ($activeCategory !== null) {
        $trail[] = ['label' => 'Blog', 'href' => '/blog'];
        $trail[] = ['label' => $activeCategory['nome']];
    } else {
        $trail[] = ['label' => 'Blog'];
    }
@endphp

<section class="bg-primary-900 py-12 text-white md:py-16">
    <div class="container">
        @include('partials.breadcrumb', ['items' => $trail])
        <h1 class="mt-4 text-white">{{ $activeCategory['nome'] ?? 'Blog do SETEBAN-GO' }}</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            Avisos, eventos, artigos e formaturas: a vida acadêmica do seminário em Goiás.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        @if($categories !== [])
            <nav aria-label="Categorias do blog" class="mb-8">
                <ul class="flex flex-wrap gap-2">
                    <li><a href="/blog" class="blog-chip" @if($activeCategory === null) aria-current="page" @endif>Todas</a></li>
                    @foreach($categories as $cat)
                        <li>
                            <a href="/blog/categoria/{{ $cat['slug'] }}" class="blog-chip" @if(($activeCategory['slug'] ?? null) === $cat['slug']) aria-current="page" @endif>
                                {{ $cat['nome'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if($posts === [])
            <div class="rounded-card bg-neutral-50 p-8 text-center" role="status">
                <h2 class="text-h3">Em breve novas postagens</h2>
                <p class="mt-2 text-neutral-600">
                    Acompanhe por aqui os avisos, eventos e artigos do SETEBAN-GO.
                    @if(!empty($site['redes'][0]))
                        Enquanto isso, siga o seminário no <a href="{{ $site['redes'][0] }}" rel="noopener" target="_blank">Instagram</a>.
                    @endif
                </p>
            </div>
        @else
            <h2 class="sr-only">Postagens{{ $pagination['pages'] > 1 ? ' — página ' . $pagination['page'] . ' de ' . $pagination['pages'] : '' }}</h2>
            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($posts as $post)
                    <li>@include('partials.post-card', ['post' => $post, 'headingLevel' => 3])</li>
                @endforeach
            </ul>

            @if($pagination['pages'] > 1)
                <nav aria-label="Paginação" class="mt-10">
                    <ul class="pagination">
                        @if($pagination['page'] > 1)
                            <li><a href="{{ $pageUrl($pagination['page'] - 1) }}" rel="prev" class="pagination-link">← Anteriores<span class="sr-only"> (página {{ $pagination['page'] - 1 }})</span></a></li>
                        @endif
                        @for($n = 1; $n <= $pagination['pages']; $n++)
                            <li>
                                @if($n === $pagination['page'])
                                    <span class="pagination-link" aria-current="page"><span class="sr-only">Página </span>{{ $n }}</span>
                                @else
                                    <a href="{{ $pageUrl($n) }}" class="pagination-link"><span class="sr-only">Página </span>{{ $n }}</a>
                                @endif
                            </li>
                        @endfor
                        @if($pagination['page'] < $pagination['pages'])
                            <li><a href="{{ $pageUrl($pagination['page'] + 1) }}" rel="next" class="pagination-link">Próximas<span class="sr-only"> (página {{ $pagination['page'] + 1 }})</span> →</a></li>
                        @endif
                    </ul>
                </nav>
            @endif
        @endif
    </div>
</section>
@endsection
