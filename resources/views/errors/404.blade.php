@extends('layouts.app')

@section('robots', 'noindex, follow')

@section('content')
<section class="section">
    <div class="container max-w-2xl text-center">
        <p class="eyebrow">Erro 404</p>
        <h1 class="mt-2">Página não encontrada</h1>
        <p class="mt-4 text-body-lg text-neutral-600">
            O endereço solicitado não foi localizado no site do SETEBAN-GO.
        </p>
        <div class="mt-8 flex justify-center gap-3">
            <a href="/" class="btn-primary">Ir para a página inicial</a>
            <a href="/contato" class="btn-outline">Falar com a secretaria</a>
        </div>
    </div>
</section>
@endsection
