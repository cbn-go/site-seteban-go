@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
    $whatsappDisplay = (string) ($site['contato']['telefone_exibicao'] ?? '(62) 98163-1570');
    $emailSecretaria = (string) ($site['contato']['email'] ?? 'secretaria@setebango.com.br');
    $instagramUrl = (string) ($site['redes'][0] ?? 'https://www.instagram.com/seteban_go');
    $facebookUrl = (string) ($site['redes'][1] ?? 'https://www.facebook.com/setebango');
    $horarioCabecalho = (string) ($site['contato']['atendimento'] ?? 'seg, ter e qui · 19h–22h');
    $portalUrl = (string) ($site['portal_url'] ?? $app['portal_url'] ?? 'https://setebango.edumax.net.br/adm/');
    $admissionsOpen = (bool) ($app['admissions_open'] ?? true);
    $admissionsLabel = (string) ($app['admissions_label'] ?? 'Inscrições abertas');
    $admissionsTerm = (string) ($app['admissions_term'] ?? '2027.1');
    $navList = $navItems ?? [];
@endphp

<div class="utility-bar">
    <div class="container flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2">
        <ul class="flex flex-wrap items-center gap-x-5 gap-y-1">
            <li>
                <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5">
                    <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.4.6c-.2.2-.3.4-.1.7.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.7-.1l.9-1.1c.2-.3.4-.2.7-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3Z"/></svg>
                    <span>{{ $whatsappDisplay }}</span>
                    <span class="sr-only"> (WhatsApp, abre em nova aba)</span>
                </a>
            </li>
            <li class="hidden md:block">
                <a href="mailto:{{ $emailSecretaria }}" class="inline-flex items-center gap-1.5">
                    <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    <span>{{ $emailSecretaria }}</span>
                </a>
            </li>
            <li class="hidden lg:block">Secretaria: {{ $horarioCabecalho }}</li>
        </ul>

        <ul class="flex flex-wrap items-center gap-4">
            <li class="hidden sm:block">
                <a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram do SETEBAN-GO (abre em nova aba)">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
                </a>
            </li>
            <li class="hidden sm:block">
                <a href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook do SETEBAN-GO (abre em nova aba)">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H7v4h3v7h4v-7h3l1-4h-4V8Z"/></svg>
                </a>
            </li>
            @if($admissionsOpen)
            <li>
                <a href="/matriculas#inscricao" class="status-pill">
                    <span class="status-dot" aria-hidden="true"></span>
                    <span>{{ $admissionsLabel }}</span>@if($admissionsTerm !== '')<span class="hidden sm:inline"> · {{ $admissionsTerm }}</span>@endif
                </a>
            </li>
            @endif
        </ul>
    </div>
</div>

<header class="sticky top-0 z-40 border-b border-neutral-200 bg-white">
    <div class="container flex flex-wrap items-center justify-between gap-3 py-3">
        <a href="/" class="inline-flex shrink-0 items-center no-underline" aria-label="SETEBAN-GO — Página inicial">
            <img src="/brand/logo-horizontal.svg" alt="SETEBAN-GO — Seminário Teológico Batista Nacional de Goiás" class="h-7 w-auto sm:h-8 xl:h-10" width="280" height="42">
        </a>

        <button type="button"
                class="btn btn-sm border-2 border-primary-900 bg-white text-primary-900 hover:bg-primary-50 lg:hidden"
                data-menu-button
                aria-controls="menu-principal"
                aria-expanded="false">
            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            <span>Menu</span>
        </button>

        <nav aria-label="Principal"
             id="menu-principal"
             class="absolute inset-x-0 top-full hidden border-b border-neutral-200 bg-white px-4 pb-4 shadow-card lg:static lg:flex lg:border-0 lg:p-0 lg:shadow-none">
            <ul class="flex flex-col gap-1 lg:flex-row lg:flex-wrap lg:items-center lg:justify-end lg:gap-0.5 xl:gap-1">
                @foreach($navList as $item)
                <li>
                    <a href="{{ $item['href'] }}"
                       class="nav-link lg:px-2 lg:text-small xl:px-3 xl:text-body"@if(!empty($item['active'])) aria-current="page"@endif>{{ $item['label'] }}</a>
                </li>
                @endforeach
                <li class="mt-2 lg:ml-1.5 lg:mt-0 xl:ml-2">
                    <a href="/matriculas#inscricao" class="btn-primary btn-sm w-full rounded-badge lg:w-auto">Inscreva-se</a>
                </li>
                <li class="lg:ml-1">
                    <a href="{{ $portalUrl }}" target="_blank" rel="noopener noreferrer" class="portal-btn w-full lg:w-auto">
                        <span>Portal</span>
                        <span class="portal-btn-arrow" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M7 17 17 7M8 7h9v9"/></svg>
                        </span>
                        <span class="sr-only">do aluno e professor (abre em nova aba)</span>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</header>
