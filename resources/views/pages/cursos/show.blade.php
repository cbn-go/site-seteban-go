@extends('layouts.app')

@section('head')
<style>@media (max-width: 767px) { .btn-whatsapp-float { bottom: 5.5rem; } }</style>
@endsection

@section('content')
@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
    $totalDisc = (int) ($course['total_disciplinas'] ?? 36);
    $groups = $curriculum['groups'] ?? [];
    $isProvisional = (bool) ($curriculum['provisional_grouping'] ?? true);
@endphp

<!-- 1. Cabeçalho do curso -->
<section class="bg-primary-900 py-12 text-white md:py-16">
    <div class="container">
        @include('partials.breadcrumb', ['items' => [
            ['label' => 'Início', 'href' => '/'],
            ['label' => 'Cursos', 'href' => '/cursos'],
            ['label' => $course['nome']],
        ]])
        <div class="mt-4 flex flex-wrap gap-2">
            <span class="badge-presencial">{{ $course['modalidade'] }}</span>
            <span class="badge-aberta">Inscrições abertas</span>
        </div>
        <h1 class="mt-3 text-white">{{ $course['nome'] }}</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            Formação bíblica, teológica e ministerial completa, com {{ $totalDisc }} disciplinas e Projeto Final.
        </p>
        <div class="mt-6 hidden flex-wrap gap-3 md:flex">
            <a href="/matriculas?curso={{ $course['slug'] }}#inscricao" class="btn-primary btn-lg">Inscreva-se</a>
            <a href="#grade" class="btn-outline-inverse btn-lg">Ver grade curricular</a>
        </div>
    </div>
</section>

<!-- 2. Resumo rápido -->
<section class="border-b border-neutral-200 bg-white" aria-label="Resumo do curso">
    <dl class="container grid grid-cols-2 gap-6 py-6 md:grid-cols-4">
        <div>
            <dt class="text-small font-medium text-neutral-600">Disciplinas</dt>
            <dd class="mt-1 text-h4 text-primary-900">{{ $totalDisc }} + Projeto Final</dd>
        </div>
        <div>
            <dt class="text-small font-medium text-neutral-600">Modalidade</dt>
            <dd class="mt-1 text-h4 text-primary-900">{{ $course['modalidade'] }}</dd>
        </div>
        <div>
            <dt class="text-small font-medium text-neutral-600">Duração / Carga horária</dt>
            <dd class="mt-1 text-h4 text-primary-900">
                @if(!empty($course['duracao']))
                    {{ $course['duracao'] }}
                @else
                    <span class="tag-confirmar">A confirmar</span>
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-small font-medium text-neutral-600">Investimento</dt>
            @php
                $investment = is_array($course['investimento'] ?? null) ? $course['investimento'] : null;
                $generalPrices = $investment['geral'] ?? [];
                $unitPrices = $investment['por_unidade'] ?? [];
                $unitNames = [];
                foreach ($courseUnits as $courseUnit) {
                    $unitNames[$courseUnit['slug']] = $courseUnit['nome'];
                }
            @endphp
            @if($investment !== null && ($generalPrices !== [] || $unitPrices !== []))
            <dd class="mt-1 text-body text-primary-900">
                @if($generalPrices !== [])
                <ul class="space-y-1">
                    @foreach($generalPrices as $price)
                    <li>
                        <span class="font-semibold">{{ $price['descricao'] }}:</span> {{ $price['valor'] }}@if(!empty($price['parcelas'])) em {{ $price['parcelas'] }}x @endif
                        @if(!empty($price['observacao']))<span class="block text-small text-neutral-600">{{ $price['observacao'] }}</span>@endif
                    </li>
                    @endforeach
                </ul>
                @endif
                @if($unitPrices !== [])
                <details class="mt-2 text-small">
                    <summary class="cursor-pointer font-semibold text-primary-800">Valores diferentes por unidade</summary>
                    @foreach($unitPrices as $unitSlug => $prices)
                    <p class="mt-2 font-semibold">{{ $unitNames[$unitSlug] ?? $unitSlug }}</p>
                    <ul class="space-y-1">
                        @foreach($prices as $price)
                        <li>{{ $price['descricao'] }}: {{ $price['valor'] }}@if(!empty($price['parcelas'])) em {{ $price['parcelas'] }}x @endif @if(!empty($price['observacao']))<span class="text-neutral-600">({{ $price['observacao'] }})</span>@endif</li>
                        @endforeach
                    </ul>
                    @endforeach
                </details>
                @endif
            </dd>
            @else
            <dd class="mt-1 text-h4 text-primary-900">
                <span class="tag-confirmar">Consulte a secretaria</span>
            </dd>
            @endif
        </div>
    </dl>
</section>

<!-- 3. Visão geral e objetivo ministerial -->
<section class="section">
    <div class="container grid gap-10 lg:grid-cols-2">
        <div>
            <p class="eyebrow">Visão geral</p>
            <h2 class="mt-2">Teologia sólida, vivida no Espírito</h2>
            <p class="prose-seteban mt-4 text-neutral-600">
                O {{ $course['nome'] }} é o curso de formação teológica e ministerial do SETEBAN-GO. São <strong>{{ $totalDisc }} disciplinas e um Projeto Final</strong> que percorrem Antigo e Novo Testamento, teologia sistemática, história do cristianismo, hermenêutica, homilética e práticas pastorais, a partir da identidade batista nacional.
            </p>
        </div>
        <div>
            <p class="eyebrow">Objetivo ministerial</p>
            <h2 class="mt-2">Formar obreiros para a igreja local</h2>
            <p class="prose-seteban mt-4 text-neutral-600">{{ $course['objetivo'] }}</p>
        </div>
    </div>
