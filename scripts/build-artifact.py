"""Gera a versão autocontida do protótipo (design/prototipo/) para publicar como artifact do Claude.

O artifact é uma página única e não carrega imagens de outros sites. Por isso este script:
  - junta as 7 páginas, header, rodapé, tokens (tailwind.config.js) e componentes (app.css) num index.html;
  - troca cada página por uma "tela" endereçada por #nome (#cursos, #matriculas…) e os links de seção por #id;
  - baixa as fotos do Unsplash usadas no protótipo para <saida>/img/ (pula as que já existem).

Uso (na raiz do repositório):
    python -I scripts/build-artifact.py <pasta_de_saida>

Depois publique <saida>/index.html com as imagens de <saida>/img/ (mesmo endereço do artifact já aprovado).
Referência: issue #7 · docs/wireframes-seteban-go.md
"""
import re
import sys
import urllib.request
from collections import Counter
from pathlib import Path

repo = Path(__file__).resolve().parent.parent
out_dir = Path(sys.argv[1]).resolve()
proto = repo / 'design' / 'prototipo'

PAGES = {  # arquivo -> nome da tela (hash)
    'index': 'inicio',
    'cursos': 'cursos',
    'bacharel-livre': 'bacharel-livre',
    'o-seminario': 'o-seminario',
    'historia': 'nossa-historia',
    'matriculas': 'matriculas',
    'contato': 'contato',
}
NAV = {'inicio': 'home', 'cursos': 'cursos', 'bacharel-livre': 'cursos', 'o-seminario': 'seminario',
       'nossa-historia': 'seminario', 'matriculas': 'matriculas', 'contato': 'contato'}
WIDE_PHOTOS = {  # fotos de largura total: baixadas maiores
    'photo-1758270704262-ecc82b23dc37', 'photo-1758270705067-0d7edee57af0', 'photo-1627556704283-452301a45fd0',
    'photo-1501503069356-3c6b82a17d89', 'photo-1758270704763-22072a90d3b6',
}


def read(p):
    return Path(p).read_text(encoding='utf-8')


def fix_links(html):
    def repl(m):
        page, hash_ = m.group(1), m.group(3)
        return f'href="#{hash_[1:]}"' if hash_ else f'href="#{PAGES[page]}"'
    html = re.sub(r'href="(index|cursos|bacharel-livre|o-seminario|historia|matriculas|contato)\.html(\?[^"#]*)?(#[^"]*)?"', repl, html)
    return re.sub(r'src="https://images\.unsplash\.com/(photo-[0-9a-f-]+)\?[^"]*"', r'src="img/\1.jpg"', html)


