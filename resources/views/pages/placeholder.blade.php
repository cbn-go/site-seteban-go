@extends('layouts.base')

@section('content')
<section class="section">
    <div class="container max-w-3xl">
        <p class="eyebrow">Rota ativa · {{ $currentPath ?? '/' }}</p>
        <h1 class="mt-2">{{ $meta['title'] ?? 'SETEBAN-GO' }}</h1>
        <p class="mt-4 text-body-lg text-neutral-600">
            {{ $meta['description'] ?? 'Página estruturada no roteamento do SETEBAN-GO.' }}
        </p>
        <div class="alert-info mt-8" role="status">
            <div>
                <p class="alert-title">Estrutura de rota configurada</p>
                <p class="mt-1 text-small">
                    O layout mestre completo e o conteúdo definitivo desta página serão implementados nas sub-issues #15, #16 e #17.
                </p>
            </div>
        </div>
        <p class="mt-6">
            <a href="/" class="btn-outline">Voltar para o início</a>
        </p>
    </div>
</section>
@endsection
