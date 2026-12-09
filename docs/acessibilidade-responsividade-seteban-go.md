# SETEBAN-GO — Acessibilidade (WCAG 2.1 AA) e Responsividade Mobile-First

> **Referência:** [GitHub Issue #8](https://github.com/cbn-go/site-seteban-go/issues/8) (Sub-issue 2.3 · Épico [#5](https://github.com/cbn-go/site-seteban-go/issues/5))  
> **Base:** [`design-tokens-seteban-go.md`](./design-tokens-seteban-go.md) (cores, tipografia, componentes) · [`wireframes-seteban-go.md`](./wireframes-seteban-go.md) (páginas e protótipo)  
> **Norma:** WCAG 2.1, nível AA ([W3C](https://www.w3.org/TR/WCAG21/))  
> **Consolidado em:** 2026-12-07

Este documento guia a implementação do frontend nas Fases 4 e 5. Ele reúne três coisas:
- o **checklist** do que cada página precisa cumprir;
- o **protocolo de teste**, para repetir na QA (issues #18 e #20);
- os **resultados** medidos no protótipo (`design/prototipo/`) nesta issue.

A maior parte dos candidatos acessa o site pelo celular. Por isso tudo é pensado primeiro para telas de **360 a 428 px** e ampliado depois.

---

## 1. Mobile-first

### 1.1 Breakpoints

| Nome (Tailwind) | A partir de | O que muda |
| --- | --- | --- |
| — (base) | 0 | Layout de 1 coluna, menu hambúrguer, alvos de toque de 48 px |
| `sm` | 640 px | Algumas grades viram 2 colunas; ícones de redes aparecem na barra superior |
| `md` | 768 px | Seções com 2 colunas; e-mail da secretaria aparece na barra |
| `lg` | 1024 px | **Menu completo** no header; grades de 3–4 colunas; alvos voltam a 44 px (mouse) |
| `xl` | 1200 px | Largura máxima do conteúdo (`container`) |

Larguras-alvo do celular: **360, 375, 390, 414 e 428 px**. A largura de **320 px** também precisa funcionar, porque equivale a 1280 px com zoom de 400% (critério 1.4.10).

### 1.2 Regras de layout

1. **Uma coluna por padrão.** Colunas extras só a partir de `sm`/`md`/`lg`.
2. **Nenhuma rolagem lateral** em nenhuma largura. Só tabelas podem rolar para o lado, dentro do próprio contêiner (ver §2, "Tabelas").
3. **Grades de uma coluna não crescem além da tela.** A base do CSS define `.grid { grid-template-columns: minmax(0, 1fr) }`. Toda grade com `grid-cols-*` sobrescreve isso normalmente.
4. **Linhas de itens quebram:** barras, menus e grupos de botões usam `flex-wrap`, para que texto ampliado desça para a linha de baixo em vez de vazar.
5. **Texto ao lado de ícone usa `min-w-0`** no bloco de texto, para ele poder quebrar.
6. **Tamanhos em `rem`.** Fontes, espaçamentos e alturas acompanham a fonte escolhida pelo usuário. Evite `px` em fontes.
7. **Palavras longas:** títulos quebram com hífen (`hyphens: auto` com `lang="pt-BR"`) e e-mails podem quebrar em qualquer ponto.

---

## 2. Checklist para o frontend

Cada item cita o critério WCAG 2.1 AA e como o projeto o atende. A coluna "Onde" aponta o componente ou a classe em `resources/css/app.css`.

### Estrutura e semântica

| ✔ | Requisito | WCAG | Onde |
| --- | --- | --- | --- |
| ☐ | `<html lang="pt-BR">` em todas as páginas | 3.1.1 | layout |
| ☐ | **Um `h1` por página**. Na Home, o `h1` fica oculto visualmente ("SETEBAN-GO — Seminário Teológico Batista Nacional de Goiás") e os títulos do carrossel são `h2` | 1.3.1 / 2.4.6 | `.sr-only` |
| ☐ | Títulos em ordem (h1 → h2 → h3), sem pular níveis para obter tamanho | 1.3.1 | tokens `text-h*` separam tamanho de nível |
| ☐ | Regiões: `header`, `nav` (com `aria-label` se houver mais de uma), `main#conteudo`, `footer` | 1.3.1 | layout |
| ☐ | Link "Pular para o conteúdo" como primeiro item focável | 2.4.1 | `.skip-link` |
| ☐ | Trilha de navegação em `<nav aria-label="Trilha">` com a página atual em `aria-current="page"` | 2.4.8 (boa prática) | `.trail` |
| ☐ | `<title>` único e descritivo por página ("Matrículas — SETEBAN-GO") | 2.4.2 | layout |

### Navegação e teclado

| ✔ | Requisito | WCAG | Onde |
| --- | --- | --- | --- |
| ☐ | **Menu hambúrguer abaixo de 1024 px**: `<button>` com texto "Menu", `aria-controls` e `aria-expanded`; ao abrir, foco no 1º link; **Esc fecha** e devolve o foco ao botão | 2.1.1 / 4.1.2 | `[data-menu-button]`, `#menu-principal` |
| ☐ | Item ativo do menu com `aria-current="page"`, indicado também por sublinhado (não só pela cor) | 1.4.1 | `.nav-link[aria-current]` |
| ☐ | Todo elemento interativo alcançável com Tab, em ordem lógica (barra → menu → conteúdo → rodapé) | 2.1.1 / 2.4.3 | — |
| ☐ | **Foco sempre visível**: anel de 2 px `primary-600` em fundo claro e branco em fundo azul | 2.4.7 | `:focus-visible`, `.btn` |
| ☐ | Nada de `outline: none` sem substituto | 2.4.7 | — |
| ☐ | Conteúdo escondido (slides inativos, abas fechadas) fora da ordem de Tab (`inert` / `hidden`) | 2.4.3 | carrossel |

### Toque (mobile)

| ✔ | Requisito | Onde |
| --- | --- | --- |
| ☐ | **Alvos de toque de no mínimo 48 × 48 px abaixo de 1024 px** (meta da issue; a WCAG 2.1 AA não exige, a 2.2 AA pede 24 px) | `.btn`, `.btn-sm`, `.portal-btn`, `.nav-link`, `.form-input`, `.carousel-btn`, `.carousel-dot`, `.person-chip`, `.footer-link`, `.link-action` |
| ☐ | Alvos pequenos isolados (ícones de redes, pílula de status, trilha) usam **área ampliada invisível** de 48 px via `::after`, sem mudar o visual | `.tap-target`, `.trail a`, `.utility-bar a` |
| ☐ | Áreas ampliadas não podem se sobrepor: deixe **≥ 48 px entre centros** de alvos vizinhos (ex.: ícones do rodapé com `gap-8`) | — |
| ☐ | Botões flutuantes não cobrem conteúdo: o fim da página tem espaço inferior extra no celular (`pb-24`) | rodapé |
| ☐ | Exceção aceita: links **dentro de texto corrido** ou de títulos de postagem (WCAG 2.5.8, exceção "inline") | — |

### Cores e contraste

| ✔ | Requisito | WCAG | Onde |
| --- | --- | --- | --- |
| ☐ | Texto normal **≥ 4,5:1**; texto grande (≥ 24 px ou ≥ 18,66 px bold) e componentes/foco **≥ 3:1** | 1.4.3 / 1.4.11 | `node scripts/check-contrast.mjs` (49 pares) |
| ☐ | Todo par novo de cor entra no script antes de ir para produção | — | `scripts/check-contrast.mjs` |
| ☐ | **Texto sobre foto** usa o véu `.photo-veil` com **opacidade mínima de 60%** do Azul Profundo. No pior caso (ponto branco na foto), o texto branco fica com 4,70:1. Com 40%, ficava em 2,55:1 | 1.4.3 | `.photo-veil` |
| ☐ | Cor nunca é a única forma de informar: erros têm texto, item ativo tem sublinhado, status tem rótulo | 1.4.1 | `.form-error`, `.nav-link`, `.tag-confirmar` |

### Texto e zoom

| ✔ | Requisito | WCAG | Como testar |
| --- | --- | --- | --- |
| ☐ | Zoom do navegador até **200%** sem perda de conteúdo | 1.4.4 | Ctrl + até 200% |
| ☐ | **Reflow a 320 px** (zoom de 400% em 1280 px) sem rolagem lateral, exceto tabelas | 1.4.10 | viewport de 320 px |
| ☐ | **Fonte do usuário ampliada** (configuração do navegador ou do Android): até **150% no celular** e **200% no desktop** sem rolagem lateral | 1.4.4 | `html { font-size: 150% }` / `200%` |
| ☐ | Espaçamento de texto (altura de linha 1,5; parágrafo 2×; letra 0,12 em; palavra 0,16 em) sem cortar conteúdo | 1.4.12 | CSS de teste (§3) |
| ☐ | Nenhuma altura fixa em caixas com texto. Use `min-h-*` | 1.4.12 | — |

### Imagens e mídia

| ✔ | Requisito | WCAG |
| --- | --- | --- |
| ☐ | Foto com informação: `alt` descritivo ("Pessoas sentadas com a Bíblia aberta durante um estudo") | 1.1.1 |
| ☐ | Foto decorativa ou de fundo: `alt=""` | 1.1.1 |
| ☐ | Ícones SVG decorativos com `aria-hidden="true"`; botão só com ícone tem `aria-label` | 1.1.1 / 4.1.2 |
| ☐ | Vídeo institucional (quando existir): legendas em português e botão de play com rótulo | 1.2.2 |

### Movimento

| ✔ | Requisito | WCAG | Onde |
| --- | --- | --- | --- |
| ☐ | Carrossel de avisos: **botão de pausa** visível; para com mouse ou foco; não gira sozinho com `prefers-reduced-motion` | 2.2.2 | `.carousel`, `proto.js` |
| ☐ | Carrossel de depoimentos sem troca automática (`data-autoplay="false"`) | 2.2.2 | — |
| ☐ | Animações (pulso do status, `scroll-smooth`, transições) desligadas com `prefers-reduced-motion` | 2.3.3 (boa prática) | base do CSS |
| ☐ | Nada pisca mais de 3 vezes por segundo | 2.3.1 | — |

### Formulários

| ✔ | Requisito | WCAG | Onde |
| --- | --- | --- | --- |
| ☐ | Todo campo com `<label for>` visível; obrigatórios marcados com "*" e explicados no topo | 3.3.2 | `.form-label` |
| ☐ | `autocomplete` em nome, e-mail e telefone; `type="tel"`/`inputmode="tel"` no WhatsApp | 1.3.5 | — |
| ☐ | Erro: mensagem em texto sob o campo, `aria-invalid="true"`, `aria-describedby` apontando para a mensagem, foco no 1º campo inválido | 3.3.1 / 3.3.3 | `.form-error`, `.form-input-error` |
| ☐ | Sucesso: `.alert-success` com `role="status"` recebendo o foco | 4.1.3 | — |
| ☐ | Consentimento LGPD como checkbox com rótulo clicável | 3.3.2 | — |

### Links

| ✔ | Requisito | WCAG |
| --- | --- | --- |
| ☐ | Texto do link faz sentido sozinho. "Saiba mais" e "Continuar lendo" recebem complemento em `.sr-only` ("Saiba mais sobre a missão") | 2.4.4 |
| ☐ | Link que abre nova aba avisa: ícone ↗ e "(abre em nova aba)" em `.sr-only` (Portal Edumax, redes) | 3.2.5 (boa prática) |
| ☐ | Links em texto corrido são sublinhados | 1.4.1 |

### Componentes

| ✔ | Componente | Requisito |
| --- | --- | --- |
| ☐ | Carrossel | Padrão W3C/APG: `role="region"` + `aria-roledescription="carrossel"` + `aria-label`; slides com `role="group"` e "1 de 3"; `aria-live="off"` girando e `"polite"` parado; slides inativos com `inert` |
| ☐ | FAQ | `<details>`/`<summary>` nativo (teclado e leitor de tela sem JavaScript) |
| ☐ | Tabelas | `<caption>`, `th scope`; contêiner rolável com `tabindex="0"`, `role="region"` e `aria-label` |
| ☐ | Botão flutuante do WhatsApp | `aria-label` "Falar com a secretaria no WhatsApp" |

---

## 3. Protocolo de teste (Fase 4 e QA)

Repetir em cada página nova e antes de cada lançamento.

1. **Contraste:** `node scripts/check-contrast.mjs` deve sair com código 0.
2. **axe-core:** rodar a extensão [axe DevTools](https://www.deque.com/axe/devtools/) ou o `axe-core` com as regras `wcag2a, wcag2aa, wcag21a, wcag21aa` a 360 e a 1280 px. Zero violações. Os itens "incompletos" de contraste sobre foto ou degradê se resolvem pelo véu de 60% (§2).
3. **Larguras:** 320, 360, 375, 390, 414, 428, 768, 1024 e 1440 px, sem rolagem lateral (`document.documentElement.scrollWidth === clientWidth`).
4. **Alvos de toque:** abaixo de 1024 px, com o menu aberto e fechado, todo alvo ≥ 48 × 48 px, exceto links em texto corrido.
5. **Texto ampliado:** `html { font-size: 150% }` a 360 px e `200%` a 1280 px, sem rolagem lateral.
6. **Espaçamento 1.4.12**, colar no console:
   ```js
   document.head.insertAdjacentHTML('beforeend','<style>*{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important}p{margin-bottom:2em!important}</style>')
   ```
7. **Teclado:** Tab e Shift+Tab pela página inteira, com foco sempre visível e ordem lógica. Enter e Espaço ativam botões. Esc fecha o menu. Testar o formulário de Matrículas só com teclado: erros e sucesso.
8. **Leitor de tela (amostragem):** NVDA + Chrome no Windows e TalkBack + Chrome no Android, na Home e em Matrículas. Conferir:
   - o `h1`;
   - os anúncios do carrossel;
   - a leitura dos erros do formulário;
   - o aviso de "nova aba".

---

## 4. Resultados no protótipo (2026-12-07)

### 4.1 Antes e depois

| Item | Antes | Depois |
| --- | --- | --- |
| axe-core (7 páginas × 360/1280 px) | 1 violação (tabela rolável sem foco) e 1 atributo ARIA mal aplicado | **0 violações** |
| Alvos de toque < 48 px (360–428 px) | Botão Menu 37 px, setas do carrossel 40, pausa 36, bolinhas 10 de altura, botões 47, campos 44, links do rodapé e da trilha 18, ícones 16, "Saiba mais" 18 | **0 de 951 alvos medidos**, fora a exceção de texto corrido |
| `h1` na Home | ausente | presente (oculto visualmente) |
| Links "Saiba mais" sem contexto | 4 | 0 |
| Rolagem lateral a 320–360 px | Home: 11 px a 360 e 5 px a 320 | **0** |
| Contraste mínimo de texto sobre foto (pior caso) | 2,55:1 | **4,70:1** |

### 4.2 Matriz de testes (resultado final)

| Teste | Páginas | Larguras / condição | Resultado |
| --- | --- | --- | --- |
| Rolagem lateral | 7 | 320, 360, 375, 390, 414, 428, 768, 1024, 1440 px | ✅ 63/63 sem rolagem |
| Alvos de toque ≥ 48 px | 7 | 360, 390, 428 px; menu aberto e fechado | ✅ 951 alvos |
| Áreas ampliadas (clique a 22 px do centro) | 7 | 360, 390, 428 px | ✅ |
| axe-core WCAG 2.1 A/AA | 7 | 360 e 1280 px | ✅ 0 violações |
| Texto ampliado | 7 | 360 px a 130% e 150%; 428 px a 150%; 1280 px a 200% | ✅ sem rolagem lateral |
| Espaçamento 1.4.12 | 7 | 360 e 1280 px | ✅ sem corte |
| Contraste de tokens | — | 49 pares | ✅ |
| Teclado (Home) | 1 | desktop | ✅ ordem lógica, foco visível em 22/22 itens, slides ocultos pulados |
| Menu mobile por teclado | — | 375 px | ✅ abre, foca o 1º link, Esc fecha e devolve o foco |

### 4.3 Limitação conhecida

**Celular com a fonte do usuário em 200%** (360 px, texto dobrado): algumas páginas ainda passam de 7 a 93 px na largura, por causa de larguras fixas em `rem` (logo provisório, ícones, círculos numerados) que dobram junto com o texto. É um cenário além do que o WCAG AA exige. O zoom de 200% e o reflow a 320 px passam. **Recomendação para a Fase 4:** definir os breakpoints do Tailwind em `em` (ex.: `lg: '64em'`). Assim, quem aumenta a fonte no navegador recebe automaticamente o layout de tela menor, o que resolve esse caso.

### 4.4 Exceções do protótipo

- O botão "Ver wireframe" e o roteador de telas do artifact existem só no protótipo e não vão para produção.
- As fotos são ilustrativas (Unsplash). Os `alt` precisam ser revistos quando chegarem as fotos reais.

---

## Critérios de aceite (Issue #8) — checklist

- [x] Navegação por menu hambúrguer intuitivo e acessível em dispositivos móveis (§2, "Navegação e teclado")
- [x] Área de toque mínima de 48 × 48 px para botões e links de navegação mobile (§2, "Toque"; §4.2)
- [x] Contraste mínimo de 4,5:1 para textos regulares e 3:1 para títulos grandes (§2, "Cores e contraste")
- [x] Suporte a redimensionamento de fonte sem quebra de layout (§2, "Texto e zoom"; §4.2 e §4.3)
- [x] Checklist de acessibilidade **aprovado** para guiar a implementação frontend (aprovado em 2026-12-07)
- [x] Layout mobile testado em simulações de tela pequena, de 360 a 428 px (§4.2)
