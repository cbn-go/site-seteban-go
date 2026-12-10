# SETEBAN-GO — Sitemap, Jornada do Aluno e Personas Acadêmicas

> **Referência:** [GitHub Issue #3](https://github.com/cbn-go/site-seteban-go/issues/3) (Sub-issue 1.2)  
> **Fonte da verdade de oferta/unidades:** [`levantamento-institucional-seteban-go.md`](./levantamento-institucional-seteban-go.md) (formulário Notion)  
> **Consolidado em:** 2026-11-26  
> **Slogan de conversão:** “Teologia ao seu alcance.”

Documento de planejamento de informação e conversão para o site oficial. Substitui a lista preliminar de cursos da issue #3 pela oferta confirmada no levantamento institucional.

---

## Premissas

1. **Oferta acadêmica publicada no MVP:** Bacharel Livre em Teologia (36 disciplinas + Projeto Final). Quadro docente ainda em composição — o site não lista professores nominais no lançamento.
2. **Unidades / polos (formulário):**
   - Sede — Goiânia (IV Igreja Batista)
   - Extensão Renovo — Goiânia
   - Extensão Filadélfia — Goiânia
   - Extensão Anápolis (endereço/diretor confirmados; canais de contato ainda parciais)
   - Extensão Rio Verde (endereço/diretor confirmados; canais ainda parciais)
3. **Fora do sitemap MVP (até o formulário/secretaria validar):** páginas “Teologia Básica”, “Teologia Média” ou “semipresencial” como cursos distintos — não constam no levantamento.
4. **CTA primário do site:** inscrição / matrícula via formulário + WhatsApp da secretaria `(62) 98163-1570`.
5. **CTA secundário:** falar com a secretaria (WhatsApp / e-mail `secretaria@setebango.com.br`).

---

## 1. Sitemap (árvore de navegação)

### 1.1 Diagrama

```mermaid
flowchart TB
  HOME["/"] --> QUEM["/o-seminario"]
  HOME --> CURSOS["/cursos"]
  HOME --> MAT["/matriculas"]
  HOME --> BLOG["/blog"]
  HOME --> CONT["/contato"]

  QUEM --> HIST["/o-seminario/historia"]
  QUEM --> FE["/o-seminario/declaracao-de-fe"]
  QUEM --> DIR["/o-seminario/diretoria"]
  QUEM --> UNID["/o-seminario/unidades"]

  UNID --> SEDE["Sede Goiânia"]
  UNID --> REN["Extensão Renovo"]
  UNID --> FIL["Extensão Filadélfia"]
  UNID --> ANA["Extensão Anápolis"]
  UNID --> RV["Extensão Rio Verde"]

  CURSOS --> BACH["/cursos/bacharel-livre-em-teologia"]
  BACH --> GRADE["Grade curricular"]
  BACH --> MOD["Modalidade e horários por unidade"]

  MAT --> INFO["Prazos, investimento, documentos"]
  MAT --> FORM["Formulário de inscrição"]
  MAT --> WPP["Atalho WhatsApp secretaria"]

  NOT --> LISTA["Listagem"]
  NOT --> POST["Post / evento individual"]

  CONT --> MSG["Formulário de mensagem"]
  CONT --> MAPA["Mapas / endereços"]
  CONT --> REDES["Instagram · Facebook · PIX"]
```

### 1.2 Inventário de URLs (MVP)

| URL | Página | Objetivo |
| --- | --- | --- |
| `/` | Home | Apresentar marca, missão em uma frase, CTA inscrição, destaques de curso e unidades |
| `/o-seminario` | O Seminário (hub) | Visão geral institucional + links para subpáginas |
| `/o-seminario/historia` | História | Linha do tempo desde 1982, pioneiros, marcos |
| `/o-seminario/declaracao-de-fe` | Declaração de Fé | Ênfases teológicas + links oficiais CBN |
| `/o-seminario/diretoria` | Diretoria | CONAD, diretor da sede, coordenação pedagógica |
| `/o-seminario/unidades` | Unidades e extensões | Cards/listas das 5 unidades com endereço e (quando houver) contato |
| `/cursos` | Cursos (hub) | Entrada única para a oferta publicada |
| `/cursos/bacharel-livre-em-teologia` | Bacharel Livre em Teologia | Grade, horários por unidade, CTA matrícula |
| `/matriculas` | Matrículas / processo seletivo | Prazos, investimento, documentos, formulário |
| `/blog` | Blog e agenda | Artigos, avisos, aulas inaugurais, formaturas e eventos |
| `/blog/categoria/[slug]` | Categoria do blog | Postagens de uma categoria (avisos, eventos, artigos, formaturas) |
| `/blog/[slug]` | Postagem | Conteúdo individual |
| `/contato` | Contato e localização | Formulário, mapas, WhatsApp, redes, PIX |

**Páginas utilitárias (rodapé, não no menu principal):** Política de Privacidade, Aviso Legal / LGPD (formulário), Downloads (estatuto/manual CBN — links externos).

### 1.3 Navegação sugerida

**Barra utilitária (acima do header):** Portal do aluno e professor ↗ (externo: [Edumax](https://setebango.edumax.net.br/adm/), abre em nova aba)

**Header (primário):** Início · O Seminário · Cursos · Matrículas · Blog · Contato · **[Inscreva-se]**

**Footer:** Portal do aluno e professor ↗ · Unidades (resumo) · WhatsApp · Instagram · Facebook · CNPJ · Mantenedora CBN-GO · PIX (taxas)

---

## 2. Personas acadêmicas

### Persona 1 — Vocacionado ministerial

| Atributo | Perfil |
| --- | --- |
| Quem é | Jovem ou adulto chamado ao pastorado, missões ou capelania |
| Motivação | Formação sólida na Palavra, com vida no Espírito, para servir à igreja batista nacional |
| Dores | Não sabe se consegue conciliar trabalho + estudos noturnos; dúvida sobre investimento e polo mais próximo |
| Objeções | “É reconhecido?”, “Cabe na minha rotina?”, “Serve para ordenação?” |
| Conteúdo que busca | História e identidade doutrinária, grade, horários por unidade, CTA claro de inscrição |
| Canal preferido | WhatsApp da secretaria + Instagram `@seteban_go` |
| CTA ideal | “Quero me inscrever” → `/matriculas` |

### Persona 2 — Líder leigo / obreiro

| Atributo | Perfil |
| --- | --- |
| Quem é | Membro atuante (escola bíblica, louvor, diaconato, evangelismo) buscando aprofundamento |
| Motivação | Teologia ao alcance, sem deixar a igreja local |
| Dores | Medo de “curso só para pastores”; distância; carga horária |
| Objeções | “Preciso de bacharel completo?”, “Tem polo perto de mim?” |
| Conteúdo que busca | Unidades/extensões, horários (noite / sexta–sábado), valores, declaração de fé |
| Canal preferido | Página de unidades + WhatsApp |
| CTA ideal | “Falar com a secretaria” → WhatsApp; secundário → inscrição |

### Persona 3 — Pastor / igreja parceira

| Atributo | Perfil |
| --- | --- |
| Quem é | Pastor ou liderança recomendando membros; igreja buscando capacitação local |
| Motivação | Confiança doutrinária (CBN), proximidade geográfica, parceria com extensões |
| Dores | Validar alinhamento teológico; indicar o polo certo; acompanhar prazos de matrícula |
| Objeções | “É o SETEBAN da CBN-GO (não o STBG)?”, “Como indicar um aluno?” |
| Conteúdo que busca | Declaração de Fé, diretoria/CONAD, unidades, página de matrículas com documentos |
| Canal preferido | E-mail institucional + WhatsApp secretaria |
| CTA ideal | “Indicar / matricular aluno” → `/matriculas`; “Falar conosco” → `/contato` |

---

## 3. Jornada de conversão (acesso → inscrição)

```mermaid
flowchart LR
  A[Descoberta<br/>Google / Instagram / indicação pastoral] --> B[Home ou Cursos]
  B --> C{Precisa de confiança?}
  C -->|Sim| D[O Seminário<br/>História / Fé / Diretoria]
  C -->|Não| E[Bacharel Livre<br/>grade e horários]
  D --> E
  E --> F[Escolher unidade]
  F --> G[Matrículas]
  G --> H{Canal}
  H -->|Formulário| I[Lead na secretaria]
  H -->|WhatsApp| I
  I --> J[Orientação / documentos / pagamento PIX]
  J --> K[Matrícula confirmada]
```

### Etapas e métricas-alvo (qualitativas)

| Etapa | Página(s) | Ação do usuário | Sucesso |
| --- | --- | --- | --- |
| 1. Descoberta | Home, Blog, Instagram | Entende a proposta em &lt; 10 s | CTA visível sem scroll excessivo no mobile |
| 2. Confiança | História, Fé, Diretoria | Confirma identidade CBN / SETEBAN-GO | Tempo na página + clique para Cursos |
| 3. Oferta | Bacharel Livre | Vê grade e horários do polo | Clique “Inscreva-se” ou “WhatsApp” |
| 4. Decisão | Matrículas | Envia formulário ou inicia conversa | Lead capturado |
| 5. Matrícula | Off-site (secretaria) | Documentos + PIX CNPJ | Aluno matriculado |

---

## 4. Mapa de CTAs por página

| Página | CTA primário | CTA secundário | Observação |
| --- | --- | --- | --- |
| Home | Inscreva-se → `/matriculas` | WhatsApp secretaria | Hero enxuto: marca + slogan + 1 frase + CTAs; sem cards de agenda no 1º viewport |
| O Seminário (hub) | Ver cursos | Conhecer unidades | |
| História | Quero estudar teologia | Falar com a secretaria | |
| Declaração de Fé | Ver curso | Downloads CBN (externo) | Reforça Persona 3 |
| Diretoria | Falar conosco | Inscreva-se | |
| Unidades | Inscreva-se neste polo → `/matriculas?unidade=` | WhatsApp / telefone da unidade (quando houver) | Anápolis/Rio Verde: WhatsApp sede até completar dados |
| Cursos (hub) | Bacharel Livre | WhatsApp | Uma oferta no MVP |
| Bacharel Livre | Inscreva-se | Ver unidades / horários | Grade completa visível |
| Matrículas | Enviar inscrição (form) | WhatsApp | PIX CNPJ 86.919.412/0001-45 |
| Blog | Inscrições abertas (quando aplicável) | Ler mais | Postagens de aula inaugural / formatura |
| Contato | Enviar mensagem | WhatsApp + mapas | Instagram / Facebook no rodapé da seção |

**Microcopy sugerida (primário):** “Inscreva-se” / “Quero me matricular”  
**Microcopy sugerida (secundário):** “Falar no WhatsApp”  
**Evitar no hero:** múltiplos CTAs equivalentes, badges flutuantes, lista de eventos.

---

## 5. Conteúdo mínimo por página (para a fase de redação — issue #10)

| Página | Blocos essenciais |
| --- | --- |
| Home | Marca SETEBAN-GO · slogan · missão em 1 frase · CTA · destaque Bacharel Livre · atalho Unidades · prova social (depoimento — *a obter*) |
| História | Narrativa 1982 · pioneiros · linha do tempo · diferenciação STBG |
| Declaração de Fé | 5 ênfases · link Manual / Declaração CBN |
| Diretoria | Pr. Lucas Meireles · Pr. Delano · CONAD resumido |
| Unidades | 5 unidades · endereço · horário (sede/Renovo/Filadélfia) · lacunas Anápolis/Rio Verde explícitas até completar |
| Bacharel Livre | Objetivo do curso · grade · modalidades por unidade (noite sede; sexta/sábado extensões Goiânia) |
| Matrículas | Passo a passo · documentos · investimento (*a confirmar com secretaria*) · form · WhatsApp · PIX |
| Contato | Form · WhatsApp · e-mails · redes · mapa sede |

---

## 6. Lacunas que afetam o sitemap / conversão

Herdadas do levantamento (#2) e relevantes para #3:

1. Investimento / valores e calendário oficial de matrículas — **não constam no formulário**; secretaria deve validar antes da redação de `/matriculas`.
2. Contatos completos Anápolis e Rio Verde.
3. Depoimentos de alunos/egressos para Home.
4. Ativos visuais (logo, fotos) para páginas institucionais.
5. Confirmar se Aparecida de Goiânia aparece como unidade distinta ou permanece sob a sede.

---

## Critérios de aceite (Issue #3) — checklist

- [x] Sitemap (diagrama + inventário de URLs) com seções planejadas, alinhado ao formulário
- [x] Três personas mapeadas (vocacionado, líder leigo, pastor/igreja parceira)
- [x] CTAs por página definidos para conduzir à inscrição
- [x] Fluxo de conversão (descoberta → matrícula) documentado
- [ ] Sitemap **aprovado** pela diretoria / CONAD / secretaria (aprovação humana)
