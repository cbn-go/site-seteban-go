/**
 * SETEBAN-GO — Interações de layout e componentes (sem dependências externas).
 * Referência: Issues #15 e #16, diretrizes WCAG 2.1 AA (Issue #8).
 */
(function () {
  'use strict';

  function setupMobileMenu() {
    const button = document.querySelector('[data-menu-button]');
    const menu = document.getElementById('menu-principal');
    if (!button || !menu) return;

    const header = button.closest('header');
    const desktopQuery = window.matchMedia('(min-width: 1024px)');

    const isOpen = () => button.getAttribute('aria-expanded') === 'true';

    const close = (restoreFocus) => {
      if (!isOpen()) return;
      button.setAttribute('aria-expanded', 'false');
      menu.classList.add('hidden');
      if (restoreFocus) {
        button.focus();
      }
    };

    const open = () => {
      button.setAttribute('aria-expanded', 'true');
      menu.classList.remove('hidden');
      const firstLink = menu.querySelector('a, button');
      if (firstLink) {
        firstLink.focus();
      }
    };

    button.addEventListener('click', () => {
      if (isOpen()) {
        close(false);
      } else {
        open();
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && isOpen()) {
        close(true);
      }
    });

    document.addEventListener('click', (event) => {
      if (isOpen() && header && !header.contains(event.target)) {
        close(false);
      }
    });

    const handleBreakpoint = (mq) => {
      if (mq.matches) {
        close(false);
      }
    };

    if (typeof desktopQuery.addEventListener === 'function') {
      desktopQuery.addEventListener('change', handleBreakpoint);
    }
  }

  function setupCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((root) => {
      const slides = Array.from(root.querySelectorAll('.carousel-slide'));
      const dots = Array.from(root.querySelectorAll('[data-carousel-dot]'));
      const track = root.querySelector('.carousel-track');
      const pauseBtn = root.querySelector('[data-carousel-pause]');
      const prevBtn = root.querySelector('[data-carousel-prev]');
      const nextBtn = root.querySelector('[data-carousel-next]');
      if (slides.length < 2) return;

      let index = 0;
      let timer = null;
      const autoplay = root.dataset.autoplay !== 'false';
      const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      let paused = !autoplay || reducedMotion;
      let hovering = false;

      const go = (nextIndex) => {
        index = (nextIndex + slides.length) % slides.length;
        slides.forEach((slide, i) => {
          const active = i === index;
          slide.classList.toggle('is-active', active);
          slide.setAttribute('aria-hidden', String(!active));
          slide.inert = !active;
        });
        dots.forEach((dot, i) => {
          dot.setAttribute('aria-current', i === index ? 'true' : 'false');
        });
      };

      const schedule = () => {
        if (timer) {
          clearInterval(timer);
          timer = null;
        }
        const auto = autoplay && !paused && !hovering;
        if (track) {
          track.setAttribute('aria-live', auto ? 'off' : 'polite');
        }
        if (auto) {
          timer = setInterval(() => go(index + 1), 7000);
        }
      };

      const renderPause = () => {
        if (!pauseBtn) return;
        pauseBtn.setAttribute('aria-label', paused ? 'Retomar troca automática' : 'Pausar troca automática');
        const pauseIcon = pauseBtn.querySelector('[data-icon-pause]');
        const playIcon = pauseBtn.querySelector('[data-icon-play]');
        if (pauseIcon) pauseIcon.hidden = paused;
        if (playIcon) playIcon.hidden = !paused;
      };

      prevBtn?.addEventListener('click', () => { go(index - 1); schedule(); });
      nextBtn?.addEventListener('click', () => { go(index + 1); schedule(); });
      dots.forEach((dot, i) => dot.addEventListener('click', () => { go(i); schedule(); }));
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

  function formatBrazilPhone(value) {
    let digits = value.replace(/\D/g, '').slice(0, 11);
    if (digits.length > 10) {
      return `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7, 11)}`;
    }
    if (digits.length > 6) {
      return `(${digits.slice(0, 2)}) ${digits.slice(2, 6)}-${digits.slice(6, 10)}`;
    }
    if (digits.length > 2) {
      return `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
    }
    if (digits.length > 0) {
      return `(${digits}`;
    }
    return '';
  }

  function setupPhoneMasks() {
    document.querySelectorAll('input[data-mask="phone"]').forEach((input) => {
      input.addEventListener('input', () => {
        input.value = formatBrazilPhone(input.value);
      });
    });
  }

  function setupFormStatusFocus() {
    const statusBox = document.querySelector('[data-autofocus-status]');
    if (statusBox) {
      statusBox.focus();
      return;
    }
    const firstInvalid = document.querySelector('form [aria-invalid="true"]');
    if (firstInvalid) {
      firstInvalid.focus();
    }
  }

  // Blog (#36): "Copiar link" da postagem, com aviso lido por leitores de tela.
  function setupCopyLink() {
    document.querySelectorAll('[data-copy-link]').forEach(function (button) {
      button.addEventListener('click', function () {
        const url = button.getAttribute('data-copy-link') || window.location.href;
        const status = document.querySelector('[data-copy-status]');
        const done = function (message) {
          if (status) {
            status.textContent = message;
          }
        };

        const fail = 'Não foi possível copiar. Copie o endereço da barra do navegador.';
        const legacyCopy = function () {
          const field = document.createElement('textarea');
          field.value = url;
          field.setAttribute('readonly', '');
          field.style.position = 'absolute';
          field.style.left = '-9999px';
          document.body.appendChild(field);
          field.select();
          let copied = false;
          try {
            copied = document.execCommand('copy');
          } catch (e) {
            copied = false;
          }
          document.body.removeChild(field);
          button.focus();
          done(copied ? 'Link copiado.' : fail);
        };

        // A API moderna pode ser recusada (permissão, iframe); aí tenta o método antigo.
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(url).then(function () { done('Link copiado.'); }, legacyCopy);
          return;
        }
        legacyCopy();
      });
    });
  }

  function setupEnrollmentOffer() {
    const form = document.querySelector('[data-enrollment-form]');
    const course = document.getElementById('curso');
    const modality = document.getElementById('modalidade');
    const unit = document.getElementById('unidade');
    const unitField = document.getElementById('unidade-campo');
    const dataEl = document.getElementById('enrollment-offer');
    if (!form || !course || !modality || !unit || !unitField || !dataEl) return;

    let offer;
    try {
      offer = JSON.parse(dataEl.textContent || '{}');
    } catch (error) {
      return;
    }

    const fill = (select, options, selected, placeholder) => {
      select.replaceChildren();
      if (placeholder) {
        const empty = document.createElement('option');
        empty.value = '';
        empty.textContent = placeholder;
        select.appendChild(empty);
      }
      options.forEach((item) => {
        const option = document.createElement('option');
        option.value = item.value;
        option.textContent = item.label;
        option.selected = item.value === selected;
        select.appendChild(option);
      });
    };

    const sync = (keepSelection) => {
      const courseOffer = (offer.courses && offer.courses[course.value]) || { modalities: ['Presencial'], units: [] };
      const modalities = (courseOffer.modalities || ['Presencial']).map((name) => ({ value: name, label: name }));
      const selectedModality = keepSelection && modalities.some((item) => item.value === modality.value)
        ? modality.value
        : (modalities[0] ? modalities[0].value : 'Presencial');
      fill(modality, modalities, selectedModality, null);

      const isEad = selectedModality.toLowerCase() === 'ead';
      unitField.hidden = isEad;
      if (isEad) {
        unit.value = '';
        unit.required = false;
        return;
      }

      unit.required = true;
      const units = (courseOffer.units || []).map((slug) => {
        const info = (offer.units && offer.units[slug]) || { nome: slug, horario: '' };
        const label = info.horario ? `${info.nome} (${info.horario})` : info.nome;
        return { value: slug, label };
      });
      const selectedUnit = keepSelection && units.some((item) => item.value === unit.value) ? unit.value : '';
      fill(unit, units, selectedUnit, 'Selecione a unidade…');
    };

    course.addEventListener('change', () => sync(false));
    modality.addEventListener('change', () => sync(true));
    sync(true);
  }

  function init() {
    setupMobileMenu();
    setupCarousels();
    setupPhoneMasks();
    setupFormStatusFocus();
    setupCopyLink();
    setupEnrollmentOffer();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
