@extends('layouts.app')

@section('content')
@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
    $whatsappDisplay = (string) ($site['contato']['telefone_exibicao'] ?? '(62) 98163-1570');
    $cnpj = (string) ($site['cnpj'] ?? '86.919.412/0001-45');
    $admissionsTerm = (string) ($app['admissions_term'] ?? '2027.1');
    $totalUnits = count($units ?? []);
    $totalDisciplinas = (int) ($featuredCourse['total_disciplinas'] ?? 36);
@endphp

<h1 class="sr-only">SETEBAN-GO — Seminário Teológico Batista Nacional de Goiás</h1>

<!-- 1. Carrossel institucional (WAI-ARIA APG) -->
<section class="carousel brand-pattern" data-carousel aria-roledescription="carrossel" aria-label="Avisos e destaques do SETEBAN-GO">
    <div class="carousel-track" aria-live="off">
        <div class="carousel-slide is-active" role="group" aria-roledescription="slide" aria-label="1 de 3: Teologia ao seu alcance">
            <div class="carousel-bg bg-gradient-to-br from-primary-950 via-primary-900 to-primary-800" aria-hidden="true"></div>
            <div class="carousel-content">
                <span class="carousel-tag">Inscrições abertas · {{ $admissionsTerm }}</span>
                <h2 class="carousel-title">{{ $site['slogan'] ?? 'Teologia ao seu alcance' }}</h2>
                <p class="mx-auto mt-5 max-w-2xl text-body-lg text-primary-100">
                    Bacharel Livre em Teologia na sede, com aulas presenciais à noite em Goiânia.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="/matriculas#inscricao" class="btn-primary btn-lg">Quero me inscrever</a>
                    <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="btn-outline-inverse btn-lg">
                        Falar no WhatsApp<span class="sr-only"> (abre em nova aba)</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="carousel-slide" role="group" aria-roledescription="slide" aria-label="2 de 3: Nova grade curricular" aria-hidden="true" inert>
            <div class="carousel-bg bg-gradient-to-br from-primary-900 via-primary-950 to-primary-800" aria-hidden="true"></div>
            <div class="carousel-content">
                <span class="carousel-tag">Bacharel Livre em Teologia</span>
                <h2 class="carousel-title">{{ $totalDisciplinas }} disciplinas e Projeto Final</h2>
                <p class="mx-auto mt-5 max-w-2xl text-body-lg text-primary-100">
                    Bíblia, teologia sistemática, história do cristianismo, hermenêutica, homilética e práticas pastorais na identidade batista nacional.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="/cursos/bacharel-livre-em-teologia#grade" class="btn-primary btn-lg">Ver grade curricular</a>
                    <a href="/cursos" class="btn-outline-inverse btn-lg">Conheça o curso</a>
                </div>
            </div>
        </div>

        <div class="carousel-slide" role="group" aria-roledescription="slide" aria-label="3 de 3: Tradição desde 1982" aria-hidden="true" inert>
            <div class="carousel-bg bg-gradient-to-br from-primary-950 via-primary-800 to-primary-900" aria-hidden="true"></div>
            <div class="carousel-content">
                <span class="carousel-tag">Desde 1982 · CBN-GO</span>
                <h2 class="carousel-title">Formando obreiros em Goiás há mais de 40 anos</h2>
                <p class="mx-auto mt-5 max-w-2xl text-body-lg text-primary-100">
                    {{ ucfirst(\Seteban\Content\ContentFormat::countWord(count($units))) }} {{ count($units) === 1 ? 'unidade' : 'unidades' }} no estado para preparar pastores, missionários e líderes sem afastá-los da igreja local.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="/o-seminario/historia" class="btn-primary btn-lg">Nossa história</a>
                    <a href="/o-seminario/unidades" class="btn-outline-inverse btn-lg">Ver unidades</a>
                </div>
            </div>
        </div>
    </div>

    <div class="carousel-controls">
        <button type="button" class="carousel-btn max-[359px]:hidden" data-carousel-prev aria-label="Slide anterior">
            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
        </button>
        <div class="flex items-center" role="group" aria-label="Escolher destaque">
            <button type="button" class="carousel-dot" data-carousel-dot aria-current="true" aria-label="Destaque 1: Inscrições abertas"></button>
            <button type="button" class="carousel-dot" data-carousel-dot aria-current="false" aria-label="Destaque 2: Grade curricular"></button>
            <button type="button" class="carousel-dot" data-carousel-dot aria-current="false" aria-label="Destaque 3: Tradição desde 1982"></button>
        </div>
        <button type="button" class="carousel-btn max-[359px]:hidden" data-carousel-next aria-label="Próximo slide">
            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>
        </button>
        <button type="button" class="carousel-btn" data-carousel-pause aria-label="Pausar troca automática">
            <svg data-icon-pause aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M7 5h3v14H7zM14 5h3v14h-3z"/></svg>
            <svg data-icon-play aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" hidden><path d="M8 5v14l11-7z"/></svg>
        </button>
    </div>
