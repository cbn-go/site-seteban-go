@extends('layouts.base')

@section('content')
<section class="section-dark brand-pattern">
    <div class="container">
        <p class="eyebrow text-accent-300">SETEBAN-GO · Desde 1982</p>
        <h1 class="mt-3 max-w-3xl text-white">{{ $site['slogan'] ?? 'Teologia ao seu alcance' }}</h1>
        <p class="mt-4 max-w-2xl text-body-lg text-primary-100">
            {{ $meta['description'] ?? 'Formação teológica batista nacional em Goiás.' }}
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="/cursos/bacharel-livre-em-teologia" class="btn-primary">Conheça o Bacharel Livre</a>
            <a href="/matriculas" class="btn-outline-inverse">Faça sua pré-inscrição</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header section-rule">
            <p class="eyebrow">Estrutura da aplicação (Issue #14)</p>
            <h2 class="mt-2">Base PHP, Blade e Tailwind pronta</h2>
        </div>
        <div class="grid gap-6 md:grid-cols-3">
            <article class="card-curso">
                <div class="card-curso-badges">
                    <span class="badge-presencial">Presencial</span>
                    <span class="badge-unidade">Goiânia · Anápolis · Rio Verde</span>
                </div>
                <h3 class="card-curso-title">Bacharel Livre em Teologia</h3>
                <p class="card-curso-meta">36 disciplinas e Projeto Final, com aulas presenciais na sede e extensões.</p>
                <div class="card-curso-actions">
                    <a href="/cursos/bacharel-livre-em-teologia" class="btn-secondary btn-sm">Ver curso</a>
                </div>
            </article>
            <article class="feature">
                <p class="eyebrow">O Seminário</p>
                <h3 class="feature-title">Tradição batista nacional</h3>
                <p class="mt-2 text-small text-neutral-600">
                    Mantido pela CBN-GO desde agosto de 1982 para formar pastores, líderes e vocacionados em Goiás.
                </p>
                <p class="mt-4"><a href="/o-seminario" class="link-action">Conheça nossa história</a></p>
            </article>
            <article class="feature">
                <p class="eyebrow">Secretaria</p>
                <h3 class="feature-title">Atendimento e unidades</h3>
                <p class="mt-2 text-small text-neutral-600">
                    Sede no Setor Central em Goiânia e extensões em Goiânia, Anápolis e Rio Verde.
                </p>
                <p class="mt-4"><a href="/contato" class="link-action">Fale com a secretaria</a></p>
            </article>
        </div>
    </div>
</section>
@endsection
