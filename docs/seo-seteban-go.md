# SETEBAN-GO — SEO on-page, Schema.org e compartilhamento

> **Referência:** [GitHub Issue #12](https://github.com/cbn-go/site-seteban-go/issues/12) (Sub-issue 3.3 · Épico [#9](https://github.com/cbn-go/site-seteban-go/issues/9))  
> **Fontes de dados:** [`content/seo/`](../content/seo/) · [`content/dados/`](../content/dados/) · textos de [`content/institucional/`](../content/institucional/) e [`content/cursos/`](../content/cursos/)  
> **Padrão de referência:** portal da CBN-GO (`cbn-go/portal-cbngo-site`, `specs/seo-ajustes.md`)  
> **Consolidado em:** 2026-12-07

O site do SETEBAN-GO precisa ser encontrado por quem procura **teologia em Goiás**. Os perfis são três:
- o vocacionado de Goiânia que pesquisa "curso de teologia";
- o líder de igreja em Anápolis ou Rio Verde que quer um polo perto;
- o pastor que confere a identidade batista nacional antes de indicar alguém.

Este documento define as palavras-chave, os metadados de cada página, os dados estruturados e o compartilhamento em redes.

---

## 1. Como os arquivos se ligam

| Arquivo | Papel |
| --- | --- |
| `content/seo/config.json` | URL base, nome, imagem de compartilhamento, redes, contato e padrão de título. **Única configuração a trocar** se o domínio mudar |
| `content/seo/paginas.json` | As 12 rotas do sitemap com palavra-chave, intenção, `og:type`, tipos de JSON-LD e trilha. Nas rotas com texto em `content/`, título e descrição vêm do front matter do `.md` |
| `scripts/build-seo.py` | Gera os arquivos abaixo a partir das fontes. **Rodar depois de qualquer mudança** |
| `content/seo/metadados.csv` | **Planilha de metadados** de todas as páginas (critério de aceite). Abre no Excel |
| `content/seo/jsonld/*.json` | `EducationalOrganization`, `WebSite`, `Course` e `BreadcrumbList` |
| `content/seo/head-exemplos/*.html` | `<head>` completo (Home e curso) exatamente como a Fase 4 deve imprimir |
| `resources/brand/share/seteban-go-share.png` | Imagem padrão de compartilhamento, 1200×630, com o logotipo oficial |
| `scripts/check-content.py` | Valida tudo: tamanhos, rotas, JSON-LD, planilha e imagem |

```bash
python -I scripts/build-seo.py       # gera planilha, JSON-LD e exemplos de <head>
python -I scripts/check-content.py   # valida (sai com código 1 se algo falhar)
```

**URL canônica:** `https://seteban.cbngo.org.br`, um subdomínio da CBN-GO. Está **provisória** até a infraestrutura confirmar o subdomínio (#4/#24). Para trocar, edite `base_url` em `config.json` e rode o gerador.

---

## 2. Estratégia de palavras-chave

**Foco regional:** Goiás, com Goiânia, Anápolis e Rio Verde, as cidades das unidades. A concorrência local por "seminário teológico" inclui instituições de outras convenções (ex.: o STBG), por isso os títulos sempre trazem **"batista nacional"** e/ou **"SETEBAN-GO"**.

| Página | Palavra-chave primária | Secundárias | Intenção |
| --- | --- | --- | --- |
| `/` | seminário teológico goiás | seteban go · seminário batista goiânia · curso de teologia goiânia | navegacional / informacional |
| `/o-seminario` | seminário batista nacional goiás | cbn goiás teologia · seteban go | informacional |
| `/o-seminario/historia` | história do seteban go | seminário batista goiânia 1982 · batistas nacionais em goiás | informacional |
| `/o-seminario/declaracao-de-fe` | declaração de fé batista nacional | confissão de fé cbn · o que cremos batistas nacionais | informacional |
| `/o-seminario/diretoria` | diretoria seteban go | conad seminários batistas goiás | navegacional |
| `/o-seminario/unidades` | seminário teológico anápolis | curso de teologia rio verde · seminário teológico goiânia · teologia perto de mim goiás | local / transacional |
| `/cursos` | curso de teologia em goiás | curso de teologia batista · seminário teológico cursos | comercial |
| `/cursos/bacharel-livre-em-teologia` | curso de teologia batista nacional goiânia | bacharel livre em teologia · curso de teologia à noite goiânia · grade curso de teologia | comercial / transacional |
| `/matriculas` | matrícula curso de teologia goiânia | inscrição seminário teológico · como estudar teologia em goiás | transacional |
| `/blog` | seteban go blog | blog teologia goiânia · formatura seminário teológico goiânia · aula inaugural seteban | informacional |
| `/contato` | seteban go contato | seminário teológico goiânia telefone · seteban go endereço | navegacional / local |

### Termo sensível: "faculdade"

A issue cita "faculdade teológica batista anápolis". **Esse termo fica só monitorado no Search Console e nunca aparece em títulos, descrições ou textos.** O curso é um Bacharel **Livre**, e chamar o seminário de "faculdade" sugeriria um reconhecimento do MEC que não foi confirmado (a pergunta do FAQ sobre MEC ainda está "a validar"). O validador recusa a palavra "faculdade" em qualquer título ou descrição.

---

## 3. Metadados de todas as páginas

Título no formato **"{Página} \| SETEBAN-GO"** (≤ 60 caracteres) e descrição ≤ 155 caracteres. Entre parênteses, a contagem. A versão em planilha está em [`content/seo/metadados.csv`](../content/seo/metadados.csv).

| Rota | Title | Description | Palavra-chave |
| --- | --- | --- | --- |
| `/` | Seminário Teológico Batista Nacional em Goiás \| SETEBAN-GO (58) | SETEBAN-GO: seminário da CBN-GO desde 1982. Bacharel Livre em Teologia com aulas presenciais em Goiânia, Anápolis e Rio Verde. Teologia ao seu alcance. (151) | seminário teológico goiás |
| `/o-seminario` | O Seminário \| SETEBAN-GO (24) | SETEBAN-GO: Seminário Teológico Batista Nacional de Goiás, mantido pela CBN-GO desde 1982. Formação teológica em Goiânia, Anápolis e Rio Verde. (143) | seminário batista nacional goiás |
| `/o-seminario/historia` | Nossa história \| SETEBAN-GO (27) | A história do SETEBAN-GO desde 1982: um seminário nascido com a CBN em Goiás para formar aqui os pastores e líderes do trabalho batista nacional. (145) | história do seteban go |
| `/o-seminario/declaracao-de-fe` | Declaração de Fé \| SETEBAN-GO (29) | O SETEBAN-GO adota integralmente a confissão de fé dos Batistas Nacionais: Escrituras, Deus Trino, salvação pela graça, igreja e ordenanças. (140) | declaração de fé batista nacional |
| `/o-seminario/diretoria` | Diretoria e liderança \| SETEBAN-GO (34) | Diretoria do SETEBAN-GO: diretor da sede, coordenação pedagógica, diretores das extensões e o CONAD, conselho que administra os seminários em Goiás. (148) | diretoria seteban go |
| `/o-seminario/unidades` | Unidades em Goiânia, Anápolis e Rio Verde \| SETEBAN-GO (54) | Unidades do SETEBAN-GO: sede e extensões Renovo e Filadélfia em Goiânia, além de Anápolis e Rio Verde. Endereços, dias de aula e contatos. (138) | seminário teológico anápolis |
| `/cursos` | Cursos de Teologia \| SETEBAN-GO (31) | Cursos do SETEBAN-GO: Bacharel Livre em Teologia, com 36 disciplinas e Projeto Final e aulas presenciais em Goiânia, Anápolis e Rio Verde. (138) | curso de teologia em goiás |
| `/cursos/bacharel-livre-em-teologia` | Bacharel Livre em Teologia \| SETEBAN-GO (39) | Bacharel Livre em Teologia do SETEBAN-GO: 36 disciplinas e Projeto Final, com aulas presenciais em Goiânia, Anápolis e Rio Verde. (129) | curso de teologia batista nacional goiânia |
| `/matriculas` | Matrículas e pré-inscrição \| SETEBAN-GO (39) | Faça a pré-inscrição no Bacharel Livre em Teologia do SETEBAN-GO. A secretaria orienta sobre documentos, investimento e a unidade mais perto de você. (149) | matrícula curso de teologia goiânia |
| `/blog` | Blog e agenda \| SETEBAN-GO (26) | Blog do SETEBAN-GO: artigos, avisos, eventos, formaturas e a vida acadêmica do Seminário Teológico Batista Nacional de Goiás. (125) | seteban go blog |
| `/blog/[slug]` | {título da postagem} \| SETEBAN-GO | {resumo da postagem, até 155 caracteres}; `og:type` = `article` e JSON-LD `BlogPosting` | definida por postagem |
| `/contato` | Contato e localização \| SETEBAN-GO (34) | Fale com o SETEBAN-GO: WhatsApp (62) 98163-1570, e-mail da secretaria e endereço da sede na Av. Independência, 4565, Setor Central, Goiânia. (140) | seteban go contato |

Páginas utilitárias (Política de Privacidade, LGPD) levam `<meta name="robots" content="noindex, follow">`.

---

## 4. OpenGraph e Twitter (Facebook, WhatsApp, X)

Toda página imprime, com os valores da tabela acima:

| Tag | Valor |
| --- | --- |
| `og:locale` | `pt_BR` |
| `og:type` | `website`, ou `article` em História, Declaração de Fé e postagens do blog |
| `og:site_name` | `SETEBAN-GO` |
| `og:title`, `og:description`, `og:url` | Título completo, descrição e URL canônica da página |
| `og:image` | `https://seteban.cbngo.org.br/brand/share/seteban-go-share.png` (padrão). Postagens do blog usam a capa da postagem em 1200×630 |
| `og:image:width` / `og:image:height` | `1200` / `630`, só para a imagem padrão |
| `og:image:alt` | "SETEBAN-GO — Teologia ao seu alcance. Bacharel Livre em Teologia em Goiânia, Anápolis e Rio Verde." |
| `twitter:card` | `summary_large_image` |
| `twitter:title`, `twitter:description`, `twitter:image`, `twitter:image:alt` | Os mesmos valores do OpenGraph |
| `<link rel="canonical">` | URL absoluta da página, sem parâmetros (ex.: `?unidade=`) |

Exemplos completos e prontos: [`head-exemplos/home.html`](../content/seo/head-exemplos/home.html) e [`head-exemplos/bacharel-livre.html`](../content/seo/head-exemplos/bacharel-livre.html).

### Imagem padrão de compartilhamento

[`resources/brand/share/seteban-go-share.png`](../resources/brand/share/seteban-go-share.png), **1200 × 630 px**, gerada em SVG a partir do **logotipo oficial extraído do Manual de Identidade Visual**. A fonte editável é `seteban-go-share.svg`.
- Fundo Azul Profundo, logotipo horizontal branco, slogan "Teologia ao seu alcance", linha com curso e cidades, e fio Vermelho Chama.
- Margem de segurança de 60 px, para o recorte quadrado do WhatsApp.

Detalhes em [`resources/brand/README.md`](../resources/brand/README.md).

---

## 5. Dados estruturados (JSON-LD)

> **Dados do painel (#35):** com `CONTENT_SOURCE=database`, o site refaz em tempo de execução, a partir do painel, o `contactPoint`, o `sameAs`, o endereço e os `department` da organização, além do `hasCourseInstance` (unidades e horários) de cada curso. Os arquivos de `content/seo/jsonld/` continuam como base e contingência.

Gerados por `scripts/build-seo.py` a partir de `content/dados/`. Nenhum dado desconhecido é inventado.

| Página | Blocos |
| --- | --- |
| `/` | `WebSite` + `EducationalOrganization` |
| `/o-seminario/unidades` e `/contato` | `BreadcrumbList` + `EducationalOrganization` |
| `/cursos/bacharel-livre-em-teologia` | `BreadcrumbList` + `Course` |
| Demais páginas | `BreadcrumbList` |
| `/blog/[slug]` | `BreadcrumbList` + `BlogPosting` (Fase 4, com dados de cada postagem) |

**`EducationalOrganization`** (`jsonld/organizacao.json`):
- nome oficial e nomes alternativos (SETEBAN-GO, STBN-GO);
- logotipo, imagem, data de fundação (1982-08) e CNPJ (`taxID`);
- endereço da sede e `contactPoint` de admissões (WhatsApp e e-mail da secretaria);
- redes (`sameAs`) e mantenedora (`parentOrganization`: CBN-GO, `cbngo.org.br`);
- as 4 extensões como `department`, com endereço e telefone quando conhecido.

**`Course`** (`jsonld/curso-bacharel-livre-em-teologia.json`):
- nome, descrição e `provider` ligado à organização pelo `@id`;
- uma `CourseInstance` por unidade (`courseMode: Onsite`, local e endereço);
- `courseSchedule` semanal nas unidades com horário conhecido (sede, Renovo e Filadélfia);
- **Duração (`timeToComplete`), carga horária (`numberOfCredits`) e pré-requisitos** entram sozinhos quando a coordenação preencher `cursos.json` (#11). Hoje ficam de fora.

**Telefones** no formato internacional (`+5562…`), e **`WebSite` sem `SearchAction`**, porque o site não tem busca interna (mesma decisão do portal da CBN-GO).

---

## 6. sitemap.xml e robots.txt (Fase 4)

- `sitemap.xml` gerado pela aplicação com as rotas de `paginas.json` (menos o modelo `/blog/[slug]`), mais uma entrada por postagem publicada, com `<lastmod>` da última alteração.
- A antiga seção `/noticias` virou `/blog` (#34). `/noticias` e `/noticias/{slug}` respondem **301** para `/blog` e `/blog/{slug}`, preservando links já compartilhados; nenhuma URL `/noticias` entra no sitemap.
- `robots.txt`:

```
User-agent: *
Allow: /
Disallow: /matriculas?*
Sitemap: https://seteban.cbngo.org.br/sitemap.xml
```

- No ambiente de **staging** (`*.hostingersite.com`), `robots.txt` com `Disallow: /` e `X-Robots-Tag: noindex`, para a cópia de teste não competir com o site oficial.

---

## 7. Checklist de lançamento (issues #21 e #25)

- [ ] Confirmar o subdomínio e atualizar `base_url`; rodar `build-seo.py` e `check-content.py`.
- [ ] Publicar a imagem de compartilhamento em `/brand/share/` e o logotipo em `/brand/`.
- [ ] Search Console: verificar a propriedade, enviar o `sitemap.xml` e acompanhar "Melhorias" (trilhas, curso, organização).
- [ ] Reexecutar o **Teste de pesquisa aprimorada** com a URL real da Home e do curso.
- [ ] Perfil da Empresa no Google: sede e extensões, com o mesmo endereço e telefone do JSON-LD.
- [ ] Testar o compartilhamento de um link no WhatsApp e no Facebook ([Sharing Debugger](https://developers.facebook.com/tools/debug/)).
- [ ] Bing Webmaster Tools: importar do Search Console.
- [ ] Acompanhar no Search Console as buscas por "faculdade…" (§2), sem usar o termo no site.

---

## 8. Resultados da validação (2026-12-07)

Testes feitos com o **código colado** nas ferramentas, porque o site ainda não está publicado:

| Ferramenta | Conteúdo testado | Resultado |
| --- | --- | --- |
| [Teste de pesquisa aprimorada do Google](https://search.google.com/test/rich-results) | `<head>` do curso: `BreadcrumbList` + `Course`, com uma turma com horário e uma sem | ✅ **2 itens válidos**: "Indicadores de localização atual" (trilha) e "Item da lista de cursos" (Bacharel Livre em Teologia), sem avisos |
| Teste de pesquisa aprimorada do Google | Home: `WebSite` + `EducationalOrganization` completos | ✅ **4 itens válidos**: "Organização" e "Empresas locais" (sede, Renovo, Filadélfia). Um primeiro teste acusou "image ausente (opcional)" nas extensões, o que foi corrigido; o reteste saiu **sem avisos** |
| [Schema Markup Validator](https://validator.schema.org/) | `Course` completo (5 turmas) + as 10 `BreadcrumbList` | ✅ **0 erros, 0 avisos, 11 itens** |
| `scripts/check-content.py` | 12 rotas, 6 textos, JSON-LD, planilha e imagem | ✅ válido |

Observações:
- Anápolis e Rio Verde aparecem no JSON-LD (como `department` e `CourseInstance`) sem telefone nem horário, porque esses dados ainda não existem (#11).
- Depois do lançamento, refazer o teste com as **URLs reais** (§7): o Google também confere se as imagens e os links respondem.
