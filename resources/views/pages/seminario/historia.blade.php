@extends('layouts.app')

@section('content')
@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
    $sections = $doc['sections'] ?? [];
@endphp

<section class="bg-primary-900 py-12 text-white md:py-16">
    <div class="container">
        @include('partials.breadcrumb', ['items' => [
            ['label' => 'Início', 'href' => '/'],
            ['label' => 'O Seminário', 'href' => '/o-seminario'],
            ['label' => 'Nossa história'],
        ]])
        <h1 class="mt-3 text-white">Nossa história</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            De agosto de 1982 até hoje: um seminário nascido com a CBN em Goiás para formar aqui os pastores e líderes do trabalho batista nacional.
        </p>
    </div>
</section>

<!-- Narrativa oficial (historia.md) -->
<section class="section">
    <div class="container grid gap-10 lg:grid-cols-3">
        <div class="space-y-8 lg:col-span-2">
            <div>
                <p class="eyebrow">As raízes</p>
                <h2 class="mt-2">Antes de 1982</h2>
                <div class="prose-seteban mt-4 space-y-4">
                    {!! $sections['as-raizes']['html'] ?? '' !!}
                </div>
            </div>
            <div>
                <p class="eyebrow">Fundação</p>
                <h2 class="mt-2">Um seminário em Goiás, para Goiás</h2>
                <div class="prose-seteban mt-4 space-y-4">
                    {!! $sections['um-seminario-em-goias-para-goias']['html'] ?? '' !!}
                </div>
            </div>
            <div>
                <p class="eyebrow">Crescimento</p>
                <h2 class="mt-2">Extensões em Goiânia</h2>
                <div class="prose-seteban mt-4 space-y-4">
                    {!! $sections['expansao-pelo-estado']['html'] ?? '' !!}
                </div>
            </div>
        </div>

        <aside class="space-y-6 self-start">
            <div class="alert-info" role="note">
                <div>
                    <p class="alert-title">Não confundir</p>
                    <p class="mt-1 text-small">
                        O <strong>SETEBAN-GO</strong> é mantido pela Convenção Batista Nacional do Estado de Goiás (CBN-GO). O Seminário Teológico Batista Goiano (STBG) é outra instituição.
                    </p>
                </div>
            </div>

            <div class="feature">
                <p class="eyebrow">Pioneiros</p>
                <h3 class="feature-title">Quem abriu o caminho</h3>
                <ul class="mt-4 space-y-4 text-small text-neutral-600">
                    <li class="flex gap-4">
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-primary-100 text-body font-bold text-primary-800" aria-hidden="true">MC</span>
                        <div class="min-w-0">
                            <strong class="block text-primary-900">Pr. Marcelino Cardoso</strong>
                            Dirigiu o seminário nos dez primeiros anos, muitas vezes sem recursos ou apoio institucional pleno.
                        </div>
                    </li>
                    <li class="flex gap-4">
                        <img src="/img/fotos/pr-eduardo-shiloah-vasconcelos.jpg" alt="Retrato do Pr. Eduardo Shiloah Vasconcelos"
                             width="360" height="360" class="h-16 w-16 shrink-0 rounded-full object-cover" loading="lazy" decoding="async">
                        <div class="min-w-0">
                            <strong class="block text-primary-900">Pr. Eduardo Shiloah Vasconcelos</strong>
                            Apoiador e incentivador da obra; doava o que recebia pelas aulas para ajudar seminaristas sem condições financeiras.
                        </div>
                    </li>
                </ul>
            </div>
        </aside>
    </div>
</section>

<!-- Linha do tempo completa -->
<section class="section-alt">
    <div class="container max-w-3xl">
        <div class="section-header">
            <p class="eyebrow">Linha do tempo</p>
            <h2 class="mt-2">Marcos do SETEBAN-GO</h2>
        </div>
        <ol class="timeline">
            @foreach($timeline ?? [] as $item)
            <li class="timeline-item">
                <p class="timeline-date">{{ $item['date'] }}</p>
                <p class="timeline-title">{{ $item['text'] }}</p>
            </li>
            @endforeach
        </ol>
        @if(!empty($sections['hoje']['html']))
        <div class="prose-seteban mt-10 rounded-card border border-neutral-200 bg-white p-6 shadow-card">
            <p class="eyebrow">Hoje</p>
            <div class="mt-3">{!! $sections['hoje']['html'] !!}</div>
        </div>
        @endif
    </div>
</section>

<!-- CTA final -->
<section class="section-dark">
    <div class="container flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
        <h2 class="text-white">Faça parte desta história</h2>
        <div class="flex flex-wrap gap-3">
            <a href="/matriculas#inscricao" class="btn-primary btn-lg">Quero estudar teologia</a>
            <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="btn-outline-inverse btn-lg">
                Falar com a secretaria<span class="sr-only"> (abre em nova aba)</span>
            </a>
        </div>
    </div>
</section>
@endsection
