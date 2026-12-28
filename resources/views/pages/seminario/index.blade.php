@extends('layouts.app')

@section('content')
@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
    $missaoSections = $missaoDoc['sections'] ?? [];
    $apresentacaoSections = $apresentacao['sections'] ?? [];
@endphp

<!-- 1. Cabeçalho institucional -->
<section class="bg-primary-900 py-12 text-white md:py-16">
    <div class="container">
        @include('partials.breadcrumb', ['items' => [['label' => 'Início', 'href' => '/'], ['label' => 'O Seminário']]])
        <h1 class="mt-3 text-white">O Seminário</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            Seminário Teológico Batista Nacional de Goiás: mantido pela CBN-GO desde agosto de 1982 para formar obreiros em todo o estado.
        </p>
        <nav aria-label="Nesta página" class="mt-6 flex flex-wrap gap-2">
            <a href="#quem-somos" class="btn-outline-inverse btn-sm">Quem somos</a>
            <a href="#missao" class="btn-outline-inverse btn-sm">Missão e valores</a>
            <a href="#historia" class="btn-outline-inverse btn-sm">História</a>
            <a href="#fe" class="btn-outline-inverse btn-sm">Declaração de Fé</a>
            <a href="#diretoria" class="btn-outline-inverse btn-sm">Diretoria</a>
            <a href="#unidades" class="btn-outline-inverse btn-sm">Unidades</a>
        </nav>
    </div>
</section>

<!-- 2. Quem somos (apresentacao.md) -->
<section class="section" id="quem-somos">
    <div class="container grid gap-10 lg:grid-cols-3">
        <div class="prose-seteban lg:col-span-2 [&_p]:mt-4 [&_blockquote]:mt-4 [&_blockquote]:border-l-4 [&_blockquote]:border-accent-500 [&_blockquote]:pl-4 [&_blockquote]:italic">
            <p class="eyebrow">Quem somos</p>
            <h2 class="mt-2">Seminário Teológico Batista Nacional de Goiás</h2>
            {!! $apresentacaoSections['quem-somos']['html'] ?? '' !!}
        </div>
        <aside class="space-y-4 self-start">
            <div class="alert-info" role="note">
                <div>
                    <p class="alert-title">Identidade institucional</p>
                    <p class="mt-1 text-small">
                        Não confundir: o <strong>SETEBAN-GO</strong> é mantido pela <strong>CBN-GO</strong> (Convenção Batista Nacional do Estado de Goiás). O Seminário Teológico Batista Goiano (STBG) é outra instituição.
                    </p>
                </div>
            </div>
            <div class="feature">
                <p class="eyebrow">Subpáginas institucionais</p>
                <ul class="mt-3 space-y-2 text-small">
                    <li><a href="/o-seminario/historia" class="link-action">Nossa história completa →</a></li>
                    <li><a href="/o-seminario/declaracao-de-fe" class="link-action">Declaração de Fé (8 artigos) →</a></li>
                    <li><a href="/o-seminario/diretoria" class="link-action">Diretoria e CONAD →</a></li>
                    <li><a href="/o-seminario/unidades" class="link-action">Unidades, endereços e horários →</a></li>
                </ul>
            </div>
        </aside>
    </div>
</section>

<!-- 3. Missão, visão e valores (missao-visao-valores.md) -->
<section class="section-alt" id="missao">
    <div class="container grid gap-10 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <p class="eyebrow">Missão</p>
            <div class="mt-3 text-h3 font-bold text-primary-900">
                {!! $missaoSections['missao']['html'] ?? '' !!}
            </div>
            <p class="eyebrow mt-8">Visão</p>
            <div class="prose-seteban mt-3">
                {!! $missaoSections['visao']['html'] ?? '' !!}
            </div>
        </div>
        <div class="feature self-start">
            <h2 class="text-h4">Valores</h2>
            <div class="mt-3 text-small [&_ul]:space-y-2 [&_ul]:list-disc [&_ul]:pl-5">
                {!! $missaoSections['valores']['html'] ?? '' !!}
            </div>
        </div>
    </div>
</section>

<!-- 4. Resumo da história -->
<section class="section" id="historia">
    <div class="container grid gap-10 lg:grid-cols-2">
        <div>
            <p class="eyebrow">História</p>
            <h2 class="mt-2">Nascido com a CBN em Goiás</h2>
            <p class="prose-seteban mt-4">
                Até o início dos anos 1980, os vocacionados goianos precisavam sair do estado para estudar teologia. Em agosto de 1982, junto com a organização da Convenção Batista Nacional em Goiás, o SETEBAN nasceu em Goiânia para preparar aqui os obreiros do trabalho batista nacional.
            </p>
            <a href="/o-seminario/historia" class="btn-secondary mt-6">Conheça nossa história completa</a>
        </div>
        <ol class="timeline">
            <li class="timeline-item"><p class="timeline-date">Agosto de 1982</p><p class="timeline-title">Fundação do SETEBAN em Goiânia</p></li>
            <li class="timeline-item"><p class="timeline-date">2011</p><p class="timeline-title">Criação do CONAD e governança acadêmica</p></li>
            <li class="timeline-item"><p class="timeline-date">2026</p><p class="timeline-title">Nova grade do Bacharel Livre (36 disciplinas + Projeto Final)</p></li>
        </ol>
    </div>
</section>

