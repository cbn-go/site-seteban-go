"""SETEBAN-GO — Validação do conteúdo do site (content/).

Confere, sem dependências externas:
  - textos Markdown: front matter completo, meta_description <= 160, rota no sitemap,
    sem HTML no corpo e títulos a partir de ##;
  - dados JSON: campos obrigatórios, slugs de unidade, CEP e horários;
  - grade: as 37 disciplinas de cursos.json e do modelo CSV são idênticas ao levantamento (§4.2);
  - SEO: paginas.json cobre o sitemap, title <= 60, description <= 155, JSON-LD com URLs da base,
    planilha em dia e imagem de compartilhamento 1200x630 (aviso se ainda não existir).

Uso (na raiz do repositório):  python -I scripts/check-content.py
Sai com código 1 se algo falhar. Referência: issues #10, #11 e #12.
"""
import csv
import io
import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
# Terminal do Windows (cp1252): troca o que não puder mostrar, em vez de quebrar
sys.stdout.reconfigure(errors='replace')
CONTENT = ROOT / 'content'
erros = []


def erro(onde, msg):
    erros.append(f'{onde}: {msg}')


def ler(p):
    return Path(p).read_text(encoding='utf-8')


# Rotas válidas: inventário de URLs do sitemap (issue #3)
sitemap = ler(ROOT / 'docs' / 'sitemap-jornada-personas.md')
rotas = set(re.findall(r'^\| `(/[^`]*)` \|', sitemap, re.M))

# 1) Markdown
REQ_MD = ['title', 'slug', 'meta_description', 'status', 'updated', 'sources']
mds = sorted(p for p in CONTENT.rglob('*.md') if p.name != 'README.md')
for p in mds:
    rel = p.relative_to(ROOT).as_posix()
    m = re.match(r'---\n(.*?)\n---\n(.*)', ler(p), re.S)
    if not m:
        erro(rel, 'sem front matter')
        continue
    fm = dict(re.findall(r'^(\w+):\s*(.*)$', m.group(1), re.M))
    corpo = m.group(2)
    falta = [k for k in REQ_MD if not fm.get(k)]
    if falta:
        erro(rel, f'faltam campos {falta}')
    desc = fm.get('meta_description', '').strip().strip('"')
    if len(desc) > 155:
        erro(rel, f'meta_description com {len(desc)} caracteres (máx. 155, issue #12)')
    if fm.get('slug', '').split('#')[0] not in rotas:
        erro(rel, f'slug {fm.get("slug")} fora do sitemap')
    if re.search(r'<[a-zA-Z!/][^>]*>', corpo):
        erro(rel, 'HTML no corpo')
    if re.search(r'^# ', corpo, re.M):
        erro(rel, 'título de nível 1 no corpo (o h1 vem do title)')

# 2) Disciplinas oficiais (levantamento §4.2)
lev = ler(ROOT / 'docs' / 'levantamento-institucional-seteban-go.md')
sec = lev[lev.index('### 4.2'):lev.index('## 5.')]
oficiais = [s.strip() for s in re.findall(r'^\d+\.\s+(.+?)\s*$', sec, re.M)]

# 3) JSON
try:
    unidades = json.loads(ler(CONTENT / 'dados' / 'unidades.json'))['unidades']
    cursos = json.loads(ler(CONTENT / 'dados' / 'cursos.json'))['cursos']
except (OSError, ValueError, KeyError) as e:
    erro('content/dados', f'JSON inválido ou ausente ({e})')
    unidades, cursos = [], []

