@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
    $whatsappDisplay = (string) ($site['contato']['telefone_exibicao'] ?? '(62) 98163-1570');
    $emailSecretaria = (string) ($site['contato']['email'] ?? 'secretaria@setebango.com.br');
    $cnpj = (string) ($site['cnpj'] ?? '86.919.412/0001-45');
    $instagramUrl = (string) ($site['redes'][0] ?? 'https://www.instagram.com/seteban_go');
    $facebookUrl = (string) ($site['redes'][1] ?? 'https://www.facebook.com/setebango');
    $youtubeUrl = (string) ($site['redes_youtube'] ?? '');
    $mantenedoraSigla = (string) ($site['mantenedora']['sigla'] ?? 'CBN-GO');
    $mantenedoraUrl = (string) ($site['mantenedora']['url'] ?? 'https://cbngo.org.br');
    $portalUrl = (string) ($site['portal_url'] ?? $app['portal_url'] ?? 'https://setebango.edumax.net.br/adm/');
    $sedeEndereco = !empty($headquarters)
        ? trim(($headquarters['endereco'] ?? '') . ', ' . ($headquarters['bairro'] ?? '') . ' — ' . ($headquarters['cidade'] ?? 'Goiânia') . '/' . ($headquarters['uf'] ?? 'GO'))
        : 'Av. Independência, nº 4565, Setor Central — Goiânia/GO';
    // "Extensão Renovo — Goiânia" → "Renovo"; a cidade vem do cadastro da unidade.
    $extensionNames = array_map(
        static fn (array $unit): string => trim((string) preg_replace(['/^\s*Extens(ão|ao)\s+/iu', '/\s*[—–-].*$/u'], '', (string) ($unit['nome'] ?? ''))),
        $extensions ?? []
    );
    $extensionCities = array_values(array_unique(array_filter(array_map(static fn (array $unit): string => (string) ($unit['cidade'] ?? ''), $extensions ?? []))));
    $horarioSecretaria = (string) ($site['contato']['atendimento'] ?? $headquarters['contatos']['atendimento'] ?? 'Segunda, terça e quinta, 19h–22h');
@endphp