<!-- 5. Resumo da Declaração de Fé -->
<section class="section-alt" id="fe">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Declaração de Fé</p>
            <h2 class="mt-2">O que cremos</h2>
            <p class="mt-3 text-neutral-600">O SETEBAN-GO adota integralmente a confissão de fé dos Batistas Nacionais (Estatuto, Art. 1º, § 1º).</p>
        </div>
        <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            <li class="feature"><h3 class="feature-title mt-0">Sola Scriptura</h3><p class="mt-2 text-small text-neutral-600">Autoridade suprema e inerrância da Bíblia Sagrada.</p></li>
            <li class="feature"><h3 class="feature-title mt-0">Trindade e cristocentrismo</h3><p class="mt-2 text-small text-neutral-600">Salvação pela graça mediante a fé em Jesus Cristo.</p></li>
            <li class="feature"><h3 class="feature-title mt-0">Vida no Espírito</h3><p class="mt-2 text-small text-neutral-600">Atualidade dos dons, batismo no Espírito Santo e poder para testemunhar.</p></li>
            <li class="feature"><h3 class="feature-title mt-0">Ordenanças</h3><p class="mt-2 text-small text-neutral-600">Batismo por imersão e Ceia do Senhor.</p></li>
            <li class="feature"><h3 class="feature-title mt-0">Igreja e Grande Comissão</h3><p class="mt-2 text-small text-neutral-600">Autonomia da igreja local, cooperação batista e urgência missionária.</p></li>
        </ul>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="/o-seminario/declaracao-de-fe" class="btn-secondary">Ler a Declaração de Fé completa</a>
            <a href="https://cbn.org.br/downloads/" target="_blank" rel="noopener noreferrer" class="btn-outline">
                Documentos oficiais da CBN ↗<span class="sr-only"> (abre em nova aba)</span>
            </a>
        </div>
    </div>
</section>

<!-- 6. Resumo da Diretoria -->
<section class="section" id="diretoria">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Diretoria e liderança</p>
            <h2 class="mt-2">Quem conduz o seminário</h2>
        </div>
        <div class="grid gap-6 md:grid-cols-2">
            <article class="feature flex items-start gap-4">
                <span class="avatar h-14 w-14 shrink-0 text-body" aria-hidden="true">LA</span>
                <div class="min-w-0">
                    <h3 class="text-h4">Pr. Lucas Meireles de Assis</h3>
                    <p class="text-small font-semibold text-accent-600">Diretor da sede · 2026–2028</p>
                    <p class="mt-2 text-small text-neutral-600">Pastor da Igreja Batista do Deus Triúno (IBDT) em Goiânia e professor do seminário.</p>
                </div>
            </article>
            <article class="feature flex items-start gap-4">
                <span class="avatar h-14 w-14 shrink-0 text-body" aria-hidden="true">DS</span>
                <div class="min-w-0">
                    <h3 class="text-h4">Pr. Delano de Jesus Silva Santos</h3>
                    <p class="text-small font-semibold text-accent-600">Coordenador pedagógico</p>
                    <p class="mt-2 text-small text-neutral-600">Doutor e Mestre em Ciência da Religião (PPCIR/UFJF) e Bacharel em Teologia.</p>
                </div>
            </article>
        </div>
        <p class="mt-6 text-small text-neutral-600">
            O seminário é administrado pelo CONAD, eleito pela CBN-GO.
            <a href="/o-seminario/diretoria" class="font-semibold">Ver diretoria completa e CONAD →</a>
        </p>
    </div>
</section>

<!-- 7. Unidades -->
<section class="section-alt" id="unidades">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Unidades</p>
            <h2 class="mt-2">Onde estamos em Goiás</h2>
        </div>
        <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($units ?? [] as $unit)
            <li class="feature flex flex-col justify-between">
                <div>
                    <span class="badge-unidade">{{ $unit['tipo'] === 'sede' ? 'Sede' : 'Extensão' }}</span>
                    <h3 class="feature-title">{{ $unit['nome'] }}</h3>
                    <p class="mt-2 text-small text-neutral-600">
                        {{ $unit['endereco'] }}, {{ $unit['bairro'] }} · {{ $unit['cidade'] }}/{{ $unit['uf'] }} · CEP {{ $unit['cep'] }}
                    </p>
                    <p class="mt-2 text-small font-semibold text-primary-800">
                        @if(($unit['tipo'] ?? '') === 'sede')
                            Bacharel Livre em Teologia
                        @else
                            Teologia Básica · 12 matérias em 2 anos
                        @endif
                    </p>
                    @if(!empty($unit['horario_formatado']))
                    <p class="mt-2 text-small font-medium text-primary-800">{{ $unit['horario_formatado'] }}</p>
                    @else
                    <p class="mt-2"><span class="tag-confirmar">horários a confirmar</span></p>
                    @endif
                </div>
                <div class="mt-4">
                    @if(($unit['tipo'] ?? '') === 'sede')
                    <a href="/matriculas?unidade={{ $unit['slug'] }}#inscricao" class="btn-outline btn-sm">Inscreva-se neste polo</a>
                    @else
                    <a href="/o-seminario/unidades#unidade-{{ $unit['slug'] }}" class="btn-outline btn-sm">Ver contato da extensão</a>
                    @endif
                </div>
            </li>
            @endforeach
        </ul>
        <p class="mt-6">
            <a href="/o-seminario/unidades" class="btn-secondary">Ver detalhes de todas as unidades</a>
        </p>
    </div>
</section>

<!-- 8. CTA final -->
<section class="section-dark">
    <div class="container flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
        <h2 class="text-white">Venha estudar teologia conosco</h2>
        <div class="flex flex-wrap gap-3">
            <a href="/cursos" class="btn-primary btn-lg">Ver cursos</a>
            <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="btn-outline-inverse btn-lg">
                Falar com a secretaria<span class="sr-only"> (abre em nova aba)</span>
            </a>
        </div>
    </div>
</section>
@endsection
