"""SETEBAN-GO — Validação do conteúdo do site (content/).

Confere, sem dependências externas:
  - textos Markdown: front matter completo, meta_description <= 160, rota no sitemap,
    sem HTML no corpo e títulos a partir de ##;
  - dados JSON: campos obrigatórios, slugs de unidade, CEP e horários;
  - grade: as 37 disciplinas de cursos.json e do modelo CSV são idênticas ao levantamento (§4.2).

Uso (na raiz do repositório):  python -I scripts/check-content.py
Sai com código 1 se algo falhar. Referência: issues #10 e #11.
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
    if len(desc) > 160:
        erro(rel, f'meta_description com {len(desc)} caracteres (máx. 160)')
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
    for k in ['slug', 'nome', 'modalidade', 'objetivo', 'disciplinas', 'unidades', 'status', 'fontes']:
        if not c.get(k):
            erro(onde, f'campo obrigatório vazio: {k}')
    for s in c.get('unidades', []):
        if s not in slugs_unid:
            erro(onde, f'unidade inexistente: {s}')
    disc = c.get('disciplinas', [])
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

print(f'Markdown: {len(mds)} | unidades: {len(unidades)} | cursos: {len(cursos)} | disciplinas oficiais: {len(oficiais)}')
if erros:
    print(f'\n{len(erros)} problema(s):')
    for e in erros:
        print('  [X]', e)
    sys.exit(1)
print('Conteúdo válido.')
