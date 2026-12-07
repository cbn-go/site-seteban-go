/*
 * SETEBAN-GO — Infraestrutura do protótipo navegável (issue #7)
 *
 * NÃO é código de produção. Simula, no navegador, o que a Fase 4 fará com Blade + Tailwind:
 *  - aplica os tokens reais (tailwind.config.js) e componentes (resources/css/app.css) via Play CDN;
 *  - injeta header/footer de partials/ (≈ partials/header.blade.php e footer.blade.php);
 *  - menu mobile acessível, modo wireframe (?wire ou botão) e validação fictícia de formulários.
 *
 * Requer, antes deste script, na página:
 *   <script>var module = { exports: {} };</script>
 *   <script src="../../tailwind.config.js"></script>
 *   <script src="https://cdn.tailwindcss.com/3.4.17"></script>
 */
(function () {
  tailwind.config = module.exports;

  // Componentes reais do design system (sem @tailwind e @font-face; a fonte vem do Google Fonts aqui)
  fetch('../../resources/css/app.css', { cache: 'no-store' })
    .then((r) => r.text())
    .then((css) => {
      const style = document.createElement('style');
      style.type = 'text/tailwindcss';
      style.textContent = css.replace(/@tailwind\s+\w+;/g, '').replace(/@font-face\s*{[^}]*}/g, '');
      document.head.appendChild(style);
    });

  // CSS exclusivo do protótipo: modo wireframe (baixa fidelidade)
  const wireCss = document.createElement('style');
  wireCss.textContent = `
    html.wireframe body { filter: grayscale(1); }
    html.wireframe [data-section] { position: relative; outline: 2px dashed #9BA2AE; outline-offset: -2px; }
    html.wireframe [data-section]::before {
      content: attr(data-section); position: absolute; top: 0; left: 0; z-index: 40;
      background: #12161B; color: #fff; font: 700 11px/1.6 Montserrat, Arial, sans-serif;
      padding: 2px 8px; letter-spacing: .04em; text-transform: uppercase;
    }
    .proto-toggle { position: fixed; left: 12px; bottom: 12px; z-index: 60; }
  `;
  document.head.appendChild(wireCss);

  const root = document.documentElement;
  const params = new URLSearchParams(location.search);
  if (params.has('wire') || localStorage.getItem('seteban-wire') === '1') root.classList.add('wireframe');

  function setupWireToggle() {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'proto-toggle btn btn-sm bg-neutral-900 text-white hover:bg-neutral-700';
    const label = () => (btn.textContent = root.classList.contains('wireframe') ? 'Ver alta fidelidade' : 'Ver wireframe');
    btn.setAttribute('aria-pressed', root.classList.contains('wireframe'));
    label();
    btn.addEventListener('click', () => {
      const on = root.classList.toggle('wireframe');
      localStorage.setItem('seteban-wire', on ? '1' : '0');
      btn.setAttribute('aria-pressed', on);
      label();
    });
    document.body.appendChild(btn);
  }

  function setupMenu() {
    const btn = document.querySelector('[data-menu-button]');
    const menu = document.getElementById('menu-principal');
    if (!btn || !menu) return;
    const close = () => {
      btn.setAttribute('aria-expanded', 'false');
      menu.classList.add('hidden');
    };
    btn.addEventListener('click', () => {
      const open = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', String(!open));
      menu.classList.toggle('hidden', open);
      if (!open) menu.querySelector('a')?.focus();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
        close();
        btn.focus();
      }
    });
  }

  function markActive() {
    const page = document.body.dataset.page;
    document.querySelectorAll(`[data-nav="${page}"]`).forEach((a) => {
      a.setAttribute('aria-current', 'page');
      a.classList.add('is-active');
    });
  }

  // Validação fictícia: mesmos estados que o back-end PHP (issue #17) deverá devolver
  function setupForms() {
    document.querySelectorAll('form[data-proto-form]').forEach((form) => {
      form.setAttribute('novalidate', '');
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        let firstInvalid = null;
        form.querySelectorAll('[data-rule]').forEach((field) => {
          const rule = field.dataset.rule;
          const value = field.type === 'checkbox' ? field.checked : field.value.trim();
          let msg = '';
          if (rule.includes('required') && !value) msg = field.dataset.msgRequired || 'Campo obrigatório.';
          else if (rule.includes('phone') && value && value.replace(/\D/g, '').length < 10)
            msg = 'Informe o WhatsApp com DDD, ex.: (62) 98163-1570.';
          else if (rule.includes('email') && value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value))
            msg = 'Informe um e-mail válido.';
          const err = document.getElementById(field.id + '-erro');
          field.setAttribute('aria-invalid', msg ? 'true' : 'false');
          if (field.classList.contains('form-input')) field.classList.toggle('form-input-error', !!msg);
          if (err) {
            err.textContent = msg;
            err.hidden = !msg;
          }
          if (msg && !firstInvalid) firstInvalid = field;
        });
        const ok = form.querySelector('[data-proto-success]');
        if (firstInvalid) {
          if (ok) ok.hidden = true;
          firstInvalid.focus();
          return;
        }
        if (ok) {
          ok.hidden = false;
          ok.focus();
        }
        form.reset();
      });
    });
  }

  // Carrossel de avisos (padrão WAI-ARIA APG "Carousel"): troca a cada 7 s,
  // pausa com mouse/foco ou pelo botão, e não gira sozinho com prefers-reduced-motion.
  function setupCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((root) => {
      const slides = [...root.querySelectorAll('.carousel-slide')];
      const dots = [...root.querySelectorAll('[data-carousel-dot]')];
      const track = root.querySelector('.carousel-track');
      const pauseBtn = root.querySelector('[data-carousel-pause]');
      let index = 0;
      let timer = null;
      // data-autoplay="false" (ex.: depoimentos) desliga a troca automática
      const autoplay = root.dataset.autoplay !== 'false';
      let paused = !autoplay || matchMedia('(prefers-reduced-motion: reduce)').matches;
      let hovering = false;

      const go = (n) => {
        index = (n + slides.length) % slides.length;
        slides.forEach((s, k) => {
          const active = k === index;
          s.classList.toggle('is-active', active);
          s.setAttribute('aria-hidden', String(!active));
          s.inert = !active;
        });
        dots.forEach((d, k) => d.setAttribute('aria-current', k === index ? 'true' : 'false'));
      };
      const schedule = () => {
        clearInterval(timer);
        const auto = autoplay && !paused && !hovering;
        track.setAttribute('aria-live', auto ? 'off' : 'polite');
        if (auto) timer = setInterval(() => go(index + 1), 7000);
      };
      const renderPause = () => {
        if (!pauseBtn) return;
        pauseBtn.setAttribute('aria-label', paused ? 'Retomar troca automática' : 'Pausar troca automática');
        pauseBtn.querySelector('[data-icon-pause]').hidden = paused;
        pauseBtn.querySelector('[data-icon-play]').hidden = !paused;
      };

      root.querySelector('[data-carousel-prev]').addEventListener('click', () => { go(index - 1); schedule(); });
      root.querySelector('[data-carousel-next]').addEventListener('click', () => { go(index + 1); schedule(); });
      dots.forEach((d, k) => d.addEventListener('click', () => { go(k); schedule(); }));
      pauseBtn?.addEventListener('click', () => { paused = !paused; renderPause(); schedule(); });
      root.addEventListener('mouseenter', () => { hovering = true; schedule(); });
      root.addEventListener('mouseleave', () => { hovering = false; schedule(); });
      root.addEventListener('focusin', () => { hovering = true; schedule(); });
      root.addEventListener('focusout', (e) => {
        if (!root.contains(e.relatedTarget)) { hovering = false; schedule(); }
      });

      go(0);
      renderPause();
      schedule();
    });
  }

  async function includePartials() {
    const slots = [...document.querySelectorAll('[data-include]')];
    await Promise.all(
      slots.map(async (slot) => {
        const html = await fetch(`partials/${slot.dataset.include}.html`, { cache: 'no-store' }).then((r) => r.text());
        slot.outerHTML = html;
      }),
    );
  }

  document.addEventListener('DOMContentLoaded', async () => {
    await includePartials();
    markActive();
    setupMenu();
    setupForms();
    setupCarousels();
    setupWireToggle();
  });
})();
