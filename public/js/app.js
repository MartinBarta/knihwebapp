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

  /* ---------------------------------------------------------------------
   * Flash zprávy („Kniha byla přidána“…)
   *
   * Zpráva je na stránce už při načtení (po přesměrování), a takové živé
   * oblasti čtečky obrazovky neohlašují. Text proto vložíme do skryté živé
   * oblasti až po načtení – čtečka ho přečte, vizuálně se nic nezmění.
   * Tlačítko × zprávu zavře a fokus vrátí na začátek obsahu.
   * ------------------------------------------------------------------- */
  document.querySelectorAll('[data-flash]').forEach((flash) => {
    const message = flash.querySelector('.alert__message');
    const announcer = document.createElement('p');
    announcer.className = 'visually-hidden';
    announcer.setAttribute('role', message.getAttribute('role'));
    message.removeAttribute('role');
    message.setAttribute('aria-hidden', 'true');
    flash.append(announcer);
    setTimeout(() => {
      announcer.textContent = message.textContent.replace(/\s+/g, ' ').trim();
    }, 300);

    const close = flash.querySelector('[data-flash-close]');
    close.hidden = false;
    close.addEventListener('click', () => {
      const container = flash.parentElement;
      flash.remove();
      if (container.children.length === 0) {
        container.remove();
      }
      document.getElementById('obsah')?.focus();
    });
  });

  // Tisková stránka (data-autoprint) otevře dialog tisku hned po načtení
  if (document.querySelector('[data-autoprint]')) {
    window.addEventListener('load', () => window.print(), { once: true });
  }

  /* ---------------------------------------------------------------------
   * Kontrola formulářů v prohlížeči (form[data-validate])
   *
   * Pravidla i hlášky posílá server v atributech polí, takže jsou stejné
   * jako při kontrole na serveru – ta zůstává rozhodující. Chyby se zobrazí
   * stejně jako po odeslání: u pole a v souhrnu nad formulářem.
   *
   * Kdy se chyba ukáže:
   *  - po odeslání formuláře u všech chybných polí,
   *  - po opuštění pole, do kterého uživatel něco napsal (ne při pouhém
   *    procházení tabulátorem),
   *  - u pole, které už chybu má, se hláška aktualizuje hned při psaní,
   *    takže zmizí, jakmile je hodnota v pořádku.
   * ------------------------------------------------------------------- */

  const plural = (count, one, few, many) => {
    if (count === 1) {
      return one;
    }
    return count >= 2 && count <= 4 ? few : many;
  };

  const formatNumber = (number) => number.toLocaleString('cs-CZ');

  // Stejné očištění jako na serveru: okrajové mezery pryč, uvnitř jedna mezera
  const normalize = (field) => (
    field.tagName === 'TEXTAREA'
      ? field.value.replace(/\r\n?/g, '\n').replace(/[ \t]+\n/g, '\n').trim()
      : field.value.replace(/\s+/g, ' ').trim()
  );

  // Délka ve znacích (ne v UTF-16 jednotkách) – stejně jako mb_strlen v PHP
  const length = (text) => Array.from(text).length;

  const isValidIsbn = (value) => {
    const isbn = value.replace(/[\s-]/g, '').toUpperCase();

    if (/^\d{9}[\dX]$/.test(isbn)) {
      const sum = Array.from(isbn).reduce(
        (total, char, i) => total + (char === 'X' ? 10 : Number(char)) * (10 - i),
        0,
      );
      return sum % 11 === 0;
    }

    if (/^\d{13}$/.test(isbn)) {
      const sum = Array.from(isbn).reduce(
        (total, char, i) => total + Number(char) * (i % 2 === 0 ? 1 : 3),
        0,
      );
      return sum % 10 === 0;
    }

    return false;
  };

  /** Vrátí chybovou hlášku pole, nebo null, když je hodnota v pořádku. */
  const validateField = (field) => {
    const { dataset } = field;
    const value = normalize(field);

    if (value === '') {
      return field.required ? dataset.errorRequired : null;
    }

    // Nahrávaný soubor: přípona a velikost (ušetří čekání na odeslání velkého souboru)
    if (field.type === 'file') {
      const file = field.files[0];
      const extensions = (dataset.extension || '').split(',').filter(Boolean);
      if (extensions.length > 0 && !extensions.some((ext) => file.name.toLowerCase().endsWith(ext))) {
        return dataset.errorExtension;
      }
      if (dataset.maxSize && file.size > Number(dataset.maxSize)) {
        return dataset.errorSize;
      }
      return null;
    }

    const maxLength = Number(dataset.maxLength || field.getAttribute('maxlength'));
    if (maxLength && length(value) > maxLength) {
      return dataset.errorMaxlength;
    }

    if ('integer' in dataset) {
      if (!/^\d+$/.test(value)) {
        return dataset.errorInteger || dataset.errorRange;
      }
      const number = Number(value);
      if (number < Number(dataset.min) || number > Number(dataset.max)) {
        return dataset.errorRange;
      }
    }

    if ('isbn' in dataset && !isValidIsbn(value)) {
      return dataset.errorIsbn;
    }

    return null;
  };

  /** Zobrazí nebo skryje chybu u pole – stejné HTML, jaké vykreslí server. */
  const showFieldError = (field, message) => {
    const wrapper = field.closest('.form-field');
    const errorId = `${field.id}-error`;
    let error = document.getElementById(errorId);
    const describedBy = (field.getAttribute('aria-describedby') || '')
      .split(' ')
      .filter((id) => id !== '' && id !== errorId);

    if (message) {
      if (!error) {
        error = document.createElement('p');
        error.className = 'form-field__error';
        error.id = errorId;
        // Chyba patří mezi nápovědu a pole, stejně jako ve výstupu serveru
        const hint = wrapper.querySelector('.form-field__hint');
        (hint || wrapper.querySelector('.form-field__label')).after(error);
      }
      error.innerHTML = '<span class="visually-hidden">Chyba: </span>';
      error.append(message);
      describedBy.push(errorId);
      field.setAttribute('aria-invalid', 'true');
      wrapper.classList.add('form-field--error');
    } else {
      error?.remove();
      field.removeAttribute('aria-invalid');
      wrapper.classList.remove('form-field--error');
    }

    if (describedBy.length > 0) {
      field.setAttribute('aria-describedby', describedBy.join(' '));
    } else {
      field.removeAttribute('aria-describedby');
    }
  };

  /** Souhrn chyb nad formulářem s odkazy na chybná pole. */
  const showErrorSummary = (form, errors) => {
    let summary = form.parentElement.querySelector('[data-error-summary]');
    const baseTitle = document.title.replace(/^Chyba: /, '');

    if (errors.length === 0) {
      summary?.remove();
      document.title = baseTitle;
      return null;
    }

    if (!summary) {
      summary = document.createElement('div');
      summary.className = 'error-summary';
      summary.tabIndex = -1;
      summary.dataset.errorSummary = '';
      summary.setAttribute('aria-labelledby', 'error-summary-title');
      form.before(summary);
    }

    const title = document.createElement('h2');
    title.className = 'error-summary__title';
    title.id = 'error-summary-title';
    title.textContent = `Formulář obsahuje ${errors.length} ${plural(errors.length, 'chybu', 'chyby', 'chyb')}`;

    const list = document.createElement('ul');
    list.className = 'error-summary__list';
    errors.forEach(({ field, message }) => {
      const link = document.createElement('a');
      link.href = `#${field.id}`;
      link.textContent = message;
      const item = document.createElement('li');
      item.append(link);
      list.append(item);
    });

    summary.replaceChildren(title, list);
    document.title = `Chyba: ${baseTitle}`;
    return summary;
  };

  // Odkaz v souhrnu chyb přesune fokus přímo do pole a odroluje tak,
  // aby byl vidět i jeho popisek (výchozí skok na kotvu popisek schová)
  document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-error-summary] a[href^="#"]');
    const field = link && document.getElementById(link.hash.slice(1));
    if (!field) {
      return;
    }

    event.preventDefault();
    const label = document.querySelector(`label[for="${field.id}"]`);
    (label || field).scrollIntoView({ block: 'start' });
    field.focus({ preventScroll: true });
  });

  // Souhrn chyb ze serveru (nebo výsledek akce, např. importu) dostane
  // po načtení fokus, aby ho uživatel (i se čtečkou obrazovky) nepřehlédl
  document.querySelector('[data-error-summary], [data-autofocus]')?.focus();

  document.querySelectorAll('form[data-validate]').forEach((form) => {
    // Hlášky zobrazujeme sami, ne bublinami prohlížeče
    form.noValidate = true;

    const fields = Array.from(form.elements).filter(
      (element) => element.matches('input, textarea, select') && element.type !== 'hidden',
    );

    // Pole, která uživatel změnil – chybu po opuštění ukážeme jen u nich
    const touched = new WeakSet();

    const check = (field) => {
      const message = validateField(field);
      showFieldError(field, message);
      return message;
    };

    form.addEventListener('input', (event) => {
      const field = event.target;
      touched.add(field);
      if (field.getAttribute('aria-invalid') === 'true') {
        check(field);
      }
    });

    // Výběr souboru je hotová volba – zkontrolujeme ho hned, ne až po opuštění pole
    form.addEventListener('change', (event) => {
      if (event.target.type === 'file') {
        check(event.target);
      }
    });

    form.addEventListener('focusout', (event) => {
      if (touched.has(event.target)) {
        check(event.target);
      }
    });

    form.addEventListener('submit', (event) => {
      const errors = fields
        .map((field) => ({ field, message: check(field) }))
        .filter(({ message }) => message);

      if (errors.length > 0) {
        event.preventDefault();
        event.stopImmediatePropagation();
        showErrorSummary(form, errors).focus();
        return;
      }

      showErrorSummary(form, []);
    });
  });

  /* ---------------------------------------------------------------------
   * Počítadlo znaků u dlouhých polí (data-char-count)
   *
   * Místo pevného maxlength, který by vložený text potichu ořízl, ukazuje,
   * kolik znaků zbývá nebo o kolik je text delší. Čtečce obrazovky se stav
   * ohlásí až po chvíli bez psaní, aby nepřerušovala každé stisknuté klávese.
   * ------------------------------------------------------------------- */
  document.querySelectorAll('[data-char-count]').forEach((field) => {
    const max = Number(field.getAttribute('maxlength'));
    if (!max) {
      return;
    }

    field.removeAttribute('maxlength');
    field.dataset.maxLength = String(max);

    const counter = document.createElement('p');
    counter.className = 'char-count';
    counter.id = `${field.id}-count`;
    counter.setAttribute('aria-hidden', 'true');

    const announcer = document.createElement('p');
    announcer.className = 'visually-hidden';
    announcer.setAttribute('aria-live', 'polite');

    field.after(counter, announcer);

    const describedBy = field.getAttribute('aria-describedby');
    field.setAttribute('aria-describedby', describedBy ? `${describedBy} ${counter.id}` : counter.id);

    const describe = () => {
      const remaining = max - length(normalize(field));
      if (remaining >= 0) {
        return `Zbývá ${formatNumber(remaining)} ${plural(remaining, 'znak', 'znaky', 'znaků')}`;
      }
      const over = -remaining;
      return `Máte o ${formatNumber(over)} ${plural(over, 'znak', 'znaky', 'znaků')} víc, než je povoleno`;
    };

    let timer;
    const update = (announce) => {
      const text = describe();
      counter.textContent = text;
      counter.classList.toggle('char-count--over', text.startsWith('Máte'));

      clearTimeout(timer);
      if (announce) {
        timer = setTimeout(() => {
          announcer.textContent = text;
        }, 1000);
      }
    };

    field.addEventListener('input', () => update(true));
    update(false);
  });

  /* ---------------------------------------------------------------------
   * Ochrana proti dvojímu odeslání a ztrátě rozepsaných údajů
   * ------------------------------------------------------------------- */
  document.querySelectorAll('form[data-unsaved-warning]').forEach((form) => {
    // Formulář vrácený s chybami obsahuje údaje, o které by uživatel přišel
    let dirty = 'dirty' in form.dataset;
    let submitting = false;

    form.addEventListener('input', () => {
      dirty = true;
    });

    form.addEventListener('submit', () => {
      submitting = true;
    });

    window.addEventListener('beforeunload', (event) => {
      if (dirty && !submitting) {
        event.preventDefault();
        event.returnValue = '';
      }
    });
  });

  document.querySelectorAll('[data-busy-text]').forEach((button) => {
    const { form } = button;
    const originalText = button.textContent;
    let busy = false;

    // Kontrola formuláře běží dřív (zastaví odeslání s chybami),
    // sem se dostane jen formulář, který se opravdu odesílá
    form.addEventListener('submit', (event) => {
      if (busy) {
        event.preventDefault();
        return;
      }
      busy = true;
      button.textContent = button.dataset.busyText;
      button.setAttribute('aria-disabled', 'true');
    });

    // Návrat tlačítkem Zpět může zobrazit stránku z cache – tlačítko obnovíme
    window.addEventListener('pageshow', () => {
      busy = false;
      button.textContent = originalText;
      button.removeAttribute('aria-disabled');
    });
  });
})();
