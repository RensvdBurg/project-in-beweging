  (() => {

    const navItems =
      document.querySelectorAll('.nav-item[data-screen]');

    const screens =
      document.querySelectorAll('.screen');

    const footer =
      document.querySelector('.upmove-footer');

    // Alle items van de balk op volgorde (ook Instellingen, dat geen data-screen heeft).
    const footerItems =
      footer ? Array.from(footer.querySelectorAll('a.nav-item')) : [];

    const indexStorageKey = 'upmove:nav-index';

    const activeIndex = () =>
      footerItems.findIndex((item) => item.getAttribute('aria-current') === 'page');

    // Glazen "pil" achter het actieve icoon naar tab nummer `index` schuiven.
    function moveIndicator(index) {
      if (footer && index >= 0) {
        footer.style.setProperty('--active-index', String(index));
      }
    }


    /*
     * Naar een andere pagina via de balk: daar schuift de pil vanaf de oude tab
     * naar de nieuwe (we onthouden de oude positie even in sessionStorage).
     */
    footerItems.forEach((item) => {
      item.addEventListener('click', () => {
        try {
          sessionStorage.setItem(indexStorageKey, String(activeIndex()));
        } catch {
          // Geen sessionStorage: dan staat de pil direct goed.
        }
      });
    });

    (() => {
      let previous = null;

      try {
        previous = sessionStorage.getItem(indexStorageKey);
        sessionStorage.removeItem(indexStorageKey);
      } catch {
        return;
      }

      const indicator = footer?.querySelector('.upmove-glass-indicator');
      const target = footer?.style.getPropertyValue('--active-index');

      if (!indicator || previous === null || previous === '-1' || previous === target) {
        return;
      }

      // Eerst zonder animatie op de oude plek, daarna naar de nieuwe.
      indicator.style.transition = 'none';
      footer.style.setProperty('--active-index', previous);
      indicator.getBoundingClientRect();
      indicator.style.transition = '';
      requestAnimationFrame(() => footer.style.setProperty('--active-index', target));
    })();


    /*
     * Op Home kunnen we zonder reload tussen
     * Home, Ranglijst, Leren en Statistieken wisselen.
     *
     * Op settings.php bestaan deze schermen niet,
     * dus werkt de href gewoon als normale link.
     */
    function openScreen(screenName, updateUrl = true) {

      const target =
        document.getElementById(`screen-${screenName}`);

      if (!target) {
        return false;
      }


      screens.forEach((screen) => {

        screen.classList.toggle(
          'hidden',
          screen !== target
        );

      });


      navItems.forEach((item) => {

        const active =
          item.dataset.screen === screenName;

        item.classList.toggle(
          'text-orange',
          active
        );

        item.classList.toggle(
          'text-[#656c77]',
          !active
        );


        if (active) {

          item.setAttribute(
            'aria-current',
            'page'
          );

        } else {

          item.removeAttribute(
            'aria-current'
          );

        }

      });

      moveIndicator(
        footerItems.findIndex((item) => item.dataset.screen === screenName)
      );


      /*
       * URL veranderen naar bijvoorbeeld:
       *
       * ?screen=ranglijst
       *
       * Daardoor kan je dezelfde pagina
       * ook rechtstreeks openen.
       */
      if (updateUrl) {

        const url =
          new URL(window.location.href);

        url.searchParams.set(
          'screen',
          screenName
        );

        history.replaceState({},
          '',
          url
        );

      }

      // Bij wisselen van scherm altijd bovenaan beginnen (direct, niet vloeiend:
      // dit gebeurt tijdens de slide-overgang).
      window.scrollTo({ top: 0, left: 0, behavior: 'instant' });

      return true;
    }


    // Laat andere scripts (tour.js) weten dat er een ander tabblad in beeld staat.
    function announceScreen() {
      window.dispatchEvent(new CustomEvent('upmove:screen-changed'));
    }


    /*
     * Wisselen van tab op home met dezelfde slide-overgang als tussen pagina's
     * (resources/css/page-transition.css): naar een tab rechts = vooruit, links = terug.
     * Zonder ondersteuning (of met "minder beweging") gewoon direct wisselen.
     */
    function switchScreen(item, screenName) {

      const from = activeIndex();
      const to = footerItems.indexOf(item);
      const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      if (
        typeof document.startViewTransition !== 'function'
        || reduceMotion
        || from === -1
        || from === to
      ) {
        openScreen(screenName, true);
        announceScreen();
        return;
      }

      const root = document.documentElement;
      root.classList.toggle('page-transition-back', to < from);

      const transition = document.startViewTransition(() => {
        openScreen(screenName, true);
      });

      transition.finished.finally(() => {
        root.classList.remove('page-transition-back');
        announceScreen();
      });

    }


    navItems.forEach((item) => {

      item.addEventListener('click', (event) => {

        const screenName =
          item.dataset.screen;

        /*
         * Bestaat het scherm op deze pagina?
         * Dan blijven we op dezelfde pagina.
         */
        if (
          document.getElementById(
            `screen-${screenName}`
          )
        ) {

          event.preventDefault();

          // Geen nieuwe pagina: de onthouden positie van de pil is niet nodig.
          try {
            sessionStorage.removeItem(indexStorageKey);
          } catch {
            // Geen sessionStorage.
          }

          switchScreen(item, screenName);

        }

        /*
         * Bestaat het scherm niet?
         * Bijvoorbeeld als we op settings.php zitten.
         *
         * Dan wordt event.preventDefault NIET uitgevoerd
         * en volgt de browser gewoon de href.
         */

      });

    });


    /*
     * Bij het openen van de homepage kijken
     * of bijvoorbeeld ?screen=leren is meegegeven.
     */
    if (screens.length > 0) {

      const params =
        new URLSearchParams(
          window.location.search
        );

      const requestedScreen =
        params.get('screen') || 'home';


      if (
        document.getElementById(
          `screen-${requestedScreen}`
        )
      ) {

        openScreen(
          requestedScreen,
          false
        );

      } else {

        openScreen(
          'home',
          false
        );

      }

    }

  })();
