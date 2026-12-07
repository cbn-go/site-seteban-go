# Textos institucionais do site

> **Referência:** [GitHub Issue #10](https://github.com/cbn-go/site-seteban-go/issues/10) (Sub-issue 3.1 · Épico [#9](https://github.com/cbn-go/site-seteban-go/issues/9))  
> **Fonte principal:** [`docs/levantamento-institucional-seteban-go.md`](../../docs/levantamento-institucional-seteban-go.md)  
> **Status:** rascunho, aguardando revisão da diretoria (2026-12-07)

Esta pasta tem os textos das páginas institucionais em Markdown, prontos para a Fase 4 ler e renderizar nas views Blade.

| Arquivo | Página | Componente no protótipo |
| --- | --- | --- |
| [`apresentacao.md`](./apresentacao.md) | `/o-seminario` (abertura) e Home › Sobre | `design/prototipo/o-seminario.html`, `index.html` §3 |
| [`historia.md`](./historia.md) | `/o-seminario/historia` | `historia.html` (a tabela "Linha do tempo" vira `.timeline`) |
| [`missao-visao-valores.md`](./missao-visao-valores.md) | `/o-seminario#missao` | `o-seminario.html` §2 |
| [`declaracao-de-fe.md`](./declaracao-de-fe.md) | `/o-seminario/declaracao-de-fe` | subpágina no modelo de `historia.html` |
| [`diretoria.md`](./diretoria.md) | `/o-seminario/diretoria` | subpágina no modelo de `historia.html` |

---

## Convenções

**Front matter (YAML)**, obrigatório em todo arquivo:

| Campo | Uso |
| --- | --- |
| `title` | Título da página: vira o `<h1>` e a base do `<title>` |
| `slug` | Rota no site (sitemap da issue #3) |
| `meta_description` | Descrição para buscadores, **até 160 caracteres** (issue #12) |
| `status` | `rascunho — aguardando revisão da diretoria` ou `aprovado em AAAA-MM-DD` |
| `updated` | Data da última alteração do texto |
| `sources` | Seções da fonte usadas, para rastrear cada fato |

**Corpo:**
- Markdown padrão (CommonMark), com tabelas no formato GitHub e **sem HTML**.
- Títulos começam em `##`, porque o `h1` vem do `title`.
- Citações bíblicas em `>` e links com texto que faz sentido sozinho.

**Renderização na Fase 4** (issues #14 e #16):
1. `league/commonmark` com as extensões `FrontMatterExtension` e `TableExtension`.
2. O HTML resultante vai para dentro de `.prose-seteban`.
3. A tabela de `historia.md` é convertida no componente de linha do tempo.

**Regra de conteúdo:** nenhum fato entra no texto sem fonte. O que estiver em dúvida vai para a lista abaixo, não para a página.

---

## Rastreabilidade

| Afirmação | Arquivo(s) | Fonte |
| --- | --- | --- |
| Nome jurídico, CNPJ, lema (2 Tm 2.2), slogan | apresentação | levantamento §1 |
| Missão, visão e 9 valores (texto oficial) | missão-visão-valores | levantamento §1 |
| CBN fundada em 16/09/1967, com a IV IB de Goiânia | história | levantamento §2.1 e §2.3 (Estatuto da CBN, Art. 1º) |
| Vocacionados estudavam fora (MG, PB) e fundação em ago/1982 | apresentação, história | levantamento §2.1 (depoimento do Pr. Eder José de Melo Silva) |
| Pr. Marcelino Cardoso e Pr. Eduardo Shiloah Vasconcelos | história | levantamento §2.1 |
| Formalização em 18/03/1994 | história | levantamento §2.1 e §2.3 |
| Anápolis em 02/03/1997 e seus idealizadores | história | levantamento §2.2 |
| CONAD em 2011, composição, mandato e competências | história, diretoria | levantamento §2.2 e §2.3 |
| Estatuto vigente registrado em 10/03/2020 | história | levantamento §2.3 |
| Nova grade 2026 (36 disciplinas + Projeto Final), formatura jan/2027 | apresentação, história | levantamento §2.3 e §4.2 |
| Mantido pela CBN-GO; ensino aos vocacionados e a todos que desejam servir | apresentação | levantamento §2.1 (Estatuto do SETEBAN-GO, Art. 1º) |
| Adota integralmente a confissão dos Batistas Nacionais | apresentação, declaração | levantamento §3 (Estatuto do SETEBAN-GO, Art. 1º, §1º) |
| Os 8 artigos da declaração doutrinária | declaração | `cbn-go/portal-cbngo-site`, `resources/views/institucional/partials/doutrina.blade.php` @ `fbc44c0` (texto idêntico) |
| 5 ênfases teológicas e links oficiais da CBN | declaração | levantamento §3 |
| Diretor da sede, mandato, titulação e bio; coordenador pedagógico | diretoria | levantamento §4.1 |
| Diretores de Anápolis e Rio Verde (2026–2028), Ata nº 23 averbada em 21/07/2026 | diretoria | levantamento §2.2 e §5.4 |
| Renovo e Filadélfia vinculadas à diretoria da sede | diretoria | levantamento §2.2 |
| Corpo docente em composição | diretoria | levantamento §4.2 |
| Canais e horário da secretaria, endereço da sede | diretoria, apresentação | levantamento §5.1 |
| Dias de aula na sede e nas extensões de Goiânia | apresentação | levantamento §5.1–5.3 |
| Distinção em relação ao STBG | apresentação | levantamento §2.1 ("Atenção de marca") |

---

## Para a diretoria confirmar

Itens que impedem marcar a issue #10 como "revisada":

1. **Fonte ainda aberta:** o formulário do Notion não está marcado como "Concluído e revisado para publicação". Toda a base factual depende dele.
2. **Declaração de Fé:** os 8 artigos são a mesma **síntese provisória** usada no portal da CBN-GO, que também aguarda o texto oficial. Decidir se o site publica a síntese ou os 18 artigos do Manual Básico (p. 34–44).
3. **Vínculo com a IBC Anápolis:** o campo ficou sem resposta no formulário, por isso não foi citado na história.
4. **Datas das extensões Renovo, Filadélfia e Rio Verde:** não constam nas fontes, então a história não diz quando foram abertas.
5. **Aparecida de Goiânia:** confirmar se aparece como unidade própria ou só como parte da diretoria da sede (hoje citada apenas na Diretoria).
6. **Titulações completas:** confirmar se o diretor e o coordenador autorizam publicar a lista integral de formações.
7. **Corpo docente:** relação nominal e titulações quando o quadro for definido.
8. **Fotos:** retratos da diretoria e fotos históricas dos pioneiros (levantamento §6).

## Dependência externa

Quando o `cbn-go/portal-cbngo-site` trocar o rascunho de `doutrina.blade.php` pelo texto oficial da Declaração Doutrinária, atualizar `declaracao-de-fe.md` com o mesmo texto e registrar o novo commit em `sources`.