<footer class="relative mt-16 bg-primary-900 text-primary-200">
    <div class="container grid grid-cols-2 gap-x-6 gap-y-10 pb-16 pt-12 lg:grid-cols-[1.15fr_0.85fr_0.95fr_0.8fr_1.25fr]">
        <div class="col-span-2 space-y-4 lg:col-span-1">
            <a href="/" class="inline-block no-underline" aria-label="SETEBAN-GO — Página inicial">
                <img src="/brand/logo-horizontal-branco.svg" alt="SETEBAN-GO — Seminário Teológico Batista Nacional de Goiás" class="h-10 w-auto" width="280" height="42">
            </a>
            <p class="text-small">
                “E o que de minha parte ouviste… transmite a homens fiéis e também idôneos para instruir a outros.”
                <span class="mt-1 block font-semibold text-white">2 Timóteo 2.2</span>
            </p>
        </div>

        <nav aria-labelledby="f-inst">
            <h2 id="f-inst" class="text-h4 text-white">Institucional</h2>
            <ul class="mt-2 text-small lg:mt-4 lg:space-y-2">
                <li><a href="/o-seminario" class="footer-link">O Seminário</a></li>
                <li><a href="/o-seminario/historia" class="footer-link">História</a></li>
                <li><a href="/o-seminario/declaracao-de-fe" class="footer-link">Declaração de Fé</a></li>
                <li><a href="/o-seminario/diretoria" class="footer-link">Diretoria e CONAD</a></li>
                <li><a href="/o-seminario/unidades" class="footer-link">Unidades</a></li>
            </ul>
        </nav>

        <nav aria-labelledby="f-acad">
            <h2 id="f-acad" class="text-h4 text-white">Acadêmico</h2>
            <ul class="mt-2 text-small lg:mt-4 lg:space-y-2">
                <li><a href="/cursos/bacharel-livre-em-teologia" class="footer-link">Bacharel Livre em Teologia</a></li>
                <li><a href="/cursos/bacharel-livre-em-teologia#grade" class="footer-link">Grade curricular</a></li>
                <li><a href="/blog" class="footer-link">Blog e agenda</a></li>
                <li>
                    <a href="{{ $portalUrl }}" target="_blank" rel="noopener noreferrer" class="footer-link">
                        Portal do aluno e professor ↗<span class="sr-only"> (abre em nova aba)</span>
                    </a>
                </li>
            </ul>
        </nav>

        <nav aria-labelledby="f-mat">
            <h2 id="f-mat" class="text-h4 text-white">Matrículas</h2>
            <ul class="mt-2 text-small lg:mt-4 lg:space-y-2">
                <li><a href="/matriculas" class="footer-link">Como funciona</a></li>
                <li><a href="/matriculas#inscricao" class="footer-link">Pré-inscrição</a></li>
                <li><a href="/matriculas#documentos" class="footer-link">Documentos</a></li>
                <li><a href="/contato" class="footer-link">Fale com a secretaria</a></li>
            </ul>
        </nav>

        <div class="col-span-2 lg:col-span-1">
            <h2 class="text-h4 text-white">Atendimento</h2>
            <ul class="mt-2 space-y-2 text-small lg:mt-4">
                <li>
                    <a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}" target="_blank" rel="noopener noreferrer" class="footer-link">
                        WhatsApp {{ $whatsappDisplay }}<span class="sr-only"> (abre em nova aba)</span>
                    </a>
                </li>
                <li>
                    <a href="mailto:{{ $emailSecretaria }}" class="footer-link [overflow-wrap:anywhere]">{{ $emailSecretaria }}</a>
                </li>
                <li>{{ $horarioSecretaria }}</li>
                <li>CNPJ {{ $cnpj }}</li>
            </ul>
        </div>
    </div>

    <div class="border-t border-primary-800/80">
        <div class="container grid gap-4 pb-12 pt-6 text-small md:grid-cols-2 lg:grid-cols-3 lg:items-center">
            <p><strong class="text-white">Sede Goiânia:</strong> {{ $sedeEndereco }}</p>
            @if($extensionNames !== [])
            <p><strong class="text-white">{{ count($extensionNames) === 1 ? 'Extensão' : 'Extensões' }}:</strong> {{ \Seteban\Content\ContentFormat::joinList($extensionNames) }}{{ $extensionCities !== [] ? ' — ' . \Seteban\Content\ContentFormat::joinList($extensionCities) . '/GO' : '' }}</p>
            @endif
            <p class="lg:text-right">
                <a href="/o-seminario/unidades" class="footer-link font-semibold text-white">Ver endereços e horários das unidades →</a>
            </p>
        </div>
    </div>

    <div class="relative border-t-4 border-accent-500 bg-primary-950">
        <div class="container flex flex-col items-center gap-4 pb-24 pt-12 text-caption md:flex-row md:justify-between md:pb-5">
            <p class="text-center md:text-left">
                © {{ date('Y') }} SETEBAN-GO · Seminário Teológico Batista Nacional de Goiás · Mantenedora:
                <a href="{{ $mantenedoraUrl }}" target="_blank" rel="noopener noreferrer" class="text-white underline decoration-primary-400 underline-offset-2 hover:decoration-white">{{ $mantenedoraSigla }}<span class="sr-only"> (abre em nova aba)</span></a>
            </p>
            <div class="flex flex-wrap items-center justify-center gap-x-8">
                <a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" class="footer-link tap-target" aria-label="Instagram do SETEBAN-GO (abre em nova aba)">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
                </a>
                <a href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer" class="footer-link tap-target" aria-label="Facebook do SETEBAN-GO (abre em nova aba)">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H7v4h3v7h4v-7h3l1-4h-4V8Z"/></svg>
                </a>
                @if(!empty($youtubeUrl))
                <a href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" class="footer-link tap-target" aria-label="YouTube do SETEBAN-GO (abre em nova aba)">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M23 7.5a3 3 0 0 0-2.1-2.1C19 5 12 5 12 5s-7 0-8.9.4A3 3 0 0 0 1 7.5 31 31 0 0 0 .6 12a31 31 0 0 0 .4 4.5 3 3 0 0 0 2.1 2.1C5 19 12 19 12 19s7 0 8.9-.4a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .4-4.5 31 31 0 0 0-.4-4.5ZM9.8 15.1V8.9L15.2 12l-5.4 3.1Z"/></svg>
                </a>
                @endif
            </div>
        </div>
    </div>
</footer>
