# SETEBAN-GO — Wireframes e Protótipo das Telas Principais

> **Referência:** [GitHub Issue #7](https://github.com/cbn-go/site-seteban-go/issues/7) (Sub-issue 2.2 · Épico [#5](https://github.com/cbn-go/site-seteban-go/issues/5))  
> **Base:** [`sitemap-jornada-personas.md`](./sitemap-jornada-personas.md) (URLs, personas, CTAs) · [`levantamento-institucional-seteban-go.md`](./levantamento-institucional-seteban-go.md) (conteúdo) · [`design-tokens-seteban-go.md`](./design-tokens-seteban-go.md) (tokens e componentes)  
> **Protótipo navegável:** [`design/prototipo/`](../design/prototipo/)  
> **Consolidado em:** 2026-11-26 · **Home revisada** (referências Canyon e International School) e **protótipo aprovado pelo diretor em 2026-12-07**

Este documento é o **wireframe de baixa fidelidade**: a ordem das seções de cada página, o conteúdo de cada uma, o componente usado e o CTA. O **protótipo de alta fidelidade** em `design/prototipo/` implementa exatamente essas seções com os tokens e componentes da issue #6.

## Como abrir o protótipo

```bash
python -m http.server 8080     # na raiz do repositório
# http://localhost:8080/design/prototipo/index.html
```

- O botão **“Ver wireframe”**, no canto inferior esquerdo, alterna para a baixa fidelidade: a página fica em tons de cinza e cada seção recebe o rótulo com seu número e nome. A escolha vale para todas as páginas, e `?wire` na URL abre direto nesse modo.
- Itens com a tag amarela **“A CONFIRMAR”** e as caixas tracejadas são conteúdos ainda não entregues (ver §9).
- O protótipo **não** é código de produção. `assets/proto.js` simula o que o Blade fará: aplica `tailwind.config.js` e `resources/css/app.css` via Tailwind Play CDN, injeta os partials de header e rodapé, faz o menu mobile e valida os formulários sem back-end.

| Página | URL no site | Arquivo do protótipo |
| --- | --- | --- |
| Home | `/` | `index.html` |
| Cursos (hub) | `/cursos` | `cursos.html` |
| Bacharel Livre em Teologia | `/cursos/bacharel-livre-em-teologia` | `bacharel-livre.html` |
| O Seminário (hub) | `/o-seminario` | `o-seminario.html` |
| História (modelo de subpágina) | `/o-seminario/historia` | `historia.html` |
| Matrículas / pré-inscrição | `/matriculas` | `matriculas.html` |
| Contato | `/contato` | `contato.html` |

Declaração de Fé, Diretoria e Unidades seguem o modelo de **História**: cabeçalho azul com trilha, conteúdo e CTA final. Hoje aparecem resumidas no hub O Seminário, com links “ver mais”. Notícias fica para a fase de conteúdo.

---

## 1. Layout comum (`layouts/app.blade.php`)

```
┌──────────────────────────────────────────────┐
│ WhatsApp · e-mail · horário  ig fb [● Inscr.]│  barra institucional (azul 950)
├──────────────────────────────────────────────┤
│ [Logo]  Início … Contato  [Inscreva-se][Portal↗]│ header branco, fixo no topo
├──────────────────────────────────────────────┤
│                 … página …                   │
├──────────────────────────────────────────────┤
│ ░░░░░░░░ faixa de foto (alunos) ░░░░░░░░░░░░ │
│ Logo · Institucional · Acadêmico ·           │  rodapé Azul Profundo, 4 colunas
│ Matrículas · Atendimento                     │
├───────────────────( selo )───────────────────┤  fio Vermelho Chama + selo central
│ © · Mantenedora CBN-GO · Privacidade · redes │
└──────────────────────────────────────────────┘
                                          (WA)    botão flutuante WhatsApp
```

| Bloco | Conteúdo | Componente | Partial Blade sugerido |
| --- | --- | --- | --- |
| Skip link | “Pular para o conteúdo” → `#conteudo` | `.skip-link` | `partials/header.blade.php` |
| Barra institucional | WhatsApp, e-mail e horário da secretaria (some no mobile, fica o WhatsApp), Instagram, Facebook e a **pílula de status** “● Inscrições abertas · 2027.1” → pré-inscrição. O texto e o semestre da pílula devem vir de configuração (painel) na Fase 4 | `.utility-bar`, `.status-pill`, `.status-dot` | `partials/header.blade.php` |
| Header | Logo horizontal, menu Início · O Seminário · Cursos · Matrículas · Notícias · Contato, **Inscreva-se** (vermelho) e **Portal ↗** (botão escuro em pílula → Edumax `https://setebango.edumax.net.br/adm/`, nova aba, aviso para leitor de tela) | `.nav-link`, `.btn-primary`, `.portal-btn` | `partials/header.blade.php` |
| Menu mobile | Até 1023 px: botão “Menu” (`aria-expanded`, Esc fecha e devolve o foco); a partir de 1024 px, menu completo | — | idem |
| Faixa de foto | Foto larga de alunos com degradê até o azul do rodapé | `.photo-img` | `partials/footer.blade.php` |
| Rodapé | Logo branca + 2 Tm 2.2; colunas **Institucional** (O Seminário, História, Declaração de Fé, Diretoria e CONAD, Unidades), **Acadêmico** (Bacharel Livre, Grade, Calendário, Portal ↗), **Matrículas** (Como funciona, Pré-inscrição, Documentos, Investimento), **Atendimento** (WhatsApp, e-mail, horário, PIX) | `.footer-link` | `partials/footer.blade.php` |
| Barra inferior | Fio vermelho com **selo central** (símbolo da marca), copyright, mantenedora, Política de Privacidade, redes | — | idem |
| WhatsApp flutuante | `wa.me/5562981631570` com `aria-label` | `.btn-whatsapp-float` | `components/whatsapp-float.blade.php` |

Item ativo do menu: `aria-current="page"`, que fica em vermelho e sublinhado. No Blade, comparar a rota atual.

---

## 2. Home — `/` (versão aprovada)

**Objetivo:** entender a proposta em menos de 10 s e chegar à inscrição (etapa 1 da jornada). **Personas:** as três.
**Referências de layout:** Canyon (banner com foto, cartões sobre fotos, notícias estilo revista, rodapé completo) e International School (KPIs presos ao banner, depoimentos em destaque, FAQ, status e Portal no topo). Só a estrutura foi aproveitada; cores e fonte seguem o manual da marca, e o código foi escrito do zero.

| # | Seção | Conteúdo | Componente | CTA |
| --- | --- | --- | --- | --- |
| 1 | Banner / carrossel de avisos | 3 slides com foto de fundo e véu azul, título centralizado: **Inscrições abertas 2027.1**, **Aula inaugural**, **Formatura** | `.carousel` (troca a cada 7 s, pausa com mouse/foco/botão, não gira com “reduzir movimento”) | **Quero me inscrever** / WhatsApp (varia por slide) |
| 2 | KPIs | Painel azul preso à base do banner: 1982 · 5 unidades · 36 disciplinas + Projeto Final · CBN-GO | `.kpi-bar`, `.kpi` | — |
| 3 | Sobre (cartão sobre foto) | Título centralizado + foto de estudo bíblico com o cartão da missão sobreposto e 4 diferenciais | `.photo`, `.layer-card` | Conheça o seminário |
| 4 | Formação (cartões numerados) | Texto + 2 eixos (base bíblica, prática ministerial); 4 cartões 01 Palavra · 02 Vida no Espírito · 03 Pregação e ensino · 04 Missão, avançando sobre foto larga de biblioteca com botão de **vídeo institucional (a produzir)** | `.num-outline`, `.play-btn` | Ver grade curricular |
| 5 | Notícias e agenda (revista) | Notícia de destaque grande, 2 notícias na horizontal, “Próximos eventos” (bloco azul) e “Recentes” | `.news-card`, `.news-meta`, `.event-date` | Continuar lendo / Todas as notícias |
| 6 | Unidades | Lista das 5 unidades com dias de aula + mapa (a produzir) | lista com links | → O Seminário › Unidades |
| 7 | Depoimentos em destaque | Um depoimento grande por vez, selo de aspas, setas e nomes em pílulas (sem troca automática) | `.quote-card`, `.person-chip`, `.carousel` com `data-autoplay="false"` | — |
| 8 | Perguntas frequentes | 6 perguntas: precisa ser pastor? · dias e horários · onde ficam as unidades · reconhecimento do MEC (**texto a validar com a coordenação**) · quanto custa (**a confirmar**) · como se inscrever | `details.faq-item` nativo | Falar com a secretaria (WhatsApp) |
| 9 | Chamada final | “Pronto para começar?” | faixa azul com grafismo | **Inscreva-se** / WhatsApp |

```
mobile:  [Barra: WhatsApp · ● Inscrições abertas]  [Header: logo · Menu]
         [Banner: tag · título · frase · 2 CTAs · controles]
         [KPIs 2×2] [Sobre: foto → cartão] [Formação: texto → cartões 2×2 → foto/vídeo]
         [Notícias 1 col → eventos → recentes] [Unidades] [Depoimento + nomes]
         [FAQ] [Chamada final] [Faixa de foto] [Rodapé em colunas empilhadas]
```

Os 4 cartões de acesso rápido (Cursos, Matrículas, Unidades, Portal) foram **removidos** a pedido: os mesmos destinos estão no menu, no botão Portal e no rodapé.

**Fotos:** ilustrativas do Unsplash (licença Unsplash), a substituir pelas fotos do SETEBAN-GO antes do lançamento. No protótipo são carregadas por link; o rodapé avisa que são temporárias.

---

## 3. Cursos (hub) — `/cursos`

| # | Seção | Conteúdo | Componente | CTA |
| --- | --- | --- | --- | --- |
| 1 | Cabeçalho | Trilha, H1, frase | cabeçalho azul | — |
| 2 | Lista de cursos | Card largo do Bacharel Livre com dias por unidade + caixa “Ficou com dúvida?” | `.card-curso`, `.feature` | Ver grade e horários / **Inscrever-se** / WhatsApp |

Com uma única oferta no MVP o hub é curto. Ele existe para quando entrarem novos cursos.

---

## 4. Bacharel Livre em Teologia — `/cursos/bacharel-livre-em-teologia`

**Objetivo:** etapa 3 da jornada (ver grade e horários do polo e clicar em Inscreva-se).

| # | Seção | Conteúdo | Componente | CTA |
| --- | --- | --- | --- | --- |
| 1 | Cabeçalho | Trilha, badges, H1, frase | cabeçalho azul | **Inscreva-se** / Ver grade (desktop) |
| 2 | Resumo rápido | Disciplinas · Duração · Modalidade · Investimento | `dl` em 4 colunas | — |
| 3 | Visão geral e objetivo ministerial | 2 colunas de texto | `.prose-seteban` | — |
| 4 | Público-alvo | 3 cards = 3 personas do #3 | `.feature` | — |
| 5 | Unidades e horários | Tabela unidade × dias × horário | `table` acessível (`caption`, `th scope`) | — |
| 6 | Grade curricular | 36 disciplinas + Projeto Final em 6 semestres | `.feature` × 7, `ol start=` | — |
| 7 | CTA final | “Comece no próximo semestre” | `.section-dark` | **Inscreva-se** / WhatsApp |
| — | CTA fixo (mobile) | Barra inferior “Inscreva-se neste curso” | `.btn-primary` | **Inscreva-se** |

A grade está **agrupada 6 por semestre só para o protótipo**, na ordem do levantamento. A distribuição oficial vem da issue #11, e a página mostra um alerta sobre isso.

---

## 5. O Seminário (hub) — `/o-seminario`

**Objetivo:** etapa 2 da jornada (confiança). **Persona principal:** pastor ou igreja parceira.

| # | Seção | Conteúdo | Componente | Leva a |
| --- | --- | --- | --- | --- |
| 1 | Cabeçalho | H1, frase, atalhos internos (Missão · História · Fé · Diretoria · Unidades) | `.btn-outline-inverse btn-sm` | âncoras |
| 2 | Missão, visão e valores | Missão em destaque, visão, 9 valores | `.feature` | — |
| 3 | História (resumo) | 1 parágrafo + 4 marcos | `.timeline` | **Conheça nossa história** → `/o-seminario/historia` |
| 4 | Declaração de Fé | 5 ênfases | `.feature` × 5 | Ler a Declaração de Fé → subpágina · Documentos da CBN (externo) |
| 5 | Diretoria | Diretor da sede e coordenador pedagógico, com retrato | `.feature` | Ver diretoria completa e CONAD → subpágina |
| 6 | Unidades | 5 cards com endereço | `.feature`, `.badge-unidade` | **Inscreva-se neste polo** → `/matriculas?unidade=…` |
| 7 | CTA final | “Venha estudar teologia conosco” | `.section-dark` | Ver cursos / WhatsApp |

## 6. História — `/o-seminario/historia` (modelo de subpágina)

| # | Seção | Conteúdo | Componente |
| --- | --- | --- | --- |
| 1 | Cabeçalho | Trilha Início / O Seminário / História, H1 | cabeçalho azul |
| 2 | Narrativa da fundação | 3 parágrafos, foto histórica, aviso “não confundir com o STBG” | `.prose-seteban`, `.alert-info` |
| 3 | Pioneiros | Pr. Marcelino Cardoso, Pr. Eduardo Shiloah Vasconcelos | `.feature` |
| 4 | Linha do tempo | 8 marcos de 1967 a 2027 | `ol.timeline` |
| 5 | CTA final | “Faça parte desta história” | **Quero estudar teologia** / Falar com a secretaria |

Eventos operacionais do levantamento (eleições do CONAD, aulas inaugurais) ficam fora da linha do tempo institucional e vão para Notícias.

---

## 7. Matrículas — `/matriculas`

**Objetivo:** etapa 4 da jornada (capturar o lead). **Formulário curto**, logo no topo da página no mobile.

| # | Seção | Conteúdo | Componente | CTA |
| --- | --- | --- | --- | --- |
| 1 | Cabeçalho | H1, frase, “Inscrições abertas” + prazo | badges | — |
| 2a | Formulário `#inscricao` | Nome*, WhatsApp*, e-mail, unidade* (5 opções), igreja e dúvidas, consentimento LGPD* | `.form-*`, `.alert-success` | **Enviar pré-inscrição** · WhatsApp |
| 2b | Como funciona | 4 passos: pré-inscrição → contato → documentos e PIX → matrícula | lista numerada | — |
| 3 | Documentos e investimento | Lista de documentos, valores, PIX CNPJ | `.feature`, placeholder | — |

**Comportamento do formulário** (o PHP da issue #17 deve devolver os mesmos estados):

- `?unidade=sede|renovo|filadelfia|anapolis|rio-verde` pré-seleciona a unidade (vindo de O Seminário › Unidades).
- Ao enviar com erro, a mensagem aparece sob cada campo (`.form-error`, `aria-invalid`, `aria-describedby`) e o foco vai para o 1º campo inválido.
- Ao enviar com sucesso, aparece `.alert-success` com `role="status"`, que recebe o foco.
- Validação: obrigatórios, WhatsApp com DDD (≥ 10 dígitos) e e-mail válido quando preenchido.

## 8. Contato — `/contato`

| # | Seção | Conteúdo | Componente | CTA |
| --- | --- | --- | --- | --- |
| 1 | Cabeçalho | H1 “Fale conosco”, frase | cabeçalho azul | — |
| 2a | Canais diretos | WhatsApp, e-mail, horário da secretaria, redes | `.feature`, `.btn-whatsapp` | WhatsApp |
| 2b | Formulário | Nome*, e-mail*, WhatsApp, assunto, mensagem*, LGPD* | `.form-*` | **Enviar mensagem** |
| 3 | Endereços e mapa | Mapa da sede (embed) e lista das unidades | placeholder, `.feature` | — |

---

## 9. Lacunas de conteúdo

| Item | Onde aparece | Quem fornece | Issue |
| --- | --- | --- | --- |
| Arquivos de logotipo (horizontal, branca, símbolo/favicon) | Header, rodapé | Pacote da marca | #15 |
| Fotos (aulas, fachada, históricas, retratos da diretoria) | Hero, História, O Seminário | Secretaria / comunicação | #10 |
| Depoimentos de egressos, alunos e pastores | Home §5 | Secretaria | #10 |
| Distribuição oficial da grade por semestre e duração do curso | Bacharel Livre §2 e §6 | Coordenação pedagógica | #11 |
| Investimento (matrícula, mensalidade) e prazo de inscrições | Bacharel Livre §2, Matrículas | Secretaria | #10 |
| Lista oficial de documentos para matrícula | Matrículas §3 | Secretaria | #10 |
| Vídeo institucional | Home §4 (botão de vídeo) | Comunicação | — |
| Validação das respostas do FAQ (reconhecimento MEC, valores) | Home §8 | Coordenação pedagógica / secretaria | #10 |
| Textos das notícias e datas da agenda 2027 | Home §1 e §5 | Secretaria / comunicação | #10 |
| Contatos e horários de Anápolis e Rio Verde | Home §4, O Seminário §6, Contato §3 | Diretores das extensões | #2 / #10 |
| Texto completo da Declaração de Fé e da Diretoria/CONAD | Subpáginas | Já no levantamento; falta a redação | #10 |

---

## 10. Mapa para Blade (Fase 4)

```
resources/views/
  layouts/app.blade.php                 header + @yield('content') + footer
  partials/header.blade.php             design/prototipo/partials/header.html
  partials/footer.blade.php             design/prototipo/partials/footer.html
  components/
    card-curso.blade.php                .card-curso
    page-header.blade.php               cabeçalho azul com trilha (todas as internas)
    cta-final.blade.php                 faixa .section-dark com 2 CTAs
    timeline.blade.php                  ol.timeline (recebe array de marcos)
    unidade-card.blade.php              .feature + .badge-unidade
    whatsapp-float.blade.php            .btn-whatsapp-float
  pages/
    home.blade.php                      index.html
    cursos/index.blade.php              cursos.html
    cursos/bacharel-livre.blade.php     bacharel-livre.html
    seminario/index.blade.php           o-seminario.html
    seminario/historia.blade.php        historia.html (modelo de fe, diretoria, unidades)
    matriculas.blade.php                matriculas.html
    contato.blade.php                   contato.html
```

Os dados repetidos (unidades, horários, grade, marcos) devem vir de um arquivo de configuração, por exemplo `config/seteban.php`, e não ficar escritos em cada view, porque aparecem em várias páginas.

---

## Critérios de aceite (Issue #7) — checklist

- [x] Wireframes de baixa fidelidade com a ordem das seções (este documento e o modo wireframe do protótipo)
- [x] Protótipo de alta fidelidade com os componentes estilizados (`design/prototipo/`)
- [x] Estrutura pronta para codificação nas views Blade (§10)
- [x] Wireframes **revisados**: protótipo aprovado pelo diretor em 2026-12-07
