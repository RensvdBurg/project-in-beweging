/*
 * Slide-overgang tussen pagina's (stijl: resources/css/page-transition.css).
 *
 * Bewust geen module en in de <head>: "pagereveal" komt vóór het eerste tekenen
 * van de nieuwe pagina, dus deze code moet dan al geladen zijn (net als app-settings.js).
 *
 * Wanneer:
 *   - klik op een gewone link naar een andere pagina van de site;
 *   - terug/vooruit met de knoppen van de browser.
 * Niet bij formulieren (like, reactie, opslaan, …), herladen of links met data-transition="none".
 *
 * Richting "terug" (nieuwe pagina schuift van links in):
 *   - links met data-transition="back" (de terug-pijltjes) en rel="prev" (Vorige);
 *   - in de onderste navigatie een tab links van de huidige;
 *   - de terugknop van de browser.
 */
(() => {
  const storageKey = 'upmove:page-transition';
  const backClass = 'page-transition-back';
  let pendingDirection = null;

  const remember = (direction) => {
    try {
      if (direction) {
        sessionStorage.setItem(storageKey, direction);
      } else {
        sessionStorage.removeItem(storageKey);
      }
    } catch {
      // Geen sessionStorage (privévenster): dan gewoon vooruit.
    }
  };

  const recall = () => {
    try {
      const direction = sessionStorage.getItem(storageKey);
      sessionStorage.removeItem(storageKey);
      return direction;
    } catch {
      return null;
    }
  };

  const linkDirection = (link) => {
    if (link.dataset.transition === 'back' || link.relList.contains('prev')) {
      return 'back';
    }

    // Onderste navigatie: naar een tab links van de huidige = terug.
    if (link.closest('.upmove-footer')) {
      const items = Array.from(document.querySelectorAll('.upmove-footer a.nav-item'));
      const current = items.findIndex((item) => item.getAttribute('aria-current') === 'page');
      const target = items.indexOf(link);

      if (current !== -1 && target !== -1 && target < current) {
        return 'back';
      }
    }

    return 'forward';
  };

  const traverseDirection = (activation) => {
    if (activation?.navigationType !== 'traverse' || !activation.from || !activation.entry) {
      return null;
    }

    return activation.entry.index < activation.from.index ? 'back' : 'forward';
  };

  // ===== Oude pagina: welke klik start de navigatie? =====
  // Op window in de bubbelfase, zodat we zien of een ander script de klik al afhandelt
  // (bijv. footer-nav.js wisselt op home van tab zonder nieuwe pagina).
  window.addEventListener('click', (event) => {
    pendingDirection = null;

    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

    if (
      !link
      || event.defaultPrevented
      || event.button !== 0
      || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
      || (link.target && link.target !== '_self')
      || link.hasAttribute('download')
      || link.dataset.transition === 'none'
    ) {
      return;
    }

    const url = new URL(link.href, window.location.href);
    const here = window.location;

    // Andere site, of alleen naar een #anker op dezelfde pagina: geen overgang.
    if (url.origin !== here.origin || (url.pathname === here.pathname && url.search === here.search)) {
      return;
    }

    pendingDirection = linkDirection(link);
  });

  // Formulieren (like, reactie, opslaan, …) nooit animeren.
  document.addEventListener('submit', () => {
    pendingDirection = null;
  }, true);

  window.addEventListener('pageswap', (event) => {
    if (!event.viewTransition) {
      return;
    }

    const direction = traverseDirection(event.activation) ?? pendingDirection;
    pendingDirection = null;

    if (direction === null) {
      remember(null);
      event.viewTransition.skipTransition();
      return;
    }

    remember(direction);
  });

  // ===== Nieuwe pagina: richting toepassen =====
  window.addEventListener('pagereveal', (event) => {
    const stored = recall();

    if (!event.viewTransition) {
      return;
    }

    const direction = traverseDirection(window.navigation?.activation) ?? stored;

    if (direction === null) {
      event.viewTransition.skipTransition();
      return;
    }

    const root = document.documentElement;
    root.classList.toggle(backClass, direction === 'back');
    event.viewTransition.finished.finally(() => root.classList.remove(backClass));
  });

  // Terug via de browser met een pagina uit de cache: opnieuw beginnen.
  window.addEventListener('pageshow', () => {
    pendingDirection = null;
  });
})();