slugs_unid = set()
for u in unidades:
    onde = f'unidades.json[{u.get("slug")}]'
    for k in ['slug', 'nome', 'tipo', 'endereco', 'cidade', 'uf', 'cep', 'fonte']:
        if not u.get(k):
            erro(onde, f'campo obrigatório vazio: {k}')
    slugs_unid.add(u.get('slug'))
    if u.get('tipo') not in ('sede', 'extensao'):
        erro(onde, 'tipo deve ser sede ou extensao')
    if not re.fullmatch(r'\d{5}-\d{3}', u.get('cep', '')):
        erro(onde, f'CEP fora do formato 00000-000: {u.get("cep")}')
    if u.get('vinculada_a') and u['vinculada_a'] not in {x.get('slug') for x in unidades}:
        erro(onde, f'vinculada_a aponta para unidade inexistente: {u["vinculada_a"]}')
    for a in u.get('aulas') or []:
        if not a.get('dias') or not set(a['dias']) <= {'seg', 'ter', 'qua', 'qui', 'sex', 'sab', 'dom'}:
            erro(onde, f'dias inválidos: {a.get("dias")}')
        for k in ('inicio', 'fim'):
            if not re.fullmatch(r'([01]\d|2[0-3]):[0-5]\d', a.get(k, '')):
                erro(onde, f'horário {k} inválido: {a.get(k)}')
        if a.get('inicio', '') >= a.get('fim', ''):
            erro(onde, f'aula termina antes de começar: {a}')
    if u.get('aulas') is None and not u.get('pendente'):
        erro(onde, 'sem horários e sem campo "pendente" explicando a lacuna')

for c in cursos:
    onde = f'cursos.json[{c.get("slug")}]'
    sem_pagina = c.get('pagina') is False
    obrigatorios = ['slug', 'nome', 'modalidade', 'objetivo', 'unidades', 'status', 'fontes']
    if not sem_pagina:
        obrigatorios.append('disciplinas')
    for k in obrigatorios:
        if not c.get(k):
            erro(onde, f'campo obrigatório vazio: {k}')
    for s in c.get('unidades', []):
        if s not in slugs_unid:
            erro(onde, f'unidade inexistente: {s}')
    disc = c.get('disciplinas', [])
    if sem_pagina:
        if not isinstance(disc, list):
            erro(onde, 'disciplinas deve ser uma lista')
        if not c.get('total_disciplinas'):
            erro(onde, 'campo obrigatório vazio: total_disciplinas')
        continue
    if [d.get('ordem') for d in disc] != list(range(1, len(disc) + 1)):
        erro(onde, 'ordem das disciplinas não é sequencial a partir de 1')
    n_disc = sum(1 for d in disc if d.get('tipo') == 'disciplina')
    if c.get('total_disciplinas') != n_disc:
        erro(onde, f'total_disciplinas={c.get("total_disciplinas")} mas há {n_disc} disciplinas')
    if c.get('slug') == 'bacharel-livre-em-teologia' and [d.get('nome') for d in disc] != oficiais:
        erro(onde, 'disciplinas diferentes do levantamento §4.2 (texto ou ordem)')
    md = CONTENT / 'cursos' / f'{c.get("slug")}.md'
    if not md.exists():
        erro(onde, f'falta o texto da página: {md.relative_to(ROOT).as_posix()}')

# 4) Modelo CSV da coordenação
csv_path = CONTENT / 'cursos' / 'modelo-grade-coordenacao.csv'
if csv_path.exists():
    bruto = csv_path.read_bytes()
    if not bruto.startswith(b'\xef\xbb\xbf'):
        erro('modelo-grade-coordenacao.csv', 'sem BOM UTF-8 (o Excel em PT-BR mostraria acentos errados)')
    linhas = list(csv.reader(io.StringIO(bruto.decode('utf-8-sig')), delimiter=';'))
    if linhas[0] != ['ordem', 'disciplina', 'semestre', 'carga_horaria', 'ementa']:
        erro('modelo-grade-coordenacao.csv', f'cabeçalho inesperado: {linhas[0]}')
    nomes_csv = [l[1] for l in linhas[1:] if l and l[0].isdigit()]
    if nomes_csv != oficiais:
        erro('modelo-grade-coordenacao.csv', 'disciplinas diferentes do levantamento §4.2')
else:
    erro('content/cursos', 'falta modelo-grade-coordenacao.csv')

# 5) SEO (issue #12)
avisos = []
SEO = CONTENT / 'seo'
try:
    cfg = json.loads(ler(SEO / 'config.json'))
    paginas = json.loads(ler(SEO / 'paginas.json'))['paginas']
except (OSError, ValueError, KeyError) as e:
    erro('content/seo', f'config.json/paginas.json inválido ou ausente ({e})')
    cfg, paginas = {}, []
base = cfg.get('base_url', '').rstrip('/')
cobertas = {p.get('rota') for p in paginas}
for r in sorted(rotas - cobertas):
    erro('paginas.json', f'rota do sitemap sem metadados: {r}')
