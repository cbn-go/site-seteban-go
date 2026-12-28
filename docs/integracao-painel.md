# Integração com o painel da CBN-GO: conteúdo do site

> **Issues:** [#35](https://github.com/cbn-go/site-seteban-go/issues/35) · Épico [#33](https://github.com/cbn-go/site-seteban-go/issues/33)
> **Contrato do banco:** `cbn-go/portal-cbngo-admin` → `docs/integracao-seteban.md` (tabelas `seteban_*` e usuário `seteban_site_leitura`)

O site lê do banco compartilhado com o painel as **unidades**, os **horários**, os **cursos** e as **disciplinas**, os **valores** e o **contato**. O painel é o dono do schema e o único que escreve. O site só faz `SELECT`.

## Como ligar

No `.env` do site (nunca versionado):

```env
CONTENT_SOURCE=database
CONTENT_CACHE_TTL=300
CONTENT_MEDIA_URL=https://painel.cbngo.org.br/storage/seteban
DB_DATABASE=u579305537_cbngo
DB_READ_USERNAME=u579305537_seteban_leitura
DB_READ_PASSWORD=<senha>
# Azure Database for MySQL: host remoto + TLS
# DB_HOST=mysql-cbngo-prd-wus2.mysql.database.azure.com
# DB_SSL_CA=/etc/pki/tls/certs/ca-bundle.crt
```

- `DB_READ_HOST`, `DB_READ_PORT` e `DB_READ_DATABASE` herdam `DB_HOST`, `DB_PORT` e `DB_DATABASE` quando ficam vazios.
- Esse usuário é **diferente** do `seteban_site`, que só grava inscrições.
- **Para voltar:** `CONTENT_SOURCE=files`. O site volta na hora para os JSON de `content/dados/`.

## Cache e contingência

| Situação | O que o site usa |
| --- | --- |
| Cache com menos de `CONTENT_CACHE_TTL` segundos | O cache, sem consultar o banco |
| Cache vencido, mesma `seteban_conteudo_versao` | O cache, renovado (só uma consulta pequena) |
| Cache vencido, versão nova | Relê tudo do banco e grava um cache novo |
| Banco fora do ar, com cache | O último cache, mesmo vencido |
| Banco fora do ar, sem cache | Os JSON de `content/dados/` |

- **Cache:** `storage/cache/conteudo/snapshot.json`. Pode ser apagado a qualquer momento: a próxima visita recria.
- **Log de falhas:** `storage/logs/content.log` (sem senhas).
- Uma alteração salva no painel aparece no site em até `CONTENT_CACHE_TTL` segundos (5 minutos no padrão).

## O que vem do painel e onde aparece

| Painel | Site |
| --- | --- |
| Unidades (ativas) e foto | `/o-seminario/unidades`, Home, Contato, curso, formulário de matrícula, JSON-LD `department` |
| Horários de aula | Unidades, curso, Home e JSON-LD `courseSchedule`. Sem horário: "Horário a confirmar com a secretaria" |
| Horários de atendimento | Texto de atendimento da unidade |
| Cursos (ativos) e disciplinas | `/cursos`, `/cursos/{slug}`, formulário de matrícula |
| Valores (com "Exibir valores no site" ligado) | Bloco "Investimento" do curso. Desligado: "Consulte a secretaria" |
| Contato e redes | Cabeçalho, rodapé, Contato, botões de WhatsApp, JSON-LD `contactPoint` e `sameAs` |
| E-mails de destino | Formulário de contato (`email_contato`) e pré-inscrição (`email_inscricoes`), com prioridade sobre `MAIL_TO_SECRETARIA` |
| Link do portal do aluno | Botão "Portal", com prioridade sobre `PORTAL_URL` |
| Blog: postagens, categorias e slugs antigos | `/blog`, `/blog/categoria/{slug}`, `/blog/{slug}`, bloco "Do blog" da Home, `/blog/feed.xml` e `/sitemap.xml` |

Os textos institucionais (história, missão, declaração de fé) continuam em `content/*.md`.

## Blog (#36)

**Endereços**
- `/blog`: lista com 9 postagens por página (`?pagina=2`, …), mais recentes primeiro.
- `/blog/categoria/{slug}`: só as categorias que têm postagem visível; as outras dão 404.
- `/blog/{slug}`: postagem com capa, autor, data, botões de compartilhar e "Leia também".
- `/blog/feed.xml`: RSS com as 20 últimas.
- `/sitemap.xml`: páginas, cursos, categorias e postagens (com `lastmod`).

**O que aparece.** Segue a mesma regra do painel: `publicado`, ou `agendado` cuja data já chegou. A data é conferida a cada acesso, então um agendamento entra no ar na hora marcada mesmo com o cache válido. Rascunho e agendamento futuro dão 404. Um slug antigo de uma postagem publicada redireciona (301) para o atual.

**Corpo.** O painel já limpa o HTML ao salvar, e o site limpa de novo antes de gravar o cache (`BlogHtmlSanitizer`). Só passam tags editoriais e embeds do YouTube.

**Pré-visualizar.** O botão do painel abre `/blog/{slug}?preview_id=…&expires=…&signature=…`.
- O site confere a assinatura com `SETEBAN_PREVIEW_SECRET`. **O valor tem que ser o mesmo nos dois `.env`.** No painel ele precisa estar preenchido; vazio, o painel assina com o `APP_KEY` e o site recusa.
- A prévia lê o banco direto (sem cache) e sai com `noindex` e `Cache-Control: no-store`.
- Link vencido ou adulterado dá 404.

**Sem painel.** Com `CONTENT_SOURCE=files`, ou com o banco fora e sem cache, a lista mostra "Em breve novas postagens", a Home esconde o bloco "Do blog" e as postagens dão 404.
