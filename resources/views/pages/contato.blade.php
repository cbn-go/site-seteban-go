@extends('layouts.app')

@section('content')
@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
    $whatsappDisplay = (string) ($site['contato']['telefone_exibicao'] ?? '(62) 98163-1570');
    $emailSecretaria = (string) ($site['contato']['email'] ?? 'secretaria@setebango.com.br');
    $instagramUrl = (string) ($site['redes'][0] ?? 'https://www.instagram.com/seteban_go');
    $facebookUrl = (string) ($site['redes'][1] ?? 'https://www.facebook.com/setebango');
    $horarioSecretaria = (string) ($site['contato']['atendimento'] ?? $headquarters['contatos']['atendimento'] ?? 'Segunda, terça e quinta, 19h–22h');
    $old = $old ?? [];
    $errors = $errors ?? [];
@endphp

<!-- 1. Cabeçalho -->
<section class="bg-primary-900 py-12 text-white md:py-16">
    <div class="container">
        @include('partials.breadcrumb', ['items' => [['label' => 'Início', 'href' => '/'], ['label' => 'Contato']]])
        <h1 class="mt-3 text-white">Contato e localização</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            Fale com a secretaria acadêmica do SETEBAN-GO pelo WhatsApp, por e-mail ou enviando sua mensagem pelo formulário abaixo.
        </p>
    </div>
</section>

