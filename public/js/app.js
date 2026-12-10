/**
 * Drobná vylepšení rozhraní. Aplikace funguje i bez JavaScriptu –
 * skripty jen přidávají pohodlí.
 */
(() => {
  'use strict';

  // Tlačítko s atributem data-print otevře dialog tisku
  document.querySelectorAll('[data-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
  });

  // Tisková stránka (data-autoprint) otevře dialog tisku hned po načtení
  if (document.querySelector('[data-autoprint]')) {
    window.addEventListener('load', () => window.print(), { once: true });
  }
})();