</section>

<!-- 2. KPIs presos ao banner -->
<section class="relative z-20 -mt-14" aria-label="O SETEBAN-GO em números">
    <div class="container">
        <dl class="kpi-bar">
            <div class="kpi"><dt class="kpi-label">Fundado em</dt><dd class="kpi-value">1982</dd></div>
            <div class="kpi"><dt class="kpi-label">Unidades em Goiás</dt><dd class="kpi-value">{{ $totalUnits }}</dd></div>
            <div class="kpi"><dt class="kpi-label">Disciplinas + Projeto Final</dt><dd class="kpi-value">{{ $totalDisciplinas }}</dd></div>
            <div class="kpi"><dt class="kpi-label">Mantenedora</dt><dd class="kpi-value">CBN-GO</dd></div>
        </dl>
    </div>
</section>

<!-- 3. Sobre o Seminário -->
<section class="section">
    <div class="container grid items-center gap-10 lg:grid-cols-12">
        <div class="lg:col-span-6">
            <p class="eyebrow">Sobre o SETEBAN-GO</p>
            <h2 class="mt-2">Mais de 40 anos formando obreiros em Goiás</h2>
            <p class="prose-seteban mt-4 text-neutral-600">
                Fundado em agosto de 1982 junto com a Convenção Batista Nacional em Goiás, o SETEBAN-GO existe para preparar aqui mesmo pastores, missionários e líderes fundamentados nas Escrituras e cheios do Espírito Santo.
            </p>
            <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                <li class="flex items-start gap-2"><span class="font-bold text-accent-600" aria-hidden="true">✓</span><span>Mantido pela CBN-GO</span></li>
                <li class="flex items-start gap-2"><span class="font-bold text-accent-600" aria-hidden="true">✓</span><span>Declaração de Fé da CBN</span></li>
                <li class="flex items-start gap-2"><span class="font-bold text-accent-600" aria-hidden="true">✓</span><span>{{ $totalUnits }} unidades no estado</span></li>
                <li class="flex items-start gap-2"><span class="font-bold text-accent-600" aria-hidden="true">✓</span><span>Aulas à noite ou no fim de semana</span></li>
            </ul>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="/o-seminario" class="btn-secondary">Conheça o seminário</a>
                <a href="/o-seminario/historia" class="btn-outline">Nossa história</a>
            </div>
        </div>

        <div class="lg:col-span-6">
            <div class="rounded-card bg-primary-900 p-8 text-white shadow-card-hover brand-pattern md:p-10">
                <p class="eyebrow text-accent-300">Lema institucional · 2 Timóteo 2.2</p>
                <blockquote class="mt-4 text-h3 font-bold leading-snug text-white">
                    “E o que de minha parte ouviste através de muitas testemunhas, isso mesmo transmite a homens fiéis e também idôneos para instruir a outros.”
                </blockquote>
                <p class="mt-6 border-t border-primary-700 pt-5 text-small text-primary-200">
                    Governado pelo CONAD (Conselho de Administração dos Seminários Teológicos Batistas de Goiás) em alinhamento integral com a confissão de fé batista nacional.
                </p>
                <div class="mt-6">
                    <a href="/o-seminario/declaracao-de-fe" class="btn-outline-inverse btn-sm">Ler a Declaração de Fé</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. Formação e Curso em destaque -->
