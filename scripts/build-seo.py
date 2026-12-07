"""SETEBAN-GO — Gera os artefatos de SEO a partir do conteúdo (issue #12).

Entradas (fonte única):
  content/seo/config.json      URL base, nome, imagem de compartilhamento, redes, contato
  content/seo/paginas.json     as 12 rotas do sitemap com palavra-chave, og:type e tipos de JSON-LD
  content/**/*.md              title/description das rotas que têm texto (campo "texto")
  content/dados/*.json         cursos e unidades

Saídas (geradas, não editar à mão):
  content/seo/metadados.csv                 planilha de metadados (UTF-8 com BOM, ";")
  content/seo/jsonld/*.json                 EducationalOrganization, WebSite, Course, BreadcrumbList
  content/seo/head-exemplos/*.html          <head> completo de referência para a Fase 4

Uso (na raiz do repositório):  python -I scripts/build-seo.py
"""
import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SEO = ROOT / 'content' / 'seo'
sys.stdout.reconfigure(errors='replace')


def ler_json(p):
    return json.loads(Path(p).read_text(encoding='utf-8'))


def front_matter(p):
    m = re.match(r'---\n(.*?)\n---\n', (ROOT / p).read_text(encoding='utf-8'), re.S)
    fm = dict(re.findall(r'^(\w+):\s*(.*)$', m.group(1), re.M))
    return {k: v.strip().strip('"') for k, v in fm.items()}


cfg = ler_json(SEO / 'config.json')
paginas = ler_json(SEO / 'paginas.json')['paginas']
cursos = ler_json(ROOT / 'content' / 'dados' / 'cursos.json')['cursos']
unidades = {u['slug']: u for u in ler_json(ROOT / 'content' / 'dados' / 'unidades.json')['unidades']}
BASE = cfg['base_url'].rstrip('/')


def url(rota):
    return BASE + ('/' if rota == '/' else rota)


# 1) Metadados completos por rota (texto do .md quando houver)
for p in paginas:
    if p.get('texto'):
        fm = front_matter(p['texto'])
        p['title'] = fm['title']
        p['description'] = fm['meta_description']
    p['title_completo'] = cfg['padrao_title'].format(titulo=p['title']) if p['rota'] != '/' else f"{p['title']} | {cfg['site_name']}"
por_rota = {p['rota']: p for p in paginas}

# 2) JSON-LD
ORG_ID = url('/') + '#organizacao'
SITE_ID = url('/') + '#site'
DIAS = {'seg': 'Monday', 'ter': 'Tuesday', 'qua': 'Wednesday', 'qui': 'Thursday',
        'sex': 'Friday', 'sab': 'Saturday', 'dom': 'Sunday'}


def endereco(u):
    return {
        '@type': 'PostalAddress',
        'streetAddress': u['endereco'] + (f", {u['bairro']}" if u.get('bairro') else ''),
        'addressLocality': u['cidade'],
        'addressRegion': u['uf'],
        'postalCode': u['cep'],
        'addressCountry': 'BR',
    }


def e164(tel):
    """(62) 99370-3446 -> +5562993703446 (formato internacional pedido pelo Schema.org)."""
    return '+55' + re.sub(r'\D', '', tel) if tel else None


def tel_unidade(u):
    c = u.get('contatos') or {}
    return e164(c.get('whatsapp') or c.get('telefone'))


sede = unidades['sede']
organizacao = {
    '@context': 'https://schema.org',
    '@type': 'EducationalOrganization',
    '@id': ORG_ID,
    'name': cfg['nome_completo'],
    'alternateName': cfg['nomes_alternativos'],
    'url': url('/'),
    'logo': BASE + cfg['logo']['url'],
    'image': BASE + cfg['imagem_compartilhamento']['url'],
    'description': por_rota['/']['description'],
    'slogan': cfg['slogan'],
    'foundingDate': cfg['fundacao'],
    'taxID': cfg['cnpj'],
    'address': endereco(sede),
    'email': cfg['contato']['email'],
    'telephone': cfg['contato']['whatsapp_e164'],
    'contactPoint': {
        '@type': 'ContactPoint',
        'contactType': 'admissions',
        'telephone': cfg['contato']['whatsapp_e164'],
        'email': cfg['contato']['email'],
        'availableLanguage': cfg['idioma'],
        'areaServed': 'BR-GO',
    },
    'sameAs': cfg['redes'],
    'parentOrganization': {
        '@type': 'Organization',
        'name': cfg['mantenedora']['nome'],
        'alternateName': cfg['mantenedora']['sigla'],
        'url': cfg['mantenedora']['url'],
    },
    'department': [
        {
            '@type': 'EducationalOrganization',
            'name': f"SETEBAN-GO — {u['nome']}",
            'image': BASE + cfg['imagem_compartilhamento']['url'],
            'address': endereco(u),
            **({'telephone': tel_unidade(u)} if tel_unidade(u) else {}),
        }
        for s, u in unidades.items() if s != 'sede'
    ],
}

site = {
    '@context': 'https://schema.org',
    '@type': 'WebSite',
    '@id': SITE_ID,
    'name': cfg['site_name'],
    'alternateName': cfg['nome_completo'],
    'url': url('/'),
    'inLanguage': cfg['idioma'],
    'publisher': {'@id': ORG_ID},
}


