@extends('layouts.app')

@section('content')
@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
@endphp

<section class="bg-primary-900 py-12 text-white md:py-16">
    <div class="container">
        @include('partials.breadcrumb', ['items' => [
            ['label' => 'Início', 'href' => '/'],
            ['label' => 'O Seminário', 'href' => '/o-seminario'],
            ['label' => 'Unidades'],
        ]])
        <h1 class="mt-3 text-white">Unidades em Goiás</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            {{ \Seteban\Content\ContentFormat::joinList(array_map(static fn (array $u): string => $u['nome'], $units)) }}. Endereços, dias de aula e contatos.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="grid gap-6 md:grid-cols-2">
            @foreach($units ?? [] as $unit)
            @php
                $contatos = $unit['contatos'] ?? null;
                $unitWaDigits = is_array($contatos) && !empty($contatos['whatsapp'])
                    ? '55' . preg_replace('/\D+/', '', (string) $contatos['whatsapp'])
                    : null;
            @endphp
            <article id="unidade-{{ $unit['slug'] }}" class="feature flex flex-col justify-between gap-5">
                <div class="space-y-3">
                    @if(!empty($unit['foto']['src']))
                        <img src="{{ $unit['foto']['src'] }}" alt="{{ $unit['foto']['alt'] ?? '' }}"
                             width="{{ $unit['foto']['largura'] ?? '' }}" height="{{ $unit['foto']['altura'] ?? '' }}"
                             class="mb-2 aspect-[4/3] w-full rounded-card object-cover" loading="lazy" decoding="async">
                    @endif
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge-unidade">{{ $unit['tipo'] === 'sede' ? 'Sede' : 'Extensão' }}</span>
                        <span class="badge-presencial">{{ $unit['cidade'] }}/{{ $unit['uf'] }}</span>
                    </div>

                    <h2 class="text-h3">{{ $unit['nome'] }}</h2>
                    <p class="text-small font-semibold text-primary-800">
                        @if(($unit['tipo'] ?? '') === 'sede')
                            Bacharel Livre em Teologia
                        @else
                            Teologia Básica · 12 matérias em 2 anos
                        @endif
                    </p>

                    @if(!empty($unit['igreja']))
                    <p class="text-small font-semibold text-primary-700">{{ $unit['igreja'] }}</p>
                    @endif

                    <dl class="space-y-2 text-small text-neutral-600">
                        <div>
                            <dt class="inline font-semibold text-primary-900">Endereço:</dt>
                            <dd class="inline"> {{ $unit['endereco'] }}, {{ $unit['bairro'] }} — {{ $unit['cidade'] }}/{{ $unit['uf'] }} · CEP {{ $unit['cep'] }}</dd>
                        </div>

                        @if(!empty($unit['direcao']))
                        <div>
                            <dt class="inline font-semibold text-primary-900">Direção:</dt>
                            <dd class="inline"> {{ $unit['direcao'] }}</dd>
                        </div>
                        @endif

                        <div>
                            <dt class="inline font-semibold text-primary-900">Aulas:</dt>
                            <dd class="inline">
                                @if(!empty($unit['horario_formatado']))
                                    {{ $unit['horario_formatado'] }}
                                @else
                                    <span class="tag-confirmar">Horário a confirmar com a secretaria</span>
                                @endif
                            </dd>
                        </div>

                        @if(is_array($contatos))
                            @if(!empty($contatos['whatsapp']))
                            <div>
                                <dt class="inline font-semibold text-primary-900">WhatsApp:</dt>
                                <dd class="inline">
                                    <a href="{{ \Seteban\View\WhatsApp::url($unitWaDigits, \Seteban\View\WhatsApp::aboutUnit($unit['nome'])) }}" target="_blank" rel="noopener noreferrer">
                                        {{ $contatos['whatsapp'] }}<span class="sr-only"> (abre em nova aba)</span>
                                    </a>
                                </dd>
                            </div>
                            @endif
                            @if(!empty($contatos['telefone']))
                            <div>
                                <dt class="inline font-semibold text-primary-900">Telefone:</dt>
                                <dd class="inline"> {{ $contatos['telefone'] }}</dd>
                            </div>
                            @endif
                            @if(!empty($contatos['email']))
                            <div>
                                <dt class="inline font-semibold text-primary-900">E-mail:</dt>
                                <dd class="inline"> <a href="mailto:{{ $contatos['email'] }}">{{ $contatos['email'] }}</a></dd>
                            </div>
                            @endif
                            @if(!empty($contatos['atendimento']))
                            <div>
                                <dt class="inline font-semibold text-primary-900">Secretaria:</dt>
                                <dd class="inline"> {{ $contatos['atendimento'] }}</dd>
                            </div>
                            @endif
                        @else
                            <div>
                                <dt class="inline font-semibold text-primary-900">Contato:</dt>
                                <dd class="inline"> <span class="tag-confirmar">A confirmar com a secretaria da sede</span></dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="flex flex-wrap gap-3 border-t border-neutral-200 pt-4">
                    @if(($unit['tipo'] ?? '') === 'sede')
                    <a href="/matriculas?unidade={{ $unit['slug'] }}#inscricao" class="btn-primary btn-sm">Pré-inscrição nesta unidade</a>
                    <a href="/cursos/bacharel-livre-em-teologia" class="btn-outline btn-sm">Ver curso</a>
                    @elseif($unitWaDigits)
                    <a href="{{ \Seteban\View\WhatsApp::url($unitWaDigits, 'Olá! Vim pelo site do SETEBAN-GO e gostaria de informações sobre Teologia Básica na unidade ' . $unit['nome'] . '.') }}" target="_blank" rel="noopener noreferrer" class="btn-primary btn-sm">
                        Falar com a extensão<span class="sr-only"> (abre em nova aba)</span>
                    </a>
                    @else
                    <a href="/contato" class="btn-primary btn-sm">Falar com a secretaria</a>
                    @endif
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>

<section class="section-dark">
    <div class="container flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-white">Dúvida sobre qual unidade escolher?</h2>
            <p class="mt-2 text-primary-200">A secretaria acadêmica orienta sobre a turma e os horários mais próximos da sua igreja.</p>
        </div>
        <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="btn-primary btn-lg">
            Falar no WhatsApp<span class="sr-only"> (abre em nova aba)</span>
        </a>
    </div>
</section>
@endsection
