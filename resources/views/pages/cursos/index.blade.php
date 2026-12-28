@extends('layouts.app')

@section('content')
@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
    $selected = $selectedModality ?? '';
    $filterOptions = [
        ['slug' => '', 'label' => 'Todas'],
        ['slug' => 'presencial', 'label' => 'Presencial'],
        ['slug' => 'ead', 'label' => 'EAD'],
    ];
    $extensionNames = array_values(array_map(
        static fn (array $unit): string => trim((string) preg_replace(['/^\s*Extens(ão|ao)\s+/iu', '/\s*[—–-].*$/u'], '', (string) ($unit['nome'] ?? ''))),
        array_filter($units ?? [], static fn (array $unit): bool => ($unit['tipo'] ?? '') !== 'sede'),
    ));
    $extensionList = \Seteban\Content\ContentFormat::joinList($extensionNames);
    $catalogIntro = 'Teologia ao seu alcance: Bacharel Livre na sede, à noite';
    if ($extensionNames !== []) {
        $catalogIntro .= ', e Teologia Básica nas extensões ' . $extensionList;
    }
    $catalogIntro .= '.';
    $emptyCatalogNote = 'No momento, o SETEBAN-GO oferece o Bacharel Livre em Teologia na modalidade Presencial na sede, em Goiânia.';
    if ($extensionNames !== []) {
        $emptyCatalogNote .= ' Nas extensões ' . $extensionList . ', o curso é Teologia Básica: 12 matérias em 2 anos.';
    }
@endphp

<section class="bg-primary-900 py-12 text-white md:py-16">
    <div class="container">
        @include('partials.breadcrumb', ['items' => [['label' => 'Início', 'href' => '/'], ['label' => 'Cursos']]])
        <h1 class="mt-3 text-white">Cursos de Teologia</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            {{ $catalogIntro }}
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <!-- Filtro por modalidade -->
        <nav aria-label="Filtrar cursos por modalidade" class="mb-8 flex flex-wrap items-center gap-2">
            <span class="mr-2 text-small font-semibold text-neutral-600">Modalidade:</span>
            @foreach($filterOptions as $opt)
                @php
                    $isSelected = ($opt['slug'] === '' && ($selected === '' || $selected === 'todas'))
                        || ($opt['slug'] !== '' && $selected === $opt['slug']);
                    $href = $opt['slug'] === '' ? '/cursos' : '/cursos?modalidade=' . $opt['slug'];
                @endphp
                <a href="{{ $href }}"
                   class="{{ $isSelected ? 'btn-secondary btn-sm' : 'btn-outline btn-sm' }}"
                   @if($isSelected) aria-current="page" @endif>{{ $opt['label'] }}</a>
            @endforeach
        </nav>

        <div class="grid gap-8 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                @if(!empty($courses))
                    @foreach($courses as $course)
                    @php
                        $courseHasPage = \Seteban\Content\CourseOffer::hasPage($course);
                        $courseModalities = \Seteban\Content\CourseOffer::modalities($course);
                        $courseUnitSlugs = \Seteban\Content\CourseOffer::unitSlugs($course);
                        $courseSubjectCount = \Seteban\Content\CourseOffer::catalogSubjectCount($course);
                    @endphp
                    <article class="card-curso">
                        <div class="card-curso-badges">
                            @foreach($courseModalities as $modalityLabel)
                            <span class="badge-presencial">{{ $modalityLabel }}</span>
                            @endforeach
                            <span class="badge-aberta">Inscrições abertas</span>
                        </div>
                        <h2 class="card-curso-title md:text-h2">{{ $course['nome'] }}</h2>
                        @if($courseHasPage)
                        <p class="card-curso-meta">
                            {{ $course['total_disciplinas'] }} disciplinas + Projeto Final ·
                            @if(!empty($course['duracao']))
                                {{ $course['duracao'] }}
                            @else
                                Duração <span class="tag-confirmar">a confirmar</span>
                            @endif
                        </p>
                        @else
                        <p class="card-curso-meta">
                            {{ $courseSubjectCount }} matérias em {{ !empty($course['duracao']) ? $course['duracao'] : '2 anos' }}
                        </p>
                        @endif
                        <p class="text-body text-neutral-600">{{ $course['objetivo'] }}</p>
                        <ul class="grid gap-2 text-small sm:grid-cols-2">
                            @foreach($units as $unit)
                                @if(in_array($unit['slug'], $courseUnitSlugs, true))
                                <li>✓ {{ $unit['nome'] }}: {{ $unit['horario_formatado'] ?: 'horário a confirmar' }}</li>
                                @endif
                            @endforeach
                            <li>✓ Alinhado à Declaração de Fé da CBN</li>
                            @if($courseHasPage && $extensionNames !== [])
                            <li>✓ Extensões {{ $extensionList }}: Teologia Básica, 12 matérias em 2 anos</li>
                            @endif
                        </ul>
                        <div class="card-curso-actions">
                            @if($courseHasPage)
                            <a href="/cursos/{{ $course['slug'] }}" class="btn-secondary">Ver grade e horários</a>
                            @else
                            <a href="/o-seminario/unidades" class="btn-secondary">Ver unidades</a>
                            @endif
                            <a href="/matriculas?curso={{ $course['slug'] }}#inscricao" class="btn-primary">Inscrever-se</a>
                        </div>
                    </article>
                    @endforeach
                @else
                    <div class="alert-info" role="status">
                        <div>
                            <p class="alert-title">Nenhuma turma encontrada nesta modalidade</p>
                            <p class="mt-1 text-small">
                                {{ $emptyCatalogNote }}
                            </p>
                            <p class="mt-4">
                                <a href="/cursos" class="btn-secondary btn-sm">Ver todos os cursos</a>
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <aside class="feature self-start" aria-labelledby="duvida-cursos">
                <h2 id="duvida-cursos" class="text-h4">Ficou com dúvida?</h2>
                <p class="mt-2 text-small text-neutral-600">
                    A secretaria acadêmica responde pelo WhatsApp: valores, documentos, carga horária e qual unidade fica mais perto de você.
                </p>
                <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="btn-whatsapp mt-4 w-full">
                    Falar no WhatsApp<span class="sr-only"> (abre em nova aba)</span>
                </a>
                <p class="mt-4 text-small">
                    <a href="/o-seminario/unidades" class="link-action">Ver endereços das unidades →</a>
                </p>
            </aside>
        </div>
    </div>
</section>
@endsection