def curso_ld(c):
    pag = por_rota[f"/cursos/{c['slug']}"]
    instancias = []
    for s in c['unidades']:
        u = unidades[s]
        inst = {
            '@type': 'CourseInstance',
            'name': f"{c['nome']} — {u['nome']}",
            'courseMode': 'Onsite',
            'inLanguage': cfg['idioma'],
            'location': {'@type': 'Place', 'name': u['nome'], 'address': endereco(u)},
        }
        if u.get('aulas'):
            inst['courseSchedule'] = [
                {'@type': 'Schedule',
                 'byDay': [f"https://schema.org/{DIAS[d]}" for d in a['dias']],
                 'startTime': a['inicio'], 'endTime': a['fim'], 'repeatFrequency': 'P1W'}
                for a in u['aulas']
            ]
        instancias.append(inst)
    ld = {
        '@context': 'https://schema.org',
        '@type': 'Course',
        '@id': url(pag['rota']) + '#curso',
        'name': c['nome'],
        'description': pag['description'],
        'url': url(pag['rota']),
        'inLanguage': cfg['idioma'],
        'provider': {'@type': 'EducationalOrganization', '@id': ORG_ID, 'name': cfg['nome_completo'], 'sameAs': url('/')},
        'educationalLevel': 'Formação teológica livre',
        'numberOfCredits': None, 'timeToComplete': None, 'coursePrerequisites': None,
        'hasCourseInstance': instancias,
    }
    # Só entram dados conhecidos: duração e carga horária aguardam a coordenação (#11)
    if c.get('duracao'):
        ld['timeToComplete'] = c['duracao']
    if c.get('carga_horaria_total'):
        ld['numberOfCredits'] = c['carga_horaria_total']
    if c.get('requisitos_admissao'):
        ld['coursePrerequisites'] = c['requisitos_admissao']
    return {k: v for k, v in ld.items() if v is not None}


def trilha(p):
    itens = [*p['trilha'], p['rota']]
    return {
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        'itemListElement': [
            {'@type': 'ListItem', 'position': i, 'name': por_rota[r]['nome'], 'item': url(r)}
            for i, r in enumerate(itens, 1)
        ],
    }


saida = SEO / 'jsonld'
saida.mkdir(exist_ok=True)
gravar = lambda nome, obj: (saida / nome).write_text(json.dumps(obj, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
gravar('organizacao.json', organizacao)
gravar('site.json', site)
for c in cursos:
    gravar(f"curso-{c['slug']}.json", curso_ld(c))
gravar('trilhas.json', {p['rota']: trilha(p) for p in paginas if p['trilha'] and not p.get('modelo')})

# 3) Planilha de metadados
linhas = ['rota;pagina;title_completo;caracteres_title;description;caracteres_description;palavra_chave;secundarias;intencao;og_type;jsonld;fonte_texto']
for p in paginas:
    campos = [p['rota'], p['nome'], p['title_completo'], str(len(p['title_completo'])), p['description'],
              str(len(p['description'])), p['palavra_chave'], ', '.join(p['secundarias']), p['intencao'],
              p['og_type'], ', '.join(p['jsonld']), p.get('texto', '')]
    linhas.append(';'.join(c.replace(';', ',') for c in campos))
(SEO / 'metadados.csv').write_text('﻿' + '\r\n'.join(linhas) + '\r\n', encoding='utf-8')

# 4) Exemplos de <head>
esc = lambda s: s.replace('&', '&amp;').replace('"', '&quot;').replace('<', '&lt;')
img = cfg['imagem_compartilhamento']


def head(rota, blocos):
    p = por_rota[rota]
    t, d, u = p['title_completo'], p['description'], url(rota)
    linhas = [
        '<!-- Gerado por scripts/build-seo.py — referência para o layout Blade (Fase 4). -->',
        '<meta charset="utf-8">',
        '<meta name="viewport" content="width=device-width, initial-scale=1">',
        f'<title>{esc(t)}</title>',
        f'<meta name="description" content="{esc(d)}">',
        f'<link rel="canonical" href="{u}">',
        '<meta name="robots" content="index, follow">',
        f'<meta property="og:locale" content="{cfg["locale"]}">',
        f'<meta property="og:type" content="{p["og_type"]}">',
        f'<meta property="og:site_name" content="{esc(cfg["site_name"])}">',
        f'<meta property="og:title" content="{esc(t)}">',
        f'<meta property="og:description" content="{esc(d)}">',
        f'<meta property="og:url" content="{u}">',
        f'<meta property="og:image" content="{BASE + img["url"]}">',
        f'<meta property="og:image:width" content="{img["largura"]}">',
        f'<meta property="og:image:height" content="{img["altura"]}">',
        f'<meta property="og:image:alt" content="{esc(img["alt"])}">',
        f'<meta name="twitter:card" content="{cfg["twitter_card"]}">',
        f'<meta name="twitter:title" content="{esc(t)}">',
        f'<meta name="twitter:description" content="{esc(d)}">',
        f'<meta name="twitter:image" content="{BASE + img["url"]}">',
        f'<meta name="twitter:image:alt" content="{esc(img["alt"])}">',
    ]
    for b in blocos:
        linhas.append('<script type="application/ld+json">\n' + json.dumps(b, ensure_ascii=False, indent=2) + '\n</script>')
    return '\n'.join(linhas) + '\n'


ex = SEO / 'head-exemplos'
ex.mkdir(exist_ok=True)
(ex / 'home.html').write_text(head('/', [site, organizacao]), encoding='utf-8')
rota_curso = '/cursos/bacharel-livre-em-teologia'
(ex / 'bacharel-livre.html').write_text(
    head(rota_curso, [trilha(por_rota[rota_curso]), curso_ld(cursos[0])]), encoding='utf-8')

print(f'rotas: {len(paginas)} | JSON-LD: {len(list(saida.glob("*.json")))} arquivos | exemplos de head: 2 | base_url: {BASE}')