</section>

<!-- 4. Público-alvo -->
<section class="section-alt">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Para quem é</p>
            <h2 class="mt-2">Um curso para quem serve</h2>
        </div>
        <ul class="grid gap-6 md:grid-cols-3">
            @foreach($course['publico'] ?? [] as $idx => $item)
            <li class="feature">
                <p class="eyebrow">Perfil 0{{ $idx + 1 }}</p>
                <p class="mt-2 text-body font-medium text-primary-900">{{ $item }}</p>
            </li>
            @endforeach
        </ul>
    </div>
</section>

<!-- 5. Onde e quando (tabela acessível) -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Onde e quando</p>
            <h2 class="mt-2">Unidades e horários de aula</h2>
        </div>
        <div class="overflow-x-auto rounded-card border border-neutral-200" tabindex="0" role="region" aria-label="Unidades e horários de aula (role para o lado em telas pequenas)">
            <table class="w-full min-w-[32rem] text-left text-small">
                <caption class="sr-only">Dias, horários de aula e cidade das unidades que ofertam o {{ $course['nome'] }}</caption>
                <thead class="bg-primary-50 text-primary-900">
                    <tr>
                        <th scope="col" class="p-3">Unidade</th>
                        <th scope="col" class="p-3">Cidade</th>
                        <th scope="col" class="p-3">Dias e horários</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 bg-white">
                    @foreach($courseUnits ?? [] as $unit)
                    <tr>
                        <th scope="row" class="p-3 font-semibold text-primary-900">
                            <a href="/o-seminario/unidades#unidade-{{ $unit['slug'] }}" class="text-primary-900 no-underline hover:underline">{{ $unit['nome'] }}</a>
                        </th>
                        <td class="p-3 text-neutral-600">{{ $unit['cidade'] }}/{{ $unit['uf'] }}</td>
                        <td class="p-3">
                            @if(!empty($unit['horario_formatado']))
                                {{ $unit['horario_formatado'] }}
                            @else
                                <span class="tag-confirmar">Horário a confirmar com a secretaria</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- 6. Grade curricular em accordions acessíveis -->
<section class="section-alt" id="grade">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Grade curricular oficial</p>
            <h2 class="mt-2">{{ $totalDisc }} disciplinas + Projeto Final</h2>
            @if($isProvisional)
            <div class="alert-info mt-4" role="note">
                <div>
                    <p class="alert-title">Ordem oficial das disciplinas</p>
                    <p class="mt-1 text-small">
                        A distribuição por semestre, carga horária por disciplina e ementas está em consolidação pela coordenação pedagógica. Abaixo estão todas as {{ $totalDisc }} disciplinas e o Projeto Final na ordem oficial do curso.
                    </p>
                </div>
            </div>
            @endif
        </div>

        <div class="space-y-4">
            @foreach($groups as $gIndex => $group)
            <details class="faq-item" @if($gIndex === 0) open @endif>
                <summary>
                    <span>{{ $group['title'] }} <span class="ml-2 text-small font-medium text-neutral-600">({{ count($group['items']) }} {{ count($group['items']) === 1 ? 'componente' : 'disciplinas' }})</span></span>
                    <span class="faq-icon">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                </summary>
                <div class="faq-answer">
                    <ol class="grid gap-3 pt-2 md:grid-cols-2">
                        @foreach($group['items'] as $disc)
                        <li class="flex items-start gap-3 rounded-btn border border-neutral-200 bg-neutral-50 p-3">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-900 text-caption font-bold text-white">{{ str_pad((string) $disc['ordem'], 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="min-w-0">
                                <p class="font-semibold text-primary-900">{{ $disc['nome'] }}</p>
                                @if(!empty($disc['carga_horaria']))
                                <p class="text-caption text-neutral-600">{{ $disc['carga_horaria'] }}h</p>
                                @endif
                                @if(!empty($disc['ementa']))
                                <p class="mt-1 text-small text-neutral-600">{{ $disc['ementa'] }}</p>
                                @endif
                            </div>
                        </li>
                        @endforeach
                    </ol>
                </div>
            </details>
            @endforeach
        </div>
    </div>
</section>

<!-- 7. CTA final -->
<section class="section-dark">
    <div class="container flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-white">Comece no próximo semestre</h2>
            <p class="mt-2 text-primary-200">Faça sua pré-inscrição online. A secretaria orienta sobre documentos, investimento e horários.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="/matriculas?curso={{ $course['slug'] }}#inscricao" class="btn-primary btn-lg">Inscreva-se</a>
            <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164, \Seteban\View\WhatsApp::aboutCourse($course['nome'])) }}" target="_blank" rel="noopener noreferrer" class="btn-outline-inverse btn-lg">
                Falar no WhatsApp<span class="sr-only"> (abre em nova aba)</span>
            </a>
        </div>
    </div>
</section>

<!-- CTA fixo no mobile -->
<div class="fixed inset-x-0 bottom-0 z-40 border-t border-neutral-200 bg-white p-3 shadow-card md:hidden">
    <a href="/matriculas?curso={{ $course['slug'] }}#inscricao" class="btn-primary w-full">Inscreva-se neste curso</a>
</div>
@endsection
