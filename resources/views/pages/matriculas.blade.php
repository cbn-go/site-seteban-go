@extends('layouts.app')

@section('content')
@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
    $whatsappDisplay = (string) ($site['contato']['telefone_exibicao'] ?? '(62) 98163-1570');
    $cnpj = (string) ($site['cnpj'] ?? '86.919.412/0001-45');
    $old = $old ?? [];
    $errors = $errors ?? [];
@endphp

<!-- 1. Cabeçalho -->
<section class="bg-primary-900 py-12 text-white md:py-16">
    <div class="container">
        @include('partials.breadcrumb', ['items' => [['label' => 'Início', 'href' => '/'], ['label' => 'Matrículas']]])
        <h1 class="mt-3 text-white">Matrículas e pré-inscrição</h1>
        <p class="mt-3 max-w-prose text-body-lg text-primary-200">
            Faça sua pré-inscrição online. A secretaria acadêmica confirma sua turma, orienta sobre documentos e investimento e acompanha você pelo WhatsApp.
        </p>
        <p class="mt-4 flex flex-wrap items-center gap-2">
            <span class="badge-aberta">Inscrições abertas</span>
            <span class="tag-confirmar">prazo de encerramento a confirmar</span>
        </p>
    </div>
</section>

<!-- 2. Formulário + Passo a passo -->
<section class="section">
    <div class="container grid gap-12 lg:grid-cols-5">
        <div class="lg:order-2 lg:col-span-3 scroll-mt-24" id="inscricao">
            <div class="rounded-card border border-neutral-200 bg-white p-6 shadow-card md:p-8">
                <h2 class="text-h3">Pré-inscrição de aluno</h2>
                <p class="mt-1 text-small text-neutral-600">Leva cerca de 2 minutos. Campos marcados com * são obrigatórios.</p>

                @if(!empty($confirmation))
                <div class="mt-6 scroll-mt-24" id="confirmacao">
                    <div class="alert-success" role="status" tabindex="-1" data-autofocus-status>
                        <div class="space-y-3">
                            <p class="alert-title">
                                Pré-inscrição enviada com sucesso{{ !empty($confirmation['nome']) ? ', ' . $confirmation['nome'] : '' }}!
                            </p>
                            <p class="text-small">
                                Enviamos os dados para a secretaria acadêmica e um e-mail de confirmação com os próximos passos.
                                @if(!empty($confirmation['curso']))
                                    Curso escolhido: <strong>{{ $confirmation['curso'] }}</strong>@if(!empty($confirmation['unidade'])) ({{ $confirmation['unidade'] }})@endif.
                                @endif
                            </p>
                            @if(!empty($confirmation['whatsapp_url']))
                            <p class="pt-1">
                                <a href="{{ $confirmation['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="btn-whatsapp">
                                    Confirmar agora no WhatsApp<span class="sr-only"> (abre em nova aba)</span>
                                </a>
                            </p>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                @if(!empty($generalError))
                <div class="mt-6">
                    <div class="alert-danger" role="alert" tabindex="-1" data-autofocus-status>
                        <div class="space-y-3">
                            <p class="alert-title">Atenção ao enviar sua pré-inscrição</p>
                            <p class="text-small">{{ $generalError }}</p>
                            @if(!empty($fallbackWhatsappUrl))
                            <p class="pt-1">
                                <a href="{{ $fallbackWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn-whatsapp">
                                    Concluir agora pelo WhatsApp<span class="sr-only"> (abre em nova aba)</span>
                                </a>
                            </p>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                <form class="mt-6 grid gap-5" action="/matriculas#inscricao" method="post" novalidate data-enrollment-form>
                    <input type="hidden" name="_token" value="{{ $csrfToken }}">

                    <!-- Campo anti-spam (Honeypot) invisível para usuários reais -->
                    <div class="sr-only" aria-hidden="true">
                        <label for="f-website">Não preencha este campo</label>
                        <input id="f-website" name="website" type="text" tabindex="-1" autocomplete="off" value="">
                    </div>

                    <div>
                        <label class="form-label" for="nome">Nome completo *</label>
                        <input class="form-input @if(!empty($errors['nome'])) form-input-error @endif"
                               id="nome"
                               name="nome"
                               type="text"
                               required
                               autocomplete="name"
                               value="{{ $old['nome'] ?? '' }}"
                               aria-invalid="{{ !empty($errors['nome']) ? 'true' : 'false' }}"
                               @if(!empty($errors['nome'])) aria-describedby="nome-erro" @endif>
                        @if(!empty($errors['nome']))
                        <p class="form-error" id="nome-erro">{{ $errors['nome'] }}</p>
                        @endif
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="form-label" for="email">E-mail *</label>
                            <input class="form-input @if(!empty($errors['email'])) form-input-error @endif"
                                   id="email"
                                   name="email"
                                   type="email"
                                   required
                                   autocomplete="email"
                                   value="{{ $old['email'] ?? '' }}"
                                   aria-invalid="{{ !empty($errors['email']) ? 'true' : 'false' }}"
                                   aria-describedby="email-ajuda{{ !empty($errors['email']) ? ' email-erro' : '' }}">
                            <p class="form-help" id="email-ajuda">Enviaremos a confirmação e os próximos passos.</p>
                            @if(!empty($errors['email']))
                            <p class="form-error" id="email-erro">{{ $errors['email'] }}</p>
                            @endif
                        </div>

                        <div>
                            <label class="form-label" for="whatsapp">Telefone / WhatsApp *</label>
                            <input class="form-input @if(!empty($errors['whatsapp'])) form-input-error @endif"
                                   id="whatsapp"
                                   name="whatsapp"
                                   type="tel"
                                   inputmode="tel"
                                   required
                                   autocomplete="tel"
                                   data-mask="phone"
                                   placeholder="(62) 98163-1570"
                                   value="{{ $old['whatsapp'] ?? '' }}"
                                   aria-invalid="{{ !empty($errors['whatsapp']) ? 'true' : 'false' }}"
                                   @if(!empty($errors['whatsapp'])) aria-describedby="whatsapp-erro" @endif>
                            @if(!empty($errors['whatsapp']))
                            <p class="form-error" id="whatsapp-erro">{{ $errors['whatsapp'] }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="form-label" for="cidade_uf">Cidade / UF *</label>
                            <input class="form-input @if(!empty($errors['cidade_uf'])) form-input-error @endif"
                                   id="cidade_uf"
                                   name="cidade_uf"
                                   type="text"
                                   required
                                   autocomplete="address-level2"
                                   placeholder="Ex.: Goiânia/GO"
                                   value="{{ $old['cidade_uf'] ?? '' }}"
                                   aria-invalid="{{ !empty($errors['cidade_uf']) ? 'true' : 'false' }}"
                                   @if(!empty($errors['cidade_uf'])) aria-describedby="cidade_uf-erro" @endif>
                            @if(!empty($errors['cidade_uf']))
                            <p class="form-error" id="cidade_uf-erro">{{ $errors['cidade_uf'] }}</p>
                            @endif
                        </div>

                        <div>
                            <label class="form-label" for="igreja">Igreja que congrega *</label>
                            <input class="form-input @if(!empty($errors['igreja'])) form-input-error @endif"
                                   id="igreja"
                                   name="igreja"
                                   type="text"
                                   required
                                   placeholder="Ex.: IBN Central"
                                   value="{{ $old['igreja'] ?? '' }}"
                                   aria-invalid="{{ !empty($errors['igreja']) ? 'true' : 'false' }}"
                                   @if(!empty($errors['igreja'])) aria-describedby="igreja-erro" @endif>
                            @if(!empty($errors['igreja']))
                            <p class="form-error" id="igreja-erro">{{ $errors['igreja'] }}</p>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="pastor">Nome do pastor</label>
                        <input class="form-input @if(!empty($errors['pastor'])) form-input-error @endif"
                               id="pastor"
                               name="pastor"
                               type="text"
                               placeholder="Opcional"
                               value="{{ $old['pastor'] ?? '' }}"
                               aria-invalid="{{ !empty($errors['pastor']) ? 'true' : 'false' }}"
                               @if(!empty($errors['pastor'])) aria-describedby="pastor-erro" @endif>
                        @if(!empty($errors['pastor']))
                        <p class="form-error" id="pastor-erro">{{ $errors['pastor'] }}</p>
                        @endif
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="form-label" for="curso">Curso de interesse *</label>
                            <select class="form-input @if(!empty($errors['curso'])) form-input-error @endif"
                                    id="curso"
                                    name="curso"
                                    required
                                    aria-invalid="{{ !empty($errors['curso']) ? 'true' : 'false' }}"
                                    @if(!empty($errors['curso'])) aria-describedby="curso-erro" @endif>
                                @foreach($courses ?? [] as $course)
                                <option value="{{ $course['slug'] }}" @if(($old['curso'] ?? '') === $course['slug']) selected @endif>
                                    {{ $course['nome'] }}
                                </option>
                                @endforeach
                            </select>
                            @if(!empty($errors['curso']))
                            <p class="form-error" id="curso-erro">{{ $errors['curso'] }}</p>
                            @endif
                        </div>

                        <div>
                            <label class="form-label" for="modalidade">Modalidade desejada *</label>
                            <select class="form-input @if(!empty($errors['modalidade'])) form-input-error @endif"
                                    id="modalidade"
                                    name="modalidade"
                                    required
                                    aria-invalid="{{ !empty($errors['modalidade']) ? 'true' : 'false' }}"
                                    @if(!empty($errors['modalidade'])) aria-describedby="modalidade-erro" @endif>
                                @foreach($enrollmentModalities ?? ['Presencial'] as $modalityOption)
                                <option value="{{ $modalityOption }}" @if(($old['modalidade'] ?? 'Presencial') === $modalityOption) selected @endif>
                                    {{ $modalityOption }}
                                </option>
                                @endforeach
                            </select>
                            @if(!empty($errors['modalidade']))
                            <p class="form-error" id="modalidade-erro">{{ $errors['modalidade'] }}</p>
                            @endif
                        </div>
                    </div>

                    <div id="unidade-campo" @if(empty($unitRequired)) hidden @endif>
                        <label class="form-label" for="unidade">Polo / unidade de interesse *</label>
                        <select class="form-input @if(!empty($errors['unidade'])) form-input-error @endif"
                                id="unidade"
                                name="unidade"
                                @if(!empty($unitRequired)) required @endif
                                aria-invalid="{{ !empty($errors['unidade']) ? 'true' : 'false' }}"
                                @if(!empty($errors['unidade'])) aria-describedby="unidade-erro" @endif>
                            <option value="">Selecione a unidade…</option>
                            @foreach($enrollmentUnits ?? [] as $unit)
                            <option value="{{ $unit['slug'] }}" @if(($old['unidade'] ?? '') === $unit['slug']) selected @endif>
                                {{ $unit['nome'] }}@if(!empty($unit['horario_formatado'])) ({{ $unit['horario_formatado'] }})@endif
                            </option>
                            @endforeach
                        </select>
                        @if(!empty($errors['unidade']))
                        <p class="form-error" id="unidade-erro">{{ $errors['unidade'] }}</p>
                        @endif
                    </div>

                    <div>
                        <label class="form-label" for="observacoes">Dúvidas ou observações</label>
                        <textarea class="form-input min-h-[6rem] @if(!empty($errors['observacoes'])) form-input-error @endif"
                                  id="observacoes"
                                  name="observacoes"
                                  rows="3"
                                  aria-invalid="{{ !empty($errors['observacoes']) ? 'true' : 'false' }}"
                                  aria-describedby="observacoes-ajuda{{ !empty($errors['observacoes']) ? ' observacoes-erro' : '' }}">{{ $old['observacoes'] ?? '' }}</textarea>
                        <p class="form-help" id="observacoes-ajuda">Opcional: melhor horário para contato ou dúvidas sobre o curso.</p>
                        @if(!empty($errors['observacoes']))
                        <p class="form-error" id="observacoes-erro">{{ $errors['observacoes'] }}</p>
                        @endif
                    </div>

                    <div>
                        <div class="flex items-start gap-3">
                            <input class="mt-1 h-5 w-5 shrink-0 accent-primary-900"
                                   type="checkbox"
                                   id="lgpd"
                                   name="lgpd"
                                   value="1"
                                   required
                                   @if(($old['lgpd'] ?? '') === '1') checked @endif
                                   aria-invalid="{{ !empty($errors['lgpd']) ? 'true' : 'false' }}"
                                   @if(!empty($errors['lgpd'])) aria-describedby="lgpd-erro" @endif>
                            <label for="lgpd" class="text-small text-neutral-700">
                                Autorizo o SETEBAN-GO a utilizar os dados informados exclusivamente para contato e orientação sobre minha pré-inscrição, conforme a Lei Geral de Proteção de Dados (LGPD). *
                            </label>
                        </div>
                        @if(!empty($errors['lgpd']))
                        <p class="form-error" id="lgpd-erro">{{ $errors['lgpd'] }}</p>
                        @endif
                    </div>

                    <div>
                        <button type="submit" class="btn-primary btn-lg w-full sm:w-auto">Enviar pré-inscrição</button>
                    </div>
                </form>

                <div class="mt-6 border-t border-neutral-200 pt-6">
                    <p class="text-small text-neutral-600">Prefere tirar dúvidas antes de enviar o formulário?</p>
                    <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164, \Seteban\View\WhatsApp::ENROLLMENT_MESSAGE) }}" target="_blank" rel="noopener noreferrer" class="btn-whatsapp mt-2">
                        Falar no WhatsApp {{ $whatsappDisplay }}<span class="sr-only"> (abre em nova aba)</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="lg:order-1 lg:col-span-2">
            <p class="eyebrow">Como funciona</p>
            <h2 class="mt-2 text-h3 md:text-h2">Do formulário à primeira aula</h2>
            <ol class="mt-6 space-y-6">
                <li class="flex gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent-500 font-bold text-white">1</span>
                    <div class="min-w-0">
                        <h3 class="text-h4">Pré-inscrição online</h3>
                        <p class="text-small text-neutral-600">Preencha o formulário ao lado indicando seu polo de interesse.</p>
                    </div>
                </li>
                <li class="flex gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent-500 font-bold text-white">2</span>
                    <div class="min-w-0">
                        <h3 class="text-h4">Contato da secretaria</h3>
                        <p class="text-small text-neutral-600">Você recebe confirmação por e-mail e pode falar na hora pelo WhatsApp.</p>
                    </div>
                </li>
                <li class="flex gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent-500 font-bold text-white">3</span>
                    <div class="min-w-0">
                        <h3 class="text-h4">Documentos e pagamento</h3>
                        <p class="text-small text-neutral-600">Envio da documentação e pagamento de taxas via PIX (CNPJ {{ $cnpj }}).</p>
                    </div>
                </li>
                <li class="flex gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent-500 font-bold text-white">4</span>
                    <div class="min-w-0">
                        <h3 class="text-h4">Matrícula confirmada</h3>
                        <p class="text-small text-neutral-600">Você recebe o calendário acadêmico, acesso ao Portal e inicia as aulas.</p>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</section>

