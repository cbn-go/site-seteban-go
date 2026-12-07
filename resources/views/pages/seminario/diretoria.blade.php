@extends('layouts.app')

@section('content')
@php
    $sections = $doc['sections'] ?? [];
@endphp

<section class="bg-primary-900 py-12 text-white md:py-16">
    <div class="container">
        @include('partials.breadcrumb', ['items' => [
            ['label' => 'Início', 'href' => '/'],
            ['label' => 'O Seminário', 'href' => '/o-seminario'],
            ['label' => 'Diretoria e liderança'],
        ]])
        <h1 class="mt-3 text-white">Diretoria e liderança</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            Diretor da sede, coordenação pedagógica, diretores das extensões e o CONAD — Conselho de Administração dos Seminários Teológicos Batistas de Goiás.
        </p>
    </div>
</section>

<!-- Sede e coordenação -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Sede — Goiânia e Aparecida de Goiânia</p>
            <h2 class="mt-2">Diretoria e coordenação pedagógica</h2>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <article class="feature flex flex-col gap-5 sm:flex-row">
                <span class="avatar h-16 w-16 shrink-0 text-h4" aria-hidden="true">LA</span>
                <div class="min-w-0 space-y-2">
                    <h3 class="text-h4">Pr. Lucas Meireles de Assis</h3>
                    <p class="text-small font-semibold text-accent-600">Diretor da sede · Mandato 20/06/2026 a 20/06/2028 (Ata nº 23 do CONAD)</p>
                    <p class="text-small text-neutral-600">
                        Pastor da Igreja Batista do Deus Triúno (IBDT), em Goiânia, e diretor do SETEBAN-GO, onde também leciona. Une formação teológica e experiência em gestão e liderança à formação de líderes fundamentados nas Escrituras para as igrejas batistas nacionais.
                    </p>
                    <p class="text-small text-neutral-600">
                        <strong class="text-primary-900">Formação:</strong> Bacharel em Teologia (Seminário Teológico Batista Nacional); Bacharel em Biomedicina (UFG); Especialista em Gestão em Saúde (Hospital Israelita Albert Einstein); MBA em Gestão Empresarial, Inovação e Estratégia Competitiva (IPOG); Especialista em Imunologia Clínica (Faculdade Unyleya).
                    </p>
                </div>
            </article>

            <article class="feature flex flex-col gap-5 sm:flex-row">
                <span class="avatar h-16 w-16 shrink-0 text-h4" aria-hidden="true">DS</span>
                <div class="min-w-0 space-y-2">
                    <h3 class="text-h4">Pr. Delano de Jesus Silva Santos</h3>
                    <p class="text-small font-semibold text-accent-600">Coordenador pedagógico</p>
                    <p class="text-small text-neutral-600">
                        <strong class="text-primary-900">Formação:</strong> Doutor e Mestre em Ciência da Religião (PPCIR/UFJF); Bacharel em Teologia (UniAcademia Centro Universitário, Juiz de Fora-MG); Licenciatura em Filosofia (UFJF) e em História (Centro Universitário Claretiano); Especialização em Ciência da Religião (PPCIR/UFJF).
                    </p>
                </div>
            </article>
        </div>

        <p class="mt-6 text-small text-neutral-600">
            As extensões <strong>Renovo</strong> e <strong>Filadélfia</strong>, em Goiânia, são vinculadas à diretoria da sede.
        </p>
    </div>
</section>

<!-- Extensões e CONAD (diretoria.md) -->
<section class="section-alt">
    <div class="container grid gap-10 lg:grid-cols-2">
        <div class="space-y-4 [&_p]:text-body [&_p]:text-neutral-600 [&_th]:p-3 [&_td]:p-3">
            <p class="eyebrow">Extensões em Goiás</p>
            <h2 class="mt-2">Diretores das extensões (2026–2028)</h2>
            {!! $sections['extensoes']['html'] ?? '' !!}
        </div>

        <div class="space-y-4 [&_p]:text-body [&_p]:text-neutral-600 [&_th]:p-3 [&_td]:p-3">
            <p class="eyebrow">Governança · CBN-GO</p>
            <h2 class="mt-2">CONAD — Conselho de Administração</h2>
            {!! $sections['conad-conselho-de-administracao']['html'] ?? '' !!}
        </div>
    </div>
</section>

<!-- Corpo docente e contato -->
<section class="section">
    <div class="container grid gap-8 lg:grid-cols-2">
        <div class="feature">
            <p class="eyebrow">Professores</p>
            <h2 class="mt-2 text-h3">Corpo docente</h2>
            <div class="mt-3 text-body text-neutral-600">
                {!! $sections['corpo-docente']['html'] ?? '' !!}
            </div>
        </div>
        <div class="feature">
            <p class="eyebrow">Secretaria acadêmica</p>
            <h2 class="mt-2 text-h3">Fale com a liderança</h2>
            <div class="mt-3 text-small text-neutral-600 [&_ul]:mt-3 [&_ul]:space-y-2 [&_ul]:list-disc [&_ul]:pl-5">
                {!! $sections['fale-com-a-lideranca']['html'] ?? '' !!}
            </div>
        </div>
    </div>
</section>
@endsection