<!-- 2. Canais diretos + formulário -->
<section class="section">
    <div class="container grid gap-12 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-2">
            <div class="feature">
                <h2 class="text-h4">WhatsApp da secretaria</h2>
                <p class="mt-1 text-small text-neutral-600">Canal oficial de atendimento e matrículas.</p>
                <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="btn-whatsapp mt-4 w-full">
                    {{ $whatsappDisplay }}<span class="sr-only"> (abre em nova aba)</span>
                </a>
            </div>
            <div class="feature">
                <h2 class="text-h4">E-mail</h2>
                <p class="mt-2 text-small"><a href="mailto:{{ $emailSecretaria }}">{{ $emailSecretaria }}</a></p>
            </div>
            <div class="feature">
                <h2 class="text-h4">Horário de atendimento</h2>
                <p class="mt-2 text-small text-neutral-600">{{ $horarioSecretaria }} (sede).</p>
            </div>
            <div class="feature">
                <h2 class="text-h4">Redes sociais</h2>
                <ul class="mt-2 space-y-1 text-small">
                    <li><a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" class="link-action">Instagram @seteban_go ↗<span class="sr-only"> (abre em nova aba)</span></a></li>
                    <li><a href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer" class="link-action">Facebook /setebango ↗<span class="sr-only"> (abre em nova aba)</span></a></li>
                </ul>
            </div>
        </div>

        <div class="lg:col-span-3 scroll-mt-24" id="formulario">
            <div class="rounded-card border border-neutral-200 bg-white p-6 shadow-card md:p-8">
                <h2 class="text-h3">Envie uma mensagem</h2>
                <p class="mt-1 text-small text-neutral-600">Campos marcados com * são obrigatórios.</p>

                @if(!empty($confirmation))
                <div class="mt-6 scroll-mt-24" id="confirmacao">
                    <div class="alert-success" role="status" tabindex="-1" data-autofocus-status>
                        <div>
                            <p class="alert-title">Mensagem enviada com sucesso{{ !empty($confirmation['nome']) ? ', ' . $confirmation['nome'] : '' }}!</p>
                            <p class="mt-1 text-small">A secretaria do SETEBAN-GO responderá pelo e-mail informado.</p>
                        </div>
                    </div>
                </div>
                @endif

                @if(!empty($generalError))
                <div class="mt-6">
                    <div class="alert-danger" role="alert" tabindex="-1" data-autofocus-status>
                        <div>
                            <p class="alert-title">Não foi possível enviar a mensagem</p>
                            <p class="mt-1 text-small">{{ $generalError }}</p>
                        </div>
                    </div>
                </div>
                @endif

                <form class="mt-6 grid gap-5" action="/contato#formulario" method="post" novalidate>
                    <input type="hidden" name="_token" value="{{ $csrfToken }}">

                    <div class="sr-only" aria-hidden="true">
                        <label for="c-website">Não preencha este campo</label>
                        <input id="c-website" name="website" type="text" tabindex="-1" autocomplete="off" value="">
                    </div>

                    <div>
                        <label class="form-label" for="c-nome">Nome completo *</label>
                        <input class="form-input @if(!empty($errors['nome'])) form-input-error @endif"
                               id="c-nome"
                               name="nome"
                               type="text"
                               required
                               autocomplete="name"
                               value="{{ $old['nome'] ?? '' }}"
                               aria-invalid="{{ !empty($errors['nome']) ? 'true' : 'false' }}"
                               @if(!empty($errors['nome'])) aria-describedby="c-nome-erro" @endif>
                        @if(!empty($errors['nome']))
                        <p class="form-error" id="c-nome-erro">{{ $errors['nome'] }}</p>
                        @endif
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="form-label" for="c-email">E-mail *</label>
                            <input class="form-input @if(!empty($errors['email'])) form-input-error @endif"
                                   id="c-email"
                                   name="email"
                                   type="email"
                                   required
                                   autocomplete="email"
                                   value="{{ $old['email'] ?? '' }}"
                                   aria-invalid="{{ !empty($errors['email']) ? 'true' : 'false' }}"
                                   @if(!empty($errors['email'])) aria-describedby="c-email-erro" @endif>
                            @if(!empty($errors['email']))
                            <p class="form-error" id="c-email-erro">{{ $errors['email'] }}</p>
                            @endif
                        </div>

                        <div>
                            <label class="form-label" for="c-whatsapp">WhatsApp</label>
                            <input class="form-input @if(!empty($errors['whatsapp'])) form-input-error @endif"
                                   id="c-whatsapp"
                                   name="whatsapp"
                                   type="tel"
                                   inputmode="tel"
                                   autocomplete="tel"
                                   data-mask="phone"
                                   placeholder="(62) 98163-1570"
                                   value="{{ $old['whatsapp'] ?? '' }}"
                                   aria-invalid="{{ !empty($errors['whatsapp']) ? 'true' : 'false' }}"
                                   @if(!empty($errors['whatsapp'])) aria-describedby="c-whatsapp-erro" @endif>
                            @if(!empty($errors['whatsapp']))
                            <p class="form-error" id="c-whatsapp-erro">{{ $errors['whatsapp'] }}</p>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="c-assunto">Assunto</label>
                        <select class="form-input" id="c-assunto" name="assunto">
                            @foreach(['Matrículas', 'Cursos e horários', 'Documentos', 'Outro assunto'] as $opt)
                            <option value="{{ $opt }}" @if(($old['assunto'] ?? 'Matrículas') === $opt) selected @endif>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label" for="c-mensagem">Mensagem *</label>
                        <textarea class="form-input min-h-[8rem] @if(!empty($errors['mensagem'])) form-input-error @endif"
                                  id="c-mensagem"
                                  name="mensagem"
                                  rows="4"
                                  required
                                  aria-invalid="{{ !empty($errors['mensagem']) ? 'true' : 'false' }}"
                                  @if(!empty($errors['mensagem'])) aria-describedby="c-mensagem-erro" @endif>{{ $old['mensagem'] ?? '' }}</textarea>
                        @if(!empty($errors['mensagem']))
                        <p class="form-error" id="c-mensagem-erro">{{ $errors['mensagem'] }}</p>
                        @endif
                    </div>

                    <div>
                        <div class="flex items-start gap-3">
                            <input class="mt-1 h-5 w-5 shrink-0 accent-primary-900"
                                   type="checkbox"
                                   id="c-lgpd"
                                   name="lgpd"
                                   value="1"
                                   required
                                   @if(($old['lgpd'] ?? '') === '1') checked @endif
                                   aria-invalid="{{ !empty($errors['lgpd']) ? 'true' : 'false' }}"
                                   @if(!empty($errors['lgpd'])) aria-describedby="c-lgpd-erro" @endif>
                            <label for="c-lgpd" class="text-small text-neutral-700">
                                Autorizo o SETEBAN-GO a usar estes dados para responder à minha mensagem, conforme a LGPD. *
                            </label>
                        </div>
                        @if(!empty($errors['lgpd']))
                        <p class="form-error" id="c-lgpd-erro">{{ $errors['lgpd'] }}</p>
                        @endif
                    </div>

                    <div>
                        <button type="submit" class="btn-primary btn-lg w-full sm:w-auto">Enviar mensagem</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- 3. Endereços das unidades -->
<section class="section-alt">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Onde estamos</p>
            <h2 class="mt-2">Sede e extensões em Goiás</h2>
        </div>
        <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($units ?? [] as $unit)
            <li class="feature">
                <span class="badge-unidade">{{ $unit['tipo'] === 'sede' ? 'Sede' : 'Extensão' }}</span>
                <h3 class="feature-title">{{ $unit['nome'] }}</h3>
                <p class="mt-2 text-small text-neutral-600">
                    {{ $unit['endereco'] }}, {{ $unit['bairro'] }} · {{ $unit['cidade'] }}/{{ $unit['uf'] }} · CEP {{ $unit['cep'] }}
                </p>
                @if(!empty($unit['horario_formatado']))
                <p class="mt-2 text-small font-medium text-primary-800">{{ $unit['horario_formatado'] }}</p>
                @else
                <p class="mt-2"><span class="tag-confirmar">Horário a confirmar com a secretaria</span></p>
                @endif
            </li>
            @endforeach
        </ul>
    </div>
</section>
@endsection