for r in sorted(cobertas - rotas):
    erro('paginas.json', f'rota fora do sitemap: {r}')
csv_seo = SEO / 'metadados.csv'
planilha = {}
if csv_seo.exists():
    for l in list(csv.reader(io.StringIO(csv_seo.read_bytes().decode('utf-8-sig')), delimiter=';'))[1:]:
        if l:
            planilha[l[0]] = l
else:
    erro('content/seo', 'falta metadados.csv (rode scripts/build-seo.py)')
for p in paginas:
    onde = f'paginas.json[{p.get("rota")}]'
    for k in ['rota', 'nome', 'palavra_chave', 'intencao', 'og_type', 'jsonld']:
        if not p.get(k):
            erro(onde, f'campo obrigatório vazio: {k}')
    if p.get('texto'):
        if not (ROOT / p['texto']).exists():
            erro(onde, f'texto inexistente: {p["texto"]}')
            continue
        fm = dict(re.findall(r'^(\w+):\s*(.*)$', ler(ROOT / p['texto']).split('---')[1], re.M))
        titulo, desc = fm.get('title', ''), fm.get('meta_description', '').strip().strip('"')
        if fm.get('slug', '').split('#')[0] != p['rota']:
            erro(onde, f'slug do texto ({fm.get("slug")}) diferente da rota')
    else:
        titulo, desc = p.get('title', ''), p.get('description', '')
    completo = cfg.get('padrao_title', '{titulo}').format(titulo=titulo) if p.get('rota') != '/' else f'{titulo} | {cfg.get("site_name")}'
    if p.get('modelo'):
        continue
    if len(completo) > 60:
        erro(onde, f'title com {len(completo)} caracteres (máx. 60): {completo}')
    if not desc or len(desc) > 155:
        erro(onde, f'description com {len(desc)} caracteres (máx. 155)')
    if 'faculdade' in (completo + desc).lower():
        erro(onde, 'usa "faculdade": o curso é Bacharel Livre (ver termos_monitorados)')
    linha = planilha.get(p['rota'])
    if linha and (linha[2] != completo or linha[4] != desc):
        erro('metadados.csv', f'desatualizada em {p["rota"]} (rode scripts/build-seo.py)')
for f in sorted((SEO / 'jsonld').glob('*.json')):
    try:
        ld = json.loads(ler(f))
    except ValueError as e:
        erro(f.name, f'JSON inválido ({e})')
        continue
    blocos = ld.values() if f.name == 'trilhas.json' else [ld]
    for b in blocos:
        if b.get('@context') != 'https://schema.org' or not b.get('@type'):
            erro(f.name, 'sem @context https://schema.org ou @type')
    for u in re.findall(r'"(https?://[^"]+)"', ler(f)):
        if not (u.startswith(base) or u.startswith('https://schema.org') or u in cfg.get('redes', [])
                or u.startswith(cfg.get('mantenedora', {}).get('url', '-'))):
            erro(f.name, f'URL fora da base: {u}')
img = cfg.get('imagem_compartilhamento', {})
png = ROOT / img.get('arquivo', '-')
if png.exists():
    cab = png.read_bytes()[:24]
    if cab[:8] != bytes([0x89]) + b"PNG" + bytes([0x0D, 0x0A, 0x1A, 0x0A]):
        erro(img['arquivo'], 'não é PNG')
    else:
        w, h = int.from_bytes(cab[16:20], 'big'), int.from_bytes(cab[20:24], 'big')
        if (w, h) != (img.get('largura'), img.get('altura')):
            erro(img['arquivo'], f'tamanho {w}x{h}, esperado {img.get("largura")}x{img.get("altura")}')
else:
    avisos.append(f'imagem de compartilhamento ainda não existe: {img.get("arquivo")}')

print(f'Markdown: {len(mds)} | unidades: {len(unidades)} | cursos: {len(cursos)} | disciplinas oficiais: {len(oficiais)}')
for a in avisos:
    print('  [aviso]', a)
if erros:
    print(f'\n{len(erros)} problema(s):')
    for e in erros:
        print('  [X]', e)
    sys.exit(1)
print('Conteúdo válido.')