def download_photos(ids):
    (out_dir / 'img').mkdir(parents=True, exist_ok=True)
    for pid in sorted(ids):
        dest = out_dir / 'img' / f'{pid}.jpg'
        if dest.exists():
            continue
        w = 1600 if pid in WIDE_PHOTOS else 900
        url = f'https://images.unsplash.com/{pid}?auto=format&fit=crop&w={w}&q=68&fm=jpg'
        dest.write_bytes(urllib.request.urlopen(url).read())
        print('baixada', dest.name, dest.stat().st_size // 1024, 'KB')


config = read(repo / 'tailwind.config.js')
css = read(repo / 'resources' / 'css' / 'app.css')
css = re.sub(r'@tailwind\s+\w+;', '', css)
css = re.sub(r'@font-face\s*{[^}]*}', '', css)

photo_ids = set()
for f in proto.rglob('*.html'):
    photo_ids |= set(re.findall(r'images\.unsplash\.com/(photo-[0-9a-f-]+)', read(f)))

header = fix_links(read(proto / 'partials' / 'header.html'))
header = header.replace('href="#" class="nav-link" data-nav="noticias"', 'href="#noticias" class="nav-link" data-nav="noticias"')
footer = fix_links(read(proto / 'partials' / 'footer.html'))

views = []
for file, view in PAGES.items():
    html = read(proto / f'{file}.html')
    body_tag = re.search(r'<body([^>]*)>', html)
    body_class = re.search(r'class="([^"]*)"', body_tag.group(1))
    body = html[body_tag.end():html.index('</body>')]
    body = body.replace('<div data-include="header"></div>', '').replace('<div data-include="footer"></div>', '')
    main_start = body.index('<main id="conteudo">')
    main_end = body.index('</main>', main_start)
    inner = body[main_start + len('<main id="conteudo">'):main_end]
    extras = body[:main_start] + body[main_end + len('</main>'):]
    extras = re.sub(r'<script>.*?</script>', '', extras, flags=re.S)  # scripts de página (ex.: ?unidade=) ficam fora
    inner = fix_links(inner + extras)
    attrs = f' data-body-class="{body_class.group(1)}"' if body_class else ''
    views.append(f'<div data-view="{view}" data-nav-key="{NAV[view]}"{attrs} hidden>\n{inner}\n</div>')

# JS: reaproveita menu, formulários e carrossel do proto.js
pjs = read(proto / 'assets' / 'proto.js')
fn_menu = pjs[pjs.index('  function setupMenu()'):pjs.index('  function markActive()')]
fn_rest = pjs[pjs.index('  // Validação fictícia'):pjs.index('  async function includePartials()')]

bundle_js = '''(function () {
  const root = document.documentElement;
  const store = {
    get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* sem armazenamento: segue sem lembrar */ } },
  };
  if (store.get('seteban-wire') === '1') root.classList.add('wireframe');

''' + fn_menu + fn_rest + '''
  function setupWireToggle() {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'proto-toggle btn btn-sm bg-neutral-900 text-white hover:bg-neutral-700';
    const label = () => (btn.textContent = root.classList.contains('wireframe') ? 'Ver alta fidelidade' : 'Ver wireframe');
    label();
    btn.setAttribute('aria-pressed', String(root.classList.contains('wireframe')));
    btn.addEventListener('click', () => {
      const on = root.classList.toggle('wireframe');
      store.set('seteban-wire', on ? '1' : '0');
      btn.setAttribute('aria-pressed', String(on));
      label();
    });
    document.body.appendChild(btn);
  }

  // Roteador: cada página do protótipo é uma tela; #nome troca a tela, #id rola até a seção
  const views = [...document.querySelectorAll('[data-view]')];
  function show(name, target) {
    const view = views.find((v) => v.dataset.view === name) || views[0];
    views.forEach((v) => { v.hidden = v !== view; });
    document.body.className = view.dataset.bodyClass || '';
    document.querySelectorAll('.nav-link').forEach((a) => {
      const on = a.dataset.nav === view.dataset.navKey;
      if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    const menu = document.getElementById('menu-principal');
    const menuBtn = document.querySelector('[data-menu-button]');
    if (menuBtn && menuBtn.getAttribute('aria-expanded') === 'true') { menuBtn.setAttribute('aria-expanded', 'false'); menu.classList.add('hidden'); }
    if (target) { requestAnimationFrame(() => target.scrollIntoView()); setTimeout(() => target.scrollIntoView(), 350); }
    else window.scrollTo(0, 0);
  }
  function route() {
    const h = decodeURIComponent(location.hash.slice(1));
    if (!h) return show('inicio');
    if (views.some((v) => v.dataset.view === h)) return show(h);
    const el = document.getElementById(h);
    const v = el && el.closest('[data-view]');
    if (v) return show(v.dataset.view, el);
    if (el) return el.scrollIntoView();
    show('inicio');
  }
  // Links "#" de conteúdo ainda inexistente não mudam de tela
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href="#"]');
    if (a) e.preventDefault();
  });
  window.addEventListener('hashchange', route);

  setupMenu();
  setupForms();
  setupCarousels();
  setupWireToggle();
  route();
})();
'''

page_css = '''
  html, body { background: #FFFFFF; color: #14254A; }
  :root { color-scheme: light; }
  body { font-family: Montserrat, Arial, "Helvetica Neue", Helvetica, sans-serif; font-size: 16px; }
  header.sticky { top: env(safe-area-inset-top, 0px); }
  [id] { scroll-margin-top: 96px; }
  .btn-whatsapp-float { right: calc(1.25rem + env(safe-area-inset-right, 0px)); bottom: calc(1.25rem + env(safe-area-inset-bottom, 0px)); }
  html.wireframe body { filter: grayscale(1); }
  html.wireframe [data-section] { position: relative; outline: 2px dashed #9BA2AE; outline-offset: -2px; }
  html.wireframe [data-section]::before {
    content: attr(data-section); position: absolute; top: 0; left: 0; z-index: 40;
    background: #12161B; color: #fff; font: 700 11px/1.6 Montserrat, Arial, sans-serif;
    padding: 2px 8px; letter-spacing: .04em; text-transform: uppercase;
  }
  .proto-toggle { position: fixed; left: calc(12px + env(safe-area-inset-left, 0px)); bottom: calc(12px + env(safe-area-inset-bottom, 0px)); z-index: 60; }
'''

doc = f'''<title>Protótipo do Site SETEBAN-GO</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400..800&display=swap">
<style>{page_css}</style>
<script>var module = {{ exports: {{}} }};</script>
<script>
{config}
</script>
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script>tailwind.config = module.exports;</script>
<style type="text/tailwindcss">
{css}
</style>
{header}
<main id="conteudo">
{chr(10).join(views)}
</main>
{footer}
<script>
{bundle_js}
</script>
'''

out_dir.mkdir(parents=True, exist_ok=True)
download_photos(photo_ids)

ids = re.findall(r'\sid="([^"]+)"', doc)
dups = [k for k, n in Counter(ids).items() if n > 1]
leftover = re.findall(r'href="[a-z-]+\.html[^"]*"', doc) + re.findall(r'images\.unsplash\.com', doc)
missing = [p for p in set(re.findall(r'src="(img/[^"]+)"', doc)) if not (out_dir / p).exists()]
(out_dir / 'index.html').write_text(doc, encoding='utf-8')
print('bytes', len(doc.encode()), '| telas', len(views), '| ids duplicados', dups,
      '| restos', leftover[:5], '| imagens faltando', missing)
if dups or leftover or missing:
    sys.exit(1)
