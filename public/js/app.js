/**
 * Drobná vylepšení rozhraní. Aplikace funguje i bez JavaScriptu –
 * skripty jen přidávají pohodlí.
 */
(() => {
  'use strict';

  // Formulář s data-confirm (např. smazání knihy) se odešle až po potvrzení
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  // Tlačítko s atributem data-print otevře dialog tisku
  document.querySelectorAll('[data-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
  });

  // Tlačítko „Zobrazit / Skrýt“ u pole s heslem – uživatel si může zkontrolovat,
  // co napsal. Bez JavaScriptu zůstává tlačítko skryté.
  document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    const input = document.getElementById(toggle.dataset.passwordToggle);
    if (!input) {
      return;
    }

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      toggle.textContent = show ? 'Skrýt' : 'Zobrazit';
      toggle.setAttribute('aria-pressed', String(show));
      input.focus();
    });
  });

  // Tisková stránka (data-autoprint) otevře dialog tisku hned po načtení
  if (document.querySelector('[data-autoprint]')) {
    window.addEventListener('load', () => window.print(), { once: true });
  }
})();