<section class="section-alt">
    <div class="container grid gap-10 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <p class="eyebrow">Formação teológica</p>
            <h2 class="mt-2">Uma formação que une estudo, fé e ministério</h2>
            @if(!empty($featuredCourse))
            <article class="card-curso mt-6">
                <div class="card-curso-badges">
                    <span class="badge-presencial">{{ $featuredCourse['modalidade'] }}</span>
                    <span class="badge-aberta">Inscrições abertas</span>
                </div>
                <h3 class="card-curso-title">{{ $featuredCourse['nome'] }}</h3>
                <p class="card-curso-meta">{{ $featuredCourse['total_disciplinas'] }} disciplinas + Projeto Final · Sede — Goiânia</p>
                @php
                    $extensionNames = array_values(array_map(
                        static fn (array $unit): string => trim((string) preg_replace(['/^\s*Extens(ão|ao)\s+/iu', '/\s*[—–-].*$/u'], '', (string) ($unit['nome'] ?? ''))),
                        array_filter($units ?? [], static fn (array $unit): bool => ($unit['tipo'] ?? '') !== 'sede'),
                    ));
                @endphp
                @if($extensionNames !== [])
                <p class="mt-2 text-small text-neutral-600">Nas extensões {{ \Seteban\Content\ContentFormat::joinList($extensionNames) }}, o SETEBAN-GO oferece Teologia Básica: 12 matérias em 2 anos.</p>
                @endif
                <p class="text-small text-neutral-600">{{ $featuredCourse['objetivo'] }}</p>
                <div class="card-curso-actions">
                    <a href="/cursos/{{ $featuredCourse['slug'] }}" class="btn-secondary btn-sm">Ver grade e horários</a>
                    <a href="/matriculas?curso={{ $featuredCourse['slug'] }}#inscricao" class="btn-primary btn-sm">Inscreva-se</a>
                </div>
            </article>
            @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
            <article class="feature flex flex-col justify-between border-t-4 border-t-primary-900">
                <div>
                    <p class="eyebrow">01 · Palavra</p>
                    <h3 class="feature-title">Base bíblica e teológica</h3>
                    <p class="mt-2 text-small text-neutral-600">Antigo e Novo Testamento, exegese, hermenêutica, teologia sistemática e história do cristianismo.</p>
                </div>
                <a href="/cursos/bacharel-livre-em-teologia#grade" class="link-action mt-4 text-small">Ver disciplinas<span class="sr-only"> de base bíblica</span>&nbsp;→</a>
            </article>
            <article class="feature flex flex-col justify-between border-t-4 border-t-accent-500">
                <div>
                    <p class="eyebrow">02 · Espírito</p>
                    <h3 class="feature-title">Vida no Espírito</h3>
                    <p class="mt-2 text-small text-neutral-600">Formação espiritual e pneumatologia batista renovada, aliando solidez doutrinária e devoção.</p>
                </div>
                <a href="/o-seminario/declaracao-de-fe" class="link-action mt-4 text-small">Declaração de Fé<span class="sr-only"> do SETEBAN-GO</span>&nbsp;→</a>
            </article>
            <article class="feature flex flex-col justify-between border-t-4 border-t-primary-900">
                <div>
                    <p class="eyebrow">03 · Ministério</p>
                    <h3 class="feature-title">Pregação e liderança</h3>
                    <p class="mt-2 text-small text-neutral-600">Homilética, aconselhamento familiar, didática, liderança cristã, capelania e práticas pastorais.</p>
                </div>
                <a href="/cursos/bacharel-livre-em-teologia" class="link-action mt-4 text-small">Detalhes do curso<span class="sr-only"> Bacharel Livre</span>&nbsp;→</a>
            </article>
            <article class="feature flex flex-col justify-between border-t-4 border-t-accent-500">
                <div>
                    <p class="eyebrow">04 · Missão</p>
                    <h3 class="feature-title">Serviço à igreja local</h3>
                    <p class="mt-2 text-small text-neutral-600">Evangelização, discipulado, missão urbana e plantação de igrejas em Goiás e até aos confins da terra.</p>
                </div>
                <a href="/o-seminario#missao" class="link-action mt-4 text-small">Nossa missão<span class="sr-only"> institucional</span>&nbsp;→</a>
            </article>
        </div>
    </div>
