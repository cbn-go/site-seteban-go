# SETEBAN-GO — Design Tokens, Tipografia e Componentes Base

> **Referência:** [GitHub Issue #6](https://github.com/cbn-go/site-seteban-go/issues/6) (Sub-issue 2.1 · Épico [#5](https://github.com/cbn-go/site-seteban-go/issues/5))  
> **Fonte da marca:** *SETEBAN-GO — Manual de Identidade Visual*, versão 1.0 (novembro de 2026), §05 Cores e §06 Tipografia  
> **Consolidado em:** 2026-11-26  
> **Arquivos:** [`tailwind.config.js`](../tailwind.config.js) · [`resources/css/app.css`](../resources/css/app.css) · [`scripts/check-contrast.mjs`](../scripts/check-contrast.mjs) · [`design/preview.html`](../design/preview.html)

O site usa Tailwind CSS v3. Os tokens deste documento já estão em `tailwind.config.js` e os componentes em `resources/css/app.css` (`@layer components`), prontos para a issue #14 (setup do projeto) e para os templates Blade da Fase 4.

> **Divergência da issue:** a issue #6 sugeria dourado/âmbar como cor secundária e Inter/Merriweather como fontes. O **Manual de Identidade Visual** oficial define **Vermelho Chama** como cor de destaque e **Montserrat** como família única. O manual prevalece; não há dourado na paleta.

---

## 1. Cores

### 1.1 Cores oficiais (manual §05)

| Token | Nome no manual | HEX | Pantone | Papel no site |
| --- | --- | --- | --- | --- |
| `brand-navy` = `primary-900` | Azul Profundo | `#14254A` | 2767 C | **Dominante**: header, rodapé, hero, títulos e texto corrido |
| `brand-red` = `accent-500` | Vermelho Chama | `#E52421` | 485 C | **Destaque**: CTA principal, “GO”, fios e marcadores de seção |
| `brand-white` = `neutral-0` | Branco | `#FFFFFF` | — | Fundo principal (“respiro”) |
| `brand-gray` = `neutral-600` | Cinza de Apoio | `#5B6573` | 431 C | Textos de apoio, legendas, metadados |

**Proporção recomendada pelo manual:** azul como cor dominante (fundos e textos), vermelho como destaque (símbolo, “GO”, chamadas) e branco para respiro. O vermelho **não** é cor de fundo de seções inteiras: aparece em botões de chamada, fios e detalhes.

### 1.2 Escalas digitais

As tonalidades 50–950 foram derivadas das cores oficiais para estados (hover, fundo de badge, bordas). Os valores oficiais ficam no tom marcado em **negrito**.

| Escala | 50 | 100 | 200 | 300 | 400 | 500 | 600 | 700 | 800 | 900 | 950 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `primary` | F0F3F8 | DDE3EE | BCC7DC | 8D9EC0 | 5E75A0 | 405781 | 304468 | 253655 | 1B2D52 | **14254A** | 0C1730 |
| `accent` | FDEEEE | FBD5D4 | F6ABA9 | F07C78 | EB4F4B | **E52421** | C21C19 | A01714 | 7E1310 | 5C0E0C | 3A0807 |
| `neutral` | F5F6F8 | EDEFF2 | DFE2E7 | C5CAD2 | 9BA2AE | 747D8B | **5B6573** | 474F5C | 333A45 | 1F242C | 12161B |

`neutral-0` = `#FFFFFF`.

### 1.3 Cores funcionais (fora da marca)

Usadas **apenas** em alertas, badges de status, validação de formulário e WhatsApp.

| Token | Base | Uso |
| --- | --- | --- |
| `success-*` | `#2F7D4A` | Confirmações, “Inscrições abertas” |
| `info-*` | `#2463A8` | Avisos informativos |
| `warning-*` | `#A86A06` | Prazos, últimas vagas |
| `danger-*` | `#B42318` | Erros. Mais escuro que o Vermelho Chama, para não ser confundido com CTA |
| `whatsapp` / `-dark` / `-darker` | `#25D366` / `#128C7E` / `#075E54` | Verde da marca WhatsApp só como ícone/fundo; botões com texto usam `-darker` |

---

## 2. Contraste (WCAG 2.1)

Tabela gerada por `node scripts/check-contrast.mjs --md` a partir de `tailwind.config.js`. Mínimos: texto normal **4.5:1** (1.4.3), texto grande (≥ 24px, ou ≥ 18.66px bold) e componentes de interface/foco **3:1** (1.4.3 e 1.4.11). O script sai com erro se algum par obrigatório cair abaixo do mínimo.

<!-- contrast-table:start -->
| Uso | Frente | Fundo | Razão | Nível | Exigido | Status |
| --- | --- | --- | --- | --- | --- | --- |
| Texto corrido e títulos (Azul Profundo) sobre branco | `primary.900` #14254A | `neutral.0` #FFFFFF | 15.07:1 | AAA | Texto ≥ 4.5 | ✅ |
| Texto corrido e títulos sobre fundo cinza-claro | `primary.900` #14254A | `neutral.50` #F5F6F8 | 13.94:1 | AAA | Texto ≥ 4.5 | ✅ |
| Texto de apoio / legendas (Cinza de Apoio) sobre branco | `neutral.600` #5B6573 | `neutral.0` #FFFFFF | 5.91:1 | AA | Texto ≥ 4.5 | ✅ |
| Texto de apoio sobre fundo cinza-claro | `neutral.600` #5B6573 | `neutral.50` #F5F6F8 | 5.46:1 | AA | Texto ≥ 4.5 | ✅ |
| Links | `primary.700` #253655 | `neutral.0` #FFFFFF | 12.09:1 | AAA | Texto ≥ 4.5 | ✅ |
| Sobretítulo / destaque vermelho sobre branco | `accent.500` #E52421 | `neutral.0` #FFFFFF | 4.56:1 | AA | Texto ≥ 4.5 | ✅ |
| Sobretítulo / texto pequeno vermelho (classe .eyebrow) sobre branco | `accent.600` #C21C19 | `neutral.0` #FFFFFF | 6.04:1 | AA | Texto ≥ 4.5 | ✅ |
| Sobretítulo / texto pequeno vermelho sobre fundo cinza-claro | `accent.600` #C21C19 | `neutral.50` #F5F6F8 | 5.59:1 | AA | Texto ≥ 4.5 | ✅ |
| Texto branco no header/rodapé (Azul Profundo) | `neutral.0` #FFFFFF | `primary.900` #14254A | 15.07:1 | AAA | Texto ≥ 4.5 | ✅ |
| Texto secundário no rodapé | `primary.200` #BCC7DC | `primary.900` #14254A | 8.86:1 | AAA | Texto ≥ 4.5 | ✅ |
| Destaque vermelho claro sobre Azul Profundo | `accent.300` #F07C78 | `primary.900` #14254A | 5.64:1 | AA | Texto ≥ 4.5 | ✅ |
| Vermelho Chama sobre Azul Profundo (só texto grande, ex.: "GO") | `accent.500` #E52421 | `primary.900` #14254A | 3.31:1 | AA grande / UI | Texto grande ≥ 3 | ✅ |
| Botão primário (CTA) — branco sobre Vermelho Chama | `neutral.0` #FFFFFF | `accent.500` #E52421 | 4.56:1 | AA | Texto ≥ 4.5 | ✅ |
| Botão primário (hover) | `neutral.0` #FFFFFF | `accent.600` #C21C19 | 6.04:1 | AA | Texto ≥ 4.5 | ✅ |
| Botão secundário — branco sobre Azul Profundo | `neutral.0` #FFFFFF | `primary.900` #14254A | 15.07:1 | AAA | Texto ≥ 4.5 | ✅ |
| Botão secundário (hover) | `neutral.0` #FFFFFF | `primary.700` #253655 | 12.09:1 | AAA | Texto ≥ 4.5 | ✅ |
| Botão inverso — Azul Profundo sobre branco | `primary.900` #14254A | `neutral.0` #FFFFFF | 15.07:1 | AAA | Texto ≥ 4.5 | ✅ |
| Botão “Falar no WhatsApp” (texto) | `neutral.0` #FFFFFF | `whatsapp.darker` #075E54 | 7.67:1 | AAA | Texto ≥ 4.5 | ✅ |
| Badge modalidade “Presencial” | `primary.800` #1B2D52 | `primary.100` #DDE3EE | 10.56:1 | AAA | Texto ≥ 4.5 | ✅ |
| Badge “Semipresencial” | `accent.800` #7E1310 | `accent.50` #FDEEEE | 9.38:1 | AAA | Texto ≥ 4.5 | ✅ |
| Badge “Inscrições abertas” | `success.800` #1D4D2D | `success.100` #D5EDDD | 7.89:1 | AAA | Texto ≥ 4.5 | ✅ |
| Badge “Encerrado” / unidade | `neutral.700` #474F5C | `neutral.200` #DFE2E7 | 6.36:1 | AA | Texto ≥ 4.5 | ✅ |
| Alerta de sucesso | `success.800` #1D4D2D | `success.50` #EEF7F1 | 8.93:1 | AAA | Texto ≥ 4.5 | ✅ |
| Alerta informativo | `info.800` #173F6B | `info.50` #EEF4FB | 9.68:1 | AAA | Texto ≥ 4.5 | ✅ |
| Alerta de atenção | `warning.800` #6B4304 | `warning.50` #FDF6E7 | 8.03:1 | AAA | Texto ≥ 4.5 | ✅ |
| Alerta de erro | `danger.800` #7A1A13 | `danger.50` #FCEFEE | 9.43:1 | AAA | Texto ≥ 4.5 | ✅ |
| Mensagem de erro de campo | `danger.700` #912018 | `neutral.0` #FFFFFF | 8.66:1 | AAA | Texto ≥ 4.5 | ✅ |
| Ícone branco no botão flutuante do WhatsApp | `neutral.0` #FFFFFF | `whatsapp.dark` #128C7E | 4.14:1 | AA grande / UI | UI ≥ 3 | ✅ |
| Anel de foco sobre fundo claro | `primary.600` #304468 | `neutral.0` #FFFFFF | 9.76:1 | AAA | UI ≥ 3 | ✅ |
| Anel de foco (branco) sobre Azul Profundo | `neutral.0` #FFFFFF | `primary.900` #14254A | 15.07:1 | AAA | UI ≥ 3 | ✅ |
| Borda de campos de formulário | `neutral.500` #747D8B | `neutral.0` #FFFFFF | 4.16:1 | AA grande / UI | UI ≥ 3 | ✅ |
| Borda/realce vermelho (ex.: linha de seção) | `accent.500` #E52421 | `neutral.0` #FFFFFF | 4.56:1 | AA | UI ≥ 3 | ✅ |
| Vermelho Chama como texto normal sobre Azul Profundo | `accent.500` #E52421 | `primary.900` #14254A | 3.31:1 | AA grande / UI | Proibido | 🚫 não usar |
| Texto branco sobre verde WhatsApp #25D366 | `neutral.0` #FFFFFF | `whatsapp.DEFAULT` #25D366 | 1.98:1 | Reprova | Proibido | 🚫 não usar |
| Cinza 400 como texto | `neutral.400` #9BA2AE | `neutral.0` #FFFFFF | 2.57:1 | Reprova | Proibido | 🚫 não usar |
| Vermelho claro como texto sobre branco | `accent.300` #F07C78 | `neutral.0` #FFFFFF | 2.67:1 | Reprova | Proibido | 🚫 não usar |
| Vermelho Chama como texto pequeno sobre cinza-claro (usar accent.600) | `accent.500` #E52421 | `neutral.50` #F5F6F8 | 4.22:1 | AA grande / UI | Proibido | 🚫 não usar |
<!-- contrast-table:end -->

### Regras que saem da tabela

1. **Texto pequeno em vermelho usa `accent-600` (`#C21C19`)**, não o `accent-500`: o Vermelho Chama puro passa sobre branco (4.56:1), mas reprova sobre `neutral-50` (4.22:1). A classe `.eyebrow` já usa `accent-600`.
2. **Vermelho Chama sobre Azul Profundo só em texto grande** (3.31:1), como o “GO” do logotipo. Para destaques menores sobre o azul use `accent-300`.
3. **Botão de CTA vermelho com texto branco:** 4.56:1, AA no limite. Manter peso **Bold** e tamanho ≥ 16px; não usar `accent-400` ou mais claro como fundo de botão.
4. **Nunca texto branco sobre `#25D366`** (1.98:1). O botão flutuante usa `whatsapp-dark` (ícone, 4.14:1) e os botões com texto usam `whatsapp-darker`.
5. `neutral-400` e mais claros não servem para texto, apenas para bordas decorativas e divisores.

---

## 3. Tipografia

**Família oficial (manual §06):** Montserrat (SIL Open Font License), com Arial como alternativa. É a única família do site.

| Peso (manual) | Uso no manual | Uso no site | Utilitário |
| --- | --- | --- | --- |
| ExtraBold 800 | Títulos e nome da marca | `display`, `h1`, `h2` | `font-extrabold` (já embutido no token de tamanho) |
| Bold 700 | Subtítulos e destaques | `h3`, `h4`, botões, badges, sobretítulos | `font-bold` |
| SemiBold 600 | Subtítulo da marca, chamadas | Labels de formulário, títulos de alerta | `font-semibold` |
| Medium 500 | Textos de apoio, legendas | Metadados de card, legendas | `font-medium` |
| Regular 400 | Textos corridos | Parágrafos, ementas | `font-normal` |

### Escala (mobile-first)

| Token | Tamanho / altura de linha | Peso | Uso |
| --- | --- | --- | --- |
| `text-display` | 44px / 1.1 | 800 | Hero da Home (`md:` em diante) |
| `text-h1` | 36px / 1.15 | 800 | Título de página (h1 em mobile) |
| `text-h2` | 28px / 1.25 | 800 | Seções |
| `text-h3` | 22px / 1.3 | 700 | Cards, subseções |
| `text-h4` | 18px / 1.4 | 700 | Blocos menores |
| `text-body-lg` | 18px / 1.75 | 400 | Texto longo (ementas, Declaração de Fé), via `.prose-seteban` |
| `text-body` | 16px / 1.7 | 400 | Texto padrão |
| `text-small` | 14px / 1.5 | 500 | Apoio, metadados |
| `text-caption` | 12px / 1.4 | 700 | Badges (caixa-alta) |

A base aplica h1 → `text-h1 md:text-display` e h2 → `text-h2 md:text-h1`. Texto longo é limitado a `max-w-prose` (68ch).

**Fonte self-hosted:** `public/fonts/montserrat-latin-variable.woff2` (pesos 400–800), declarada em `app.css` com `font-display: swap`. O arquivo é baixado na issue #14, a partir do Google Fonts ou da pasta “fontes” do pacote de marca.

> O nome “SETEBANGO” **nunca** é composto em texto: o header e o rodapé usam os arquivos de logotipo (manual §06 e §07). No preview o nome aparece em texto só para ilustrar.

---

## 4. Componentes base (`resources/css/app.css`)

### 4.1 Botões

| Classe | Aparência | Quando usar |
| --- | --- | --- |
| `.btn-primary` | Vermelho Chama, texto branco | CTA principal: “Inscreva-se”, “Quero me inscrever”, “Enviar inscrição” |
| `.btn-secondary` | Azul Profundo, texto branco | Ação secundária em fundo claro (“Ver grade”) |
| `.btn-outline` | Borda azul, fundo transparente | Ação terciária em fundo claro |
| `.btn-outline-inverse` | Borda e texto brancos | Ação secundária sobre fundo azul (hero, rodapé) |
| `.btn-whatsapp` | Verde `#075E54`, texto branco | “Falar no WhatsApp” |
| `.btn-whatsapp-float` | Círculo 56px fixo no canto inferior direito | Atalho global da secretaria; **exige `aria-label`** |
| `.btn-sm` / `.btn-lg` | Modificadores de tamanho | — |

Todos têm **alvo de toque ≥ 48 px abaixo de 1024 px** (a partir de `lg`: 44 px, e `btn-sm` 36 px), anel de foco visível (`focus-visible`) e estado `disabled`. Alvos pequenos isolados usam `.tap-target` (área de 48 px invisível) e links de ação soltos usam `.link-action`. Regras completas em [`acessibilidade-responsividade-seteban-go.md`](./acessibilidade-responsividade-seteban-go.md).

```html
<a href="/matriculas" class="btn-primary btn-lg">Quero me inscrever</a>
<a href="/o-seminario" class="btn-outline-inverse">Conheça o Seminário</a>
<a href="https://wa.me/5562981631570" class="btn-whatsapp-float" aria-label="Falar com a secretaria no WhatsApp">…svg…</a>
```

### 4.2 Badges

| Classe | Cores | Uso |
| --- | --- | --- |
| `.badge-presencial` | `primary-100` / `primary-800` | Modalidade presencial (oferta atual) |
| `.badge-semipresencial` | `accent-50` / `accent-800` | Reservado: semipresencial está fora do MVP (ver sitemap, issue #3) |
| `.badge-unidade` | `neutral-200` / `neutral-700` | Sede, Renovo, Filadélfia, Anápolis, Rio Verde |
| `.badge-aberta` | `success-100` / `success-800` | Inscrições abertas |
| `.badge-encerrada` | `neutral-200` / `neutral-700` | Turma encerrada |

### 4.3 Alertas

`.alert-success`, `.alert-info`, `.alert-warning` e `.alert-danger`: fundo 50, borda esquerda 600 e texto 800, com `.alert-title` para o título. Use `role="status"` nos informativos e `role="alert"` nos de erro.

### 4.4 Card de curso

`.card-curso` (fundo branco, fio superior Vermelho Chama, sombra `shadow-card`) com `.card-curso-badges`, `.card-curso-title`, `.card-curso-meta` e `.card-curso-actions`.

```html
<article class="card-curso">
  <div class="card-curso-badges">
    <span class="badge-presencial">Presencial</span>
    <span class="badge-aberta">Inscrições abertas</span>
  </div>
  <h3 class="card-curso-title">Bacharel Livre em Teologia</h3>
  <p class="card-curso-meta">36 disciplinas + Projeto Final · 5 unidades em Goiás</p>
  <div class="card-curso-actions">
    <a href="/cursos/bacharel-livre-em-teologia" class="btn-secondary">Ver grade</a>
    <a href="/matriculas" class="btn-primary">Inscrever-se</a>
  </div>
</article>
```

### 4.5 Formulários (base para a issue #17)

`.form-label`, `.form-input` (borda `neutral-500`, 4.16:1), `.form-input-error`, `.form-help` e `.form-error` (`danger-700`). Associar o erro ao campo com `aria-invalid` e `aria-describedby`.

### 4.6 Utilitários de marca

- `.eyebrow`: sobretítulo em caixa-alta, Bold, `accent-600`, como os títulos de capítulo do manual.
- `.section-rule`: fio vermelho sob o título de seção, como no padrão das páginas do manual.
- `.prose-seteban`: bloco de texto longo.

---

### 4.7 Componentes de layout institucional (Home revisada, issue #7)

| Classe | Uso |
| --- | --- |
| `.utility-bar`, `.status-pill`, `.status-dot` | Barra institucional e pílula “● Inscrições abertas” (pulso desliga com `prefers-reduced-motion`) |
| `.portal-btn`, `.portal-btn-arrow` | Botão escuro em pílula do Portal acadêmico (Edumax) no header |
| `.carousel`, `.carousel-slide`, `.carousel-controls`, `.carousel-dot`, `.carousel-btn` | Carrossel de avisos (WAI-ARIA APG); também usado nos depoimentos com `data-autoplay="false"` |
| `.photo`, `.photo-img`, `.photo-veil`, `.photo-caption` | Foto com degradê de fundo enquanto carrega; véu azul para texto branco sobre foto |
| `.kpi-bar`, `.kpi`, `.kpi-value`, `.kpi-label` | Painel de números preso à base do banner |
| `.layer-card`, `.num-outline`, `.play-btn` | Cartão sobreposto a foto, número vazado 01–04, botão de vídeo |
| `.news-card`, `.news-meta`, `.event-date`, `.event-day`, `.event-month` | Notícias estilo revista e agenda |
| `.quote-card`, `.quote-mark`, `.person-chip`, `.avatar` | Depoimento em destaque e seletor por nome |
| `.faq-item`, `.faq-icon`, `.faq-answer` | Perguntas frequentes com `<details>`/`<summary>` nativo |
| `.brand-pattern`, `.footer-link` | Grafismo abstrato inspirado no globo (não substitui o logo) e links do rodapé |

Os novos pares de cor estão em `scripts/check-contrast.mjs` (49 pares, todos dentro do mínimo).

---

## 5. Preview e verificação

```bash
node scripts/check-contrast.mjs          # pares WCAG (exit 1 se algum reprovar)
python -m http.server 8080               # na raiz do repositório
# abrir http://localhost:8080/design/preview.html
```

`design/preview.html` lê `tailwind.config.js` e `app.css` reais via Tailwind Play CDN. O protótipo navegável das páginas (issue #7) está em `design/prototipo/`; veja [`wireframes-seteban-go.md`](./wireframes-seteban-go.md). Não é parte do site em produção; serve para revisão visual pela diretoria.

---

## Pendências

1. **Arquivos de logotipo** (horizontal para o header, monocromática branca para o rodapé e símbolo para o favicon), em SVG ou PNG, a partir do pacote de marca. Hoje só o PDF do manual está disponível. Ver também levantamento institucional §6.
2. **Montserrat woff2** em `public/fonts/` (issue #14).
3. Validar com a diretoria se o CTA vermelho e o card com fio vermelho respeitam a “proporção recomendada” do manual.
