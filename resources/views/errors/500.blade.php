@extends('layouts.app')

@section('robots', 'noindex, follow')

@section('content')
<section class="section">
    <div class="container max-w-2xl">
        <p class="eyebrow">Erro 500</p>
        <h1 class="mt-2">Erro interno do servidor</h1>
        <p class="mt-4 text-body-lg text-neutral-600">
            Não foi possível concluir sua solicitação no momento. Tente novamente em instantes.
        </p>
        @if(!empty($error_detail))
        <div class="alert-danger mt-6">
            <pre class="overflow-x-auto text-small">{{ $error_detail }}</pre>
        </div>
        @endif
        <p class="mt-8">
            <a href="/" class="btn-primary">Voltar para o início</a>
        </p>
    </div>
</section>
@endsection