</section>

<!-- 5. Unidades em Goiás -->
<section class="section">
    <div class="container grid gap-10 lg:grid-cols-12 lg:items-start">
        <div class="lg:col-span-5">
            <p class="eyebrow">Onde estudar</p>
            <h2 class="mt-2">Uma unidade perto da sua igreja</h2>
            <p class="mt-4 text-neutral-600">
                @php $extensionCount = max(0, count($units ?? []) - 1); @endphp
                O SETEBAN-GO mantém a sede{{ $extensionCount > 0 ? ' e ' . \Seteban\Content\ContentFormat::countWord($extensionCount) . ($extensionCount === 1 ? ' extensão' : ' extensões') : '' }} em Goiânia, com turmas pensadas para quem trabalha e serve na igreja local.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="/o-seminario/unidades" class="btn-secondary">Ver endereços e contatos</a>
                <a href="/matriculas#inscricao" class="btn-outline">Escolher unidade</a>
            </div>
        </div>
        <ul class="divide-y divide-neutral-200 rounded-card border border-neutral-200 bg-white shadow-card lg:col-span-7">
            @foreach($units ?? [] as $unit)
            <li>
                <a href="/o-seminario/unidades#unidade-{{ $unit['slug'] }}" class="flex items-center justify-between gap-4 p-4 text-primary-900 no-underline transition-colors hover:bg-primary-50">
                    <div class="min-w-0">
                        <span class="block font-bold">{{ $unit['nome'] }}</span>
                        <span class="mt-0.5 block text-small text-neutral-600">
                            @if(!empty($unit['horario_formatado']))
                                {{ $unit['horario_formatado'] }}
                            @else
                                {{ $unit['cidade'] }}/{{ $unit['uf'] }} · Horário a confirmar com a secretaria
                            @endif
                        </span>
                    </div>
                    <span class="shrink-0 font-bold text-accent-600" aria-hidden="true">→</span>
                </a>
            </li>
            @endforeach
        </ul>
    </div>
</section>