<!-- 3. Documentos e investimento -->
<section class="section-alt">
    <div class="container grid gap-6 md:grid-cols-2">
        <div class="feature scroll-mt-24" id="documentos">
            <h2 class="text-h3">Documentos</h2>
            <p class="mt-2"><span class="tag-confirmar">lista sujeita a confirmação pela secretaria</span></p>
            <ul class="mt-4 list-disc space-y-1.5 pl-5 text-small text-neutral-600">
                <li>Documento de identidade (RG) e CPF</li>
                <li>Comprovante de residência</li>
                <li>Certificado de conclusão do ensino médio</li>
                <li>Carta de recomendação pastoral</li>
                <li>Foto 3×4</li>
            </ul>
        </div>
        <div class="feature scroll-mt-24" id="investimento">
            <h2 class="text-h3">Investimento</h2>
            <div class="mt-2 text-body text-primary-900">
                @include('partials.investimento', ['investmentCourse' => $investmentCourse ?? ($courses[0] ?? null), 'investmentUnits' => $investmentUnits ?? []])
            </div>
            <p class="mt-4 text-small text-neutral-600">
                Condições especiais para obreiros e membros de igrejas parceiras são informadas diretamente pela secretaria acadêmica.
            </p>
            <p class="mt-4 text-small text-neutral-600">
                Chave PIX para taxas e inscrições: CNPJ <strong class="text-primary-900">{{ $cnpj }}</strong>
            </p>
        </div>
    </div>
</section>
@php
    $enrollmentOfferJson = json_encode($enrollmentOffer ?? ['courses' => [], 'units' => []], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp
<script type="application/json" id="enrollment-offer">{!! $enrollmentOfferJson !!}</script>
@endsection
