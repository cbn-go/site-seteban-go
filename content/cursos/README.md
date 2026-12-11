# Cursos e unidades: dados estruturados

> **Referência:** [GitHub Issue #11](https://github.com/cbn-go/site-seteban-go/issues/11) (Sub-issue 3.2 · Épico [#9](https://github.com/cbn-go/site-seteban-go/issues/9))  
> **Fonte:** [`docs/levantamento-institucional-seteban-go.md`](../../docs/levantamento-institucional-seteban-go.md) §1, §2.2, §4.2 e §5  
> **Status:** parcial. Grade, semestres, carga horária e duração seguem a matriz curricular 2027.1 (2026-12-11). Ementas, investimento e requisitos de admissão aguardam a coordenação e a secretaria

| Arquivo | O que é |
| --- | --- |
| [`../dados/cursos.json`](../dados/cursos.json) | Cursos ofertados. Hoje só o Bacharel Livre em Teologia, com as 37 disciplinas na ordem oficial |
| [`../dados/unidades.json`](../dados/unidades.json) | As 5 unidades: endereço, direção, contatos e horários de aula |
| [`bacharel-livre-em-teologia.md`](./bacharel-livre-em-teologia.md) | Texto da página do curso (`/cursos/bacharel-livre-em-teologia`), no padrão de `content/institucional/` |
| [`modelo-grade-coordenacao.csv`](./modelo-grade-coordenacao.csv) | Planilha para a coordenação preencher semestre, carga horária e ementa de cada disciplina |

**Regra:** valor desconhecido fica `null` no JSON e "A confirmar" no texto. Nada é estimado.

> **Fonte em produção (#35):** com `CONTENT_SOURCE=database`, unidades, horários, cursos, disciplinas, valores e contato vêm do **painel da CBN-GO** (`portal-cbngo-admin`, módulo "SETEBAN — Site"). Estes JSON passam a ser **dados de contingência**: o site só os usa se o banco estiver fora do ar e não houver cache. Mantenha-os próximos do painel. Veja [`docs/integracao-painel.md`](../../docs/integracao-painel.md).

---

## Esquema

### `cursos.json` → `cursos[]`

| Campo | Tipo | Hoje |
| --- | --- | --- |
| `slug` | texto | `bacharel-livre-em-teologia` (rota `/cursos/{slug}`) |
| `nome`, `modalidade` | texto | "Bacharel Livre em Teologia", "Presencial" |
| `objetivo` | texto | Derivado da missão oficial (levantamento §1) |
| `publico` | lista de textos | As 3 personas do sitemap (#3) |
| `total_disciplinas` | número | 36 (sem contar o Projeto Final) |
| `inclui_projeto_final` | sim/não | `true` |
| `disciplinas[]` | lista | 37 itens: `ordem`, `nome`, `tipo` (`disciplina` ou `projeto-final`), `semestre`, `carga_horaria`, `ementa` |
| `duracao`, `carga_horaria_total`, `investimento`, `requisitos_admissao` | texto ou número | `null` (a confirmar) |
| `unidades` | lista de slugs | As 5 unidades onde o curso é oferecido |
| `status`, `fontes` | texto | Situação dos dados e origem de cada campo |

### `unidades.json` → `unidades[]`

| Campo | Tipo | Observação |
| --- | --- | --- |
| `slug` | texto | `sede`, `renovo`, `filadelfia`, `anapolis`, `rio-verde`. São os mesmos valores do campo "Unidade" do formulário de Matrículas e do link `?unidade=` |
| `nome`, `tipo` | texto | `tipo` = `sede` ou `extensao` |
| `igreja` | texto ou `null` | Igreja onde funciona a unidade |
| `endereco`, `bairro`, `cidade`, `uf`, `cep` | texto | CEP no formato `00000-000` |
| `direcao` | texto ou `null` | `null` quando a unidade responde à diretoria da sede |
| `vinculada_a` | slug ou `null` | Renovo e Filadélfia → `sede` |
| `contatos` | objeto ou `null` | `whatsapp`, `telefone`, `email`, `atendimento`; só canais da fonte |
| `aulas` | lista ou `null` | `{dias: ["seg","ter","qui"], inicio: "19:30", fim: "20:50"}` |
| `inicio` | data ISO | Só quando a fonte dá a data (Anápolis: 1997-03-02) |
| `pendente` | texto | O que falta confirmar na unidade |
| `fonte` | texto | Seção do levantamento |

---

## Como a Fase 4 usa

- **Issues #14/#16:** carregar os JSON uma vez (ex.: `json_decode(file_get_contents(base_path('content/dados/cursos.json')), true)` num `config/seteban.php` ou num helper) e passar para as views.
- **Página do curso:** o texto vem do `.md` (mesma renderização de `content/institucional/`). A tabela "Onde e quando" pode ser montada a partir de `unidades[].aulas`, para nunca divergir do JSON.
- **Grade por semestre:** quando `disciplinas[].semestre` estiver preenchido, agrupar por semestre. Enquanto for `null`, mostrar a lista na ordem oficial, como na ficha atual.
- **Formulário de Matrículas (#17):** as opções do campo "Unidade" vêm de `unidades[]`.
- **Validação:** `python -I scripts/check-content.py` antes de cada deploy.

---

## Lacunas e responsáveis

| Lacuna | Onde aparece | Quem fornece |
| --- | --- | --- |
| Semestre e carga horária de cada disciplina | `disciplinas[].semestre` / `carga_horaria` | Coordenação pedagógica, via `modelo-grade-coordenacao.csv` |
| Ementas | `disciplinas[].ementa` | Coordenação pedagógica |
| Duração total e carga horária total | `duracao`, `carga_horaria_total` | Coordenação pedagógica |
| Requisitos de admissão | `requisitos_admissao` | Secretaria acadêmica |
| Investimento (matrícula, mensalidade) | `investimento` | Secretaria acadêmica |
| Horários e contatos de Anápolis e Rio Verde | `unidades[].aulas`, `contatos` | Diretores das extensões |

**Como devolver a planilha:** a coordenação preenche as colunas `semestre`, `carga_horaria` e `ementa` (e o bloco final) em `modelo-grade-coordenacao.csv`, que abre direto no Excel. Os valores então são copiados para `cursos.json`, e o validador confere se as 37 disciplinas continuam iguais.

---

## Fora do escopo

- O texto da issue #11 cita um **Curso Médio/Básico em Teologia** e disciplinas como **Grego, Hebraico e Missiologia**. Nada disso consta na oferta oficial do levantamento, que é a fonte do site, e o sitemap (#3) deixou outros cursos fora do MVP. Por isso não foram incluídos. Se um novo curso for aberto, basta acrescentar um item em `cursos.json` e um `.md` nesta pasta.
- O protótipo [`design/prototipo/bacharel-livre.html`](../../design/prototipo/bacharel-livre.html) agrupa as disciplinas 6 por semestre só para ilustrar o layout, com aviso na própria página. A distribuição oficial substitui essa quando a coordenação preencher a planilha.