<!-- Do blog (#36): destaques do painel ou as mais recentes; some quando não há postagens -->
@if(!empty($homePosts))
<section class="section" aria-labelledby="do-blog">
    <div class="container">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Blog e agenda</p>
                <h2 id="do-blog" class="mt-2">Do blog</h2>
            </div>
            <a href="/blog" class="link-action">Ver todas as postagens&nbsp;→</a>
        </div>
        <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($homePosts as $post)
                <li>@include('partials.post-card', ['post' => $post, 'headingLevel' => 3])</li>
            @endforeach
        </ul>
    </div>
</section>
@endif

<!-- 6. Perguntas frequentes -->
<section class="section-alt" id="faq">
    <div class="container grid gap-10 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <p class="eyebrow">Dúvidas</p>
            <h2 class="mt-2">Perguntas frequentes</h2>
            <p class="mt-4 text-neutral-600">Ainda com dúvida? A secretaria acadêmica responde pelo WhatsApp.</p>
            <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="btn-whatsapp mt-6">
                Falar com a secretaria<span class="sr-only"> pelo WhatsApp (abre em nova aba)</span>
            </a>
        </div>
        <div class="space-y-3 lg:col-span-7">
            <details class="faq-item" open>
                <summary>Preciso ser pastor ou vocacionado ao ministério para estudar?<span class="faq-icon"><svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg></span></summary>
                <p class="faq-answer">Não. O seminário forma vocacionados ao pastorado, missões e capelania, e também recebe líderes e membros que desejam se preparar para servir a Deus e à igreja local.</p>
            </details>
            <details class="faq-item">
                <summary>Quais são os dias e horários das aulas?<span class="faq-icon"><svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg></span></summary>
                <div class="faq-answer">
                    <ul class="space-y-1">
                        @foreach($units as $unit)
                        <li><strong>{{ $unit['nome'] }}:</strong> {{ $unit['horario_formatado'] ?: \Seteban\Content\ContentFormat::NO_SCHEDULE_MESSAGE }}</li>
                        @endforeach
                    </ul>
                </div>
            </details>
            <details class="faq-item">
                <summary>Onde ficam as unidades?<span class="faq-icon"><svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg></span></summary>
                <div class="faq-answer">
                    <ul class="space-y-1">
                        @foreach($units as $unit)
                        <li><strong>{{ $unit['nome'] }}:</strong> {{ $unit['endereco'] }}{{ !empty($unit['bairro']) ? ', ' . $unit['bairro'] : '' }} · {{ $unit['cidade'] }}/{{ $unit['uf'] }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-2"><a href="/o-seminario/unidades">Ver endereços completos</a>.</p>
                </div>
            </details>
            <details class="faq-item">
                <summary>Qual é a natureza do curso Bacharel Livre em Teologia?<span class="faq-icon"><svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg></span></summary>
                <p class="faq-answer">O Bacharel Livre em Teologia é um curso livre de formação teológica e ministerial, mantido pela CBN-GO e alinhado integralmente à Declaração de Fé dos Batistas Nacionais.</p>
            </details>
            <details class="faq-item">
                <summary>Quanto custa e como funciona o pagamento?<span class="faq-icon"><svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg></span></summary>
                <div class="faq-answer">
                    @php
                        $featuredUnitSlugs = $featuredCourse['unidades'] ?? [];
                        $featuredUnits = array_values(array_filter($units ?? [], static fn (array $unit): bool => in_array((string) ($unit['slug'] ?? ''), $featuredUnitSlugs, true)));
                    @endphp
                    @include('partials.investimento', ['investmentCourse' => $featuredCourse, 'investmentUnits' => $featuredUnits])
                    <p class="mt-2">Taxas e inscrições são pagas por PIX (CNPJ {{ $cnpj }}).</p>
                </div>
            </details>
            <details class="faq-item">
                <summary>Como faço minha pré-inscrição?<span class="faq-icon"><svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg></span></summary>
                <p class="faq-answer">Acesse a página de <a href="/matriculas#inscricao">pré-inscrição online</a> ou fale com a secretaria pelo WhatsApp {{ $whatsappDisplay }}. Nossa equipe orienta sobre documentos e a unidade mais próxima.</p>
            </details>
        </div>
    </div>
</section>

<!-- 7. Chamada final -->
<section class="brand-pattern relative overflow-hidden bg-primary-900 py-16 text-white">
    <div class="container relative flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-white">Pronto para começar?</h2>
            <p class="mt-2 max-w-xl text-primary-200">Faça sua pré-inscrição online. A secretaria acadêmica entra em contato pelo WhatsApp para orientar os próximos passos.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="/matriculas#inscricao" class="btn-primary btn-lg">Inscreva-se</a>
            <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="btn-outline-inverse btn-lg">
                Falar no WhatsApp<span class="sr-only"> (abre em nova aba)</span>
            </a>
        </div>
    </div>
</section>
@endsection
