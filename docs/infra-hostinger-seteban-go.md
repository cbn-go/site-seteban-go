# SETEBAN-GO — Especificação Técnica Hostinger

> **Referência:** [GitHub Issue #4](https://github.com/cbn-go/site-seteban-go/issues/4) (Sub-issue 1.3)  
> **Conta / SSH:** host local `cbn-go` (`~/.ssh/config`)  
> **Validado em:** 2026-11-26 via SSH  
> **Regra:** este documento **não** contém senhas, chaves privadas nem valores de `.env`. Segredos ficam no hPanel, no gerenciador de senhas e em GitHub Secrets.

---

## 1. Acesso SSH / SFTP

| Campo | Valor |
| --- | --- |
| Alias SSH (máquina local) | `cbn-go` |
| HostName | `82.180.153.107` |
| Porta | `65002` |
| Usuário | `u579305537` |
| IdentityFile (local) | `~/.ssh/id_rsa` |
| Hostname do servidor | `br-asc-web816.main-hosting.eu` |
| Home | `/home/u579305537` |
| Painel | Hostinger hPanel (`platform: hostinger`) |
| Edge / CDN | `server: hcdn` (HTTP/2) |

```bash
ssh cbn-go
# SFTP equivalente: sftp -P 65002 u579305537@82.180.153.107
```

**CI/CD (GitHub Actions):** usar as mesmas credenciais via Secrets (`HOSTINGER_HOST`, `HOSTINGER_PORT`, `HOSTINGER_USER`, `HOSTINGER_SSH_KEY`). Preferir chave dedicada de deploy (não reutilizar chave pessoal, se possível). Já existem chaves locais com prefixo `cbngo_*_deploy` / `cbn_github_deploy` — avaliar reaproveitamento ou emitir uma `seteban_hostinger_deploy`.

---

## 2. Matriz PHP (compatibilidade)

### 2.1 Versões

| Item | Estado |
| --- | --- |
| Seletor padrão da conta (`~/.cl.selector/defaults.cfg`) | **PHP 8.1** |
| Binário CLI padrão (`php -v`) | PHP **8.1.34** |
| PHP 8.2 disponível | **8.2.36** (`/opt/alt/php82/usr/bin/php`) |
| PHP 8.3 disponível | **8.3.37** (`/opt/alt/php83/usr/bin/php`) |
| PHP 8.4 / 8.5 | Disponíveis no seletor (não alvo do MVP) |
| Alvo da issue #4 | **PHP 8.2 ou 8.3** no site SETEBAN (hPanel → PHP Configuration) |

**Ação pendente:** ao criar/associar o domínio do SETEBAN, selecionar **8.2** ou **8.3** no hPanel (não deixar o default 8.1).

### 2.2 Extensões obrigatórias (issue #4)

Testadas em PHP **8.2** e **8.3** no servidor:

| Extensão | PHP 8.2 | PHP 8.3 |
| --- | --- | --- |
| `openssl` | OK | OK |
| `pdo_mysql` | OK | OK |
| `mbstring` | OK | OK |
| `curl` | OK | OK |
| `json` | OK | OK |
| `ctype` | OK | OK |
| `fileinfo` | OK | OK |

Extras úteis presentes no seletor 8.2/8.3: `gd`, `imagick`, `intl`, `redis`, `zip`, `opcache`, etc.

### 2.3 Limites / opções relevantes (seletor 8.2)

Valores observados em `~/.cl.selector/alt_php82.cfg` (conta; podem variar por site):

- `memory_limit=1536M`
- `max_execution_time=360` / `max_input_time=360`
- `upload_max_filesize` / `post_max_size` elevados no seletor 8.2
- Funções desabilitadas incluem `exec`, `shell_exec`, `passthru`, `system`, `symlink`, `link`, …  
  → deploy e scripts não devem depender dessas funções em runtime web.

Timezone no seletor 8.3 custom: `America/Sao_Paulo` (alinhado aos outros projetos CBN-GO).

---

## 3. Domínios e estrutura de diretórios

### 3.1 Domínios atuais na conta

| Domínio / site | Uso observado |
| --- | --- |
| `cbngo.org.br` | Site institucional CBN-GO (app PHP com `public` + `public_html`) |
| `cbngo.com.br` | `public_html` |
| `painel.cbngo.org.br` | Painel (Laravel-like; `public_html` + app fora do docroot) |
| `media.cbngo.org.br` | Mídia |
| `*.hostingersite.com` | Sites staging Hostinger (ex.: `peachpuff-ant-612575` com `public_html` quase vazio) |

**Não há** pasta/domínio `seteban*` nesta conta ainda.

### 3.2 Padrão recomendado para o SETEBAN (igual aos sites CBN-GO)

```
/home/u579305537/domains/<dominio-seteban>/
├── app/                 # (ou src/) código fora do docroot quando stack full
├── ...
├── public/              # assets + front controller (opcional, espelho)
└── public_html/         # ← document root do hPanel
    ├── index.php
    ├── .htaccess
    └── ...
```

Requisitos da issue:

1. Código-fonte **fora** do que é servido publicamente quando a stack tiver pastas sensíveis (`.env`, `vendor` config, templates Blade, etc.).
2. Document root do domínio apontando para `public_html/` (conteúdo equivalente a `public/`).
3. `.htaccess` no docroot com front controller + headers de segurança (padrão já usado em `cbngo.org.br` / `painel`).

### 3.3 Domínio do site SETEBAN

| Item | Status |
| --- | --- |
| Domínio definitivo (ex.: `setebango.com.br`, subdomínio CBN-GO, etc.) | **A definir / criar no hPanel** |
| Staging `*.hostingersite.com` | Conta já tem slots; pode reutilizar um vazio para MVP |
| DNS / SSL | Após criar o site no hPanel (Let's Encrypt — issue #24) |

---

## 4. E-mail / SMTP

### 4.1 Alvo (issue #4)

| Campo | Valor esperado |
| --- | --- |
| Host SMTP | `smtp.hostinger.com` |
| Porta / criptografia | `465` SSL ou `587` TLS |
| Conta | E-mail institucional SETEBAN (ex. alinhado a `secretaria@setebango.com.br` do levantamento) |
| Uso | Notificações do formulário de inscrição |

### 4.2 Observado na conta (sem segredos)

- Relay local `~/.msmtprc`: `127.0.0.1:125`, `from` no formato `u579305537@srv816.main-hosting.eu`.
- Projetos irmãos usam `MAIL_*` em `.env` (exemplo público: `MAIL_MAILER=log` / from `contato@cbngo.com.br` no `.env.example` de `cbngo.org.br`).

### 4.3 Variáveis de ambiente (nomes apenas)

Documentar no `.env.example` do projeto SETEBAN (valores só em produção / Secrets):

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_ENCRYPTION=ssl
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=secretaria@setebango.com.br
MAIL_FROM_NAME="SETEBAN-GO"
```

**Ação pendente:** criar a caixa de e-mail no hPanel (Hostinger Email / Titan, conforme o plano) e testar envio SMTP antes do go-live do formulário.

---

## 5. Publicação / CI-CD

| Método | Uso |
| --- | --- |
| SSH/SFTP porta `65002` | Deploy automatizado (GitHub Actions — epic #22 / issue #23) |
| Destino | `~/domains/<dominio-seteban>/` com sync para `public_html/` |
| Segredos GitHub | `HOSTINGER_HOST`, `HOSTINGER_PORT`, `HOSTINGER_USER`, `HOSTINGER_SSH_KEY` (+ path remoto) |

Não versionar chaves privadas neste repositório.

---

## 6. Checklist de aceite (Issue #4)

- [x] Acesso SSH `cbn-go` validado
- [x] Matriz PHP: 8.2/8.3 disponíveis; extensões obrigatórias OK
- [x] Padrão de diretórios documentado (espelhando CBN-GO)
- [x] SMTP Hostinger especificado (host/portas/vars)
- [x] Credenciais de acesso descritas **sem** vazar segredos (alias SSH + Secrets)
- [ ] Selecionar PHP 8.2 ou 8.3 no site SETEBAN (quando o domínio existir)
- [ ] Criar domínio/site SETEBAN (ou staging) nesta conta
- [ ] Criar e-mail institucional e validar SMTP
- [ ] Emitir/registrar chave de deploy e Secrets no GitHub Actions

---

## 7. Próximos passos sugeridos

1. Definir domínio oficial do SETEBAN e criar o website na Hostinger (mesma conta `u579305537`).
2. No hPanel: PHP **8.2** ou **8.3** + SSL.
3. Criar e-mail `secretaria@…` (ou o endereço canônico) e gravar SMTP nos Secrets / `.env` de produção.
4. Abrir issue/seguir #23 para o workflow SFTP/SSH usando o host `cbn-go`.
