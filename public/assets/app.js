/**
 * SETEBAN-GO — Interações de layout (sem dependências externas).
 * Referência: Issue #15 (Sub-issue 4.2) e diretrizes WCAG 2.1 AA (Issue #8).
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

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupMobileMenu);
  } else {
    setupMobileMenu();
  }
})();
