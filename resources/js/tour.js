import { driver } from 'driver.js';
import { tours } from './tours.js';

/*
 * Rondleiding voor nieuwe gebruikers (driver.js). De layout laadt dit script alleen als er
 * op deze pagina nog een rondleiding niet is gezien (App\Support\Tours) en geeft de namen mee.
 * Bij afronden of wegklikken wordt dat per gebruiker opgeslagen via route tours.seen.
 */
(() => {
  const dataElement = document.getElementById('tour-data');

  if (!dataElement) {
    return;
  }

  const { unseen, url, token } = JSON.parse(dataElement.textContent);
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Langer dan dit wachten we niet op animaties van de pagina.
  const MAX_WAIT_MS = 2500;

  // Alleen op home zijn er tabbladen (#screen-home, #screen-ranglijst, #screen-leren).
  function currentTour() {
    const screen = document.querySelector('main.screen:not(.hidden)');
    const name = screen ? screen.id.replace('screen-', '') : unseen[0];

    return unseen.includes(name) ? name : null;
  }

  // Wacht tot de pagina stilstaat, anders meet driver.js de verkeerde positie.
  function pageSettled() {
    const animations = document.getAnimations()
      .filter((animation) => Number.isFinite(animation.effect?.getComputedTiming().endTime))
      .map((animation) => animation.finished);

    return Promise.race([
      Promise.allSettled([document.fonts.ready, ...animations]),
      new Promise((resolve) => window.setTimeout(resolve, MAX_WAIT_MS)),
    ]);
  }

  // Het eerste zichtbare element met deze naam (op home bestaan ook verborgen tabbladen).
  function findElement(name) {
    return Array.from(document.querySelectorAll(`[data-tour="${name}"]`))
      .find((element) => element.getClientRects().length > 0);
  }

  // Stappen over iets dat nu niet op de pagina staat, vallen weg.
  function stepsFor(name) {
    return (tours[name] ?? []).flatMap(({ target, title, description }) => {
      const popover = { title, description };

      if (!target) {
        return [{ popover }];
      }

      const element = findElement(target);

      return element ? [{ element, popover }] : [];
    });
  }

  function scrollPage(top) {
    window.scrollTo({ top, behavior: reduceMotion ? 'instant' : 'smooth' });
  }

  // Desktop: scrollt het element in beeld als het (deels) buiten beeld of achter de navigatiebalk staat.
  function scrollToElement(element) {
    const footer = document.querySelector('.upmove-footer');

    if (!element || element === footer) {
      return;
    }

    const { top, bottom } = element.getBoundingClientRect();
    const visibleBottom = footer ? footer.getBoundingClientRect().top : window.innerHeight;

    if (top < 0 || bottom > visibleBottom) {
      scrollPage(window.scrollY + (top + bottom - window.innerHeight) / 2);
    }
  }

  /*
   * Telefoon (ook liggend): de kaart staat vast onderaan (zie tour.css), of bovenaan als het
   * element daar niet boven past. De pagina scrollt zo dat het element in de vrije ruimte staat.
   * plannedScroll = waar de pagina naartoe scrollt; tijdens het scrollen klopt scrollY nog niet.
   */
  const phone = window.matchMedia('(max-width: 640px), (max-height: 500px)');
  const root = document.documentElement;
  const GAP = 20;
  let plannedScroll = 0;

  function placeOnPhone(element) {
    const card = document.querySelector('.upmove-tour');
    const footer = document.querySelector('.upmove-footer');

    root.classList.remove('upmove-tour-top');
    root.style.removeProperty('--tour-bottom');

    if (!element) {
      return;
    }

    const { top, height } = element.getBoundingClientRect();

    // De navigatiebalk zelf: de kaart komt er vlak boven.
    if (element === footer) {
      root.style.setProperty('--tour-bottom', `${window.innerHeight - top + GAP}px`);
      return;
    }

    // Hoogte van de kaart met de afstand tot de schermrand; bij de eerste stap nog een schatting.
    const reserved = (card ? window.innerHeight - card.getBoundingClientRect().top : 200) + GAP;
    const pageTop = top + window.scrollY;
    const maxScroll = Math.max(0, root.scrollHeight - window.innerHeight);

    // Waar moet de pagina staan om het element tussen `from` en `to` te tonen, en wat blijft verborgen?
    const plan = (from, to) => {
      const hiddenAt = (scroll) =>
        Math.max(0, from - (pageTop - scroll)) + Math.max(0, pageTop + height - scroll - to);

      if (hiddenAt(plannedScroll) === 0) {
        return { scroll: plannedScroll, hidden: 0 };
      }

      // In het midden van de vrije ruimte; een te hoog element met de bovenkant in beeld.
      const offset = Math.max(from, from + (to - from - height) / 2);
      const scroll = Math.min(maxScroll, Math.max(0, pageTop - offset));

      return { scroll, hidden: hiddenAt(scroll) };
    };

    const footerTop = footer ? footer.getBoundingClientRect().top : window.innerHeight;
    const below = plan(GAP, window.innerHeight - reserved);
    const above = plan(reserved, footerTop - GAP);
    const onTop = above.hidden < below.hidden;
    const { scroll } = onTop ? above : below;

    root.classList.toggle('upmove-tour-top', onTop);

    if (Math.abs(scroll - plannedScroll) > 1) {
      plannedScroll = scroll;
      scrollPage(scroll);
    }
  }

  function beforeStep(element, config) {
    // Ronde uitsnede om de pilvormige navigatiebalk.
    config.stageRadius = element?.matches('.upmove-footer') ? 40 : 18;

    if (phone.matches) {
      plannedScroll = window.scrollY;
      placeOnPhone(element);
    } else {
      scrollToElement(element);
    }
  }

  // Toestel gedraaid, of de adresbalk van de browser klapt in of uit.
  function onResize() {
    const element = active?.getActiveStep()?.element;

    if (phone.matches) {
      plannedScroll = window.scrollY;
      placeOnPhone(element);
    } else {
      scrollToElement(element);
    }

    active?.refresh();
  }

  // Focusrand alleen bij bediening met het toetsenbord, niet bij tikken (zie tour.css).
  function onKeydown() {
    root.classList.add('upmove-tour-keyboard');
  }

  function cleanUp() {
    window.removeEventListener('resize', onResize);
    document.removeEventListener('keydown', onKeydown, true);
    root.classList.remove('upmove-tour-top', 'upmove-tour-keyboard');
    root.style.removeProperty('--tour-bottom');
  }

  function markSeen(name) {
    const index = unseen.indexOf(name);

    if (index !== -1) {
      unseen.splice(index, 1);
    }

    // keepalive: het verzoek loopt door als je direct naar een andere pagina gaat.
    fetch(url, {
      method: 'POST',
      keepalive: true,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
      },
      body: JSON.stringify({ tour: name }),
    }).catch(() => {
      // Niet gelukt: de rondleiding komt bij het volgende bezoek nog een keer.
    });
  }

  let active = null;

  async function start() {
    await pageSettled();

    const name = currentTour();

    if (!name || active || document.querySelector('dialog[open]')) {
      return;
    }

    const steps = stepsFor(name);

    if (steps.length === 0) {
      return;
    }

    active = driver({
      steps,
      animate: !reduceMotion,
      scrollIntoView: false,
      // Niet wegscrollen onder de uitleg; het script scrollt zelf.
      allowScroll: false,
      onHighlightStarted: (_, step, { config }) => beforeStep(step.element, config),
      // Nu is de echte hoogte van de kaart bekend.
      onPopoverPositioned: (_, { driver: tour }) => {
        if (phone.matches) {
          placeOnPhone(tour.getActiveStep()?.element);
        }
      },
      showProgress: true,
      showButtons: ['previous', 'next', 'close'],
      progressText: '{{current}} van {{total}}',
      nextBtnText: 'Volgende',
      prevBtnText: 'Vorige',
      doneBtnText: 'Klaar',
      closeBtnLabel: 'Rondleiding overslaan',
      popoverClass: 'upmove-tour',
      stagePadding: 8,
      stageRadius: 18,
      // Tijdens de rondleiding werkt de pagina zelf niet; naast de kaart tikken sluit niet per ongeluk.
      disableActiveInteraction: true,
      overlayClickBehavior: 'none',
      onDestroyed: () => {
        active = null;
        cleanUp();
        markSeen(name);
      },
    });
    window.addEventListener('resize', onResize);
    document.addEventListener('keydown', onKeydown, true);
    active.drive();
  }

  // Ander tabblad op home (footer-nav.js).
  window.addEventListener('upmove:screen-changed', start);

  start();
})();
