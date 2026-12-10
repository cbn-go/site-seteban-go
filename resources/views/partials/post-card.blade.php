{{-- Card de postagem do blog (#36). Espera $post (BlogRepository) e, opcional, $headingLevel. --}}
@php
    $headingTag = 'h' . (int) ($headingLevel ?? 2);
    $cover = $post['capa'] ?? null;
@endphp
<article class="post-card h-full">
    <div class="photo aspect-[16/9] rounded-none">
        @if(!empty($cover['src']))
            <img class="photo-img" src="{{ $cover['src'] }}" alt="{{ $cover['alt'] ?? '' }}" loading="lazy" decoding="async"
                 @if(!empty($cover['largura'])) width="{{ $cover['largura'] }}" @endif
                 @if(!empty($cover['altura'])) height="{{ $cover['altura'] }}" @endif>
        @else
            <div class="post-cover-fallback brand-pattern" aria-hidden="true">
                <img src="/brand/simbolo.svg" alt="" width="64" height="64">
            </div>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-6">
        <p class="post-meta">
            <time datetime="{{ $post['publicado_em'] }}">{{ $post['data_exibicao'] }}</time>
            @if(!empty($post['categoria']['nome']))
                · {{ $post['categoria']['nome'] }}
            @endif
        </p>
        <{{ $headingTag }} class="mt-2 text-h4"><a href="{{ $post['url'] }}" class="text-primary-900 no-underline hover:underline">{{ $post['titulo'] }}</a></{{ $headingTag }}>
        @if(!empty($post['resumo_exibicao']))
            <p class="mt-2 flex-1 text-small text-neutral-600">{{ $post['resumo_exibicao'] }}</p>
        @endif
        <a href="{{ $post['url'] }}" class="link-action mt-3" aria-hidden="true" tabindex="-1">Continuar lendo&nbsp;→</a>
    </div>
</article>
