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
            ['label' => 'Declaração de Fé'],
        ]])
        <h1 class="mt-3 text-white">Declaração de Fé</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            Confissão de fé dos Batistas Nacionais adotada integralmente pelo SETEBAN-GO (Estatuto, Art. 1º, § 1º).
        </p>
    </div>
</section>

<!-- Introdução -->
<section class="section">
    <div class="container max-w-4xl">
        <p class="eyebrow">O que cremos</p>
        <h2 class="mt-2">Identidade doutrinária batista nacional</h2>
        <div class="prose-seteban mt-4 space-y-4">
            {!! $sections['o-que-cremos']['html'] ?? '' !!}
        </div>
    </div>
</section>

<!-- 8 Artigos da Declaração Doutrinária -->
<section class="section-alt">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Declaração doutrinária</p>
            <h2 class="mt-2">Fundamentos da nossa fé</h2>
        </div>
        <div class="grid gap-6 md:grid-cols-2">
            @foreach($articles ?? [] as $article)
            <article class="feature">
                <h3 class="feature-title mt-0">{{ $article['title'] }}</h3>
                <p class="mt-3 text-body text-neutral-600">{{ $article['body'] }}</p>
            </article>
            @endforeach
        </div>
    </div>
</section>

<!-- 5 Ênfases + Documentos oficiais -->
<section class="section">
    <div class="container grid gap-10 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <p class="eyebrow">Ensino teológico</p>
            <h2 class="mt-2">Ênfases no ensino do SETEBAN-GO</h2>
            <div class="prose-seteban mt-4 [&_ol]:list-decimal [&_ol]:space-y-3 [&_ol]:pl-5">
                {!! $sections['enfases-no-ensino-do-seteban-go']['html'] ?? '' !!}
            </div>
        </div>
        <aside class="feature self-start lg:col-span-5">
            <p class="eyebrow">Fontes oficiais</p>
            <h3 class="feature-title">Documentos da CBN e CBN-GO</h3>
            <div class="mt-4 space-y-3 text-small text-neutral-600 [&_ul]:mt-3 [&_ul]:space-y-2 [&_ul]:list-disc [&_ul]:pl-5">
                {!! $sections['documentos-oficiais']['html'] ?? '' !!}
            </div>
        </aside>
    </div>
</section>
@endsection
