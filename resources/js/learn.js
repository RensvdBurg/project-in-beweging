/*
 * Leren: zoeken en bladeren door de challenges.
 */
(() => {
  const searchInput = document.getElementById('challenge-search');
  const challengeList = document.getElementById('challenge-list');
  const emptyMessage = document.getElementById('challenge-search-empty');
  const carousel = document.getElementById('challenge-carousel');
  const pagination = document.getElementById('challenge-pagination');
  const pageDots = document.getElementById('challenge-page-dots');
  const pageStatus = document.getElementById('challenge-page-status');

  if (!challengeList || !emptyMessage || !carousel || !pagination || !pageDots
    || !pageStatus) {
    return;
  }

  const pageSize = 6;
  const challenges = Array.from(challengeList.querySelectorAll('li[data-search]'));
  let visibleChallenges = challenges;
  let currentPage = 0;
  let pointerStart = null;
  let suppressClickUntil = 0;
  let indicatorTransitionFinish = null;
  const normalize = (value) => value
    .toLocaleLowerCase('nl')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '');

  const createPageIndicator = (page, pageCount, slot) => {
    let indicator;
    if (page < 0 || page >= pageCount) {
      indicator = document.createElement('span');
      indicator.className = 'challenge-page-indicator challenge-page-indicator--empty';
      indicator.setAttribute('aria-hidden', 'true');
    } else {
      indicator = document.createElement('button');
      indicator.type = 'button';
      indicator.className = 'challenge-page-indicator';
      indicator.dataset.pageIndex = String(page);
      indicator.setAttribute('aria-label', `Pagina ${page + 1} van ${pageCount}`);

      const dot = document.createElement('span');
      dot.className = 'challenge-page-indicator-dot';
      dot.setAttribute('aria-hidden', 'true');
      const count = document.createElement('span');
      count.className = 'challenge-page-indicator-count';
      count.setAttribute('aria-hidden', 'true');
      indicator.append(dot, count);
    }

    indicator.style.left = `${slot * 48}px`;
    if (indicator instanceof HTMLButtonElement) {
      updatePageIndicatorState(indicator, pageCount);
    }
    return indicator;
  };

  const updatePageIndicatorState = (indicator, pageCount) => {
    const page = Number(indicator.dataset.pageIndex);
    const count = indicator.querySelector('.challenge-page-indicator-count');
    const isCurrent = page === currentPage;

    indicator.setAttribute('aria-label', `Pagina ${page + 1} van ${pageCount}`);
    if (isCurrent) {
      indicator.setAttribute('aria-current', 'page');
      count.textContent = String(page + 1);
    } else {
      indicator.removeAttribute('aria-current');
      count.textContent = '';
    }
  };

  const renderPageIndicators = (pageCount) => {
    pageDots.replaceChildren();
    for (let slot = 0; slot < 3; slot += 1) {
      pageDots.append(createPageIndicator(currentPage + slot - 1, pageCount, slot));
    }
    pageDots.removeAttribute('aria-busy');
    pageStatus.textContent = `Pagina ${currentPage + 1} van ${pageCount}`;
  };

  const slidePageIndicators = (pageCount, direction, focusIndicator) => {
    const indicators = Array.from(pageDots.children);
    if (indicators.length !== 3) {
      renderPageIndicators(pageCount);
      return;
    }

    const movingForward = direction === 'next';
    const hadFocus = pageDots.contains(document.activeElement);
    const incomingPage = currentPage + (movingForward ? 1 : -1);
    const incoming = createPageIndicator(incomingPage, pageCount, movingForward ? 2 : 0);
    const outgoing = movingForward ? indicators[0] : indicators[2];
    const targetIndicators = movingForward
      ? [indicators[1], indicators[2], incoming]
      : [incoming, indicators[0], indicators[1]];

    if (movingForward) {
      outgoing.style.left = '0px';
      targetIndicators.forEach((indicator, slot) => {
        indicator.style.left = `${slot * 48}px`;
        indicator.style.translate = '48px 0px';
      });
    } else {
      incoming.style.translate = '-48px 0px';
      indicators[0].style.left = '48px';
      indicators[0].style.translate = '-48px 0px';
      indicators[1].style.left = '96px';
      indicators[1].style.translate = '-48px 0px';
      outgoing.style.left = '144px';
      outgoing.style.translate = '-48px 0px';
    }

    if (incoming instanceof HTMLButtonElement) {
      incoming.style.opacity = '0';
    }
    [outgoing, ...targetIndicators].forEach((indicator) => {
      if (indicator instanceof HTMLButtonElement) {
        indicator.disabled = true;
      }
    });
    outgoing.setAttribute('aria-hidden', 'true');
    if (outgoing instanceof HTMLButtonElement) {
      outgoing.tabIndex = -1;
    }

    pageDots.setAttribute('aria-busy', 'true');
    pageDots.replaceChildren(...(movingForward
      ? [outgoing, ...targetIndicators]
      : [...targetIndicators, outgoing]));
    pageDots.getBoundingClientRect();

    outgoing.style.translate = movingForward ? '-48px 0px' : '48px 0px';
    outgoing.style.opacity = '0';
    targetIndicators.forEach((indicator) => {
      indicator.style.translate = '0px 0px';
    });
    if (incoming instanceof HTMLButtonElement) {
      incoming.style.opacity = '1';
    }

    const movingIndicator = movingForward ? indicators[2] : indicators[0];
    const finish = (restoreFocus = false) => {
      if (indicatorTransitionFinish !== finish) {
        return;
      }
      window.clearTimeout(transitionTimeout);
      movingIndicator.removeEventListener('transitionend', handleTransitionEnd);
      pageDots.replaceChildren(...targetIndicators);
      targetIndicators.forEach((indicator, slot) => {
        indicator.style.left = `${slot * 48}px`;
        indicator.style.translate = '';
        indicator.style.opacity = '';
        if (indicator instanceof HTMLButtonElement) {
          indicator.disabled = false;
          updatePageIndicatorState(indicator, pageCount);
        }
      });
      pageDots.removeAttribute('aria-busy');
      pageStatus.textContent = `Pagina ${currentPage + 1} van ${pageCount}`;
      indicatorTransitionFinish = null;

      if (focusIndicator || restoreFocus || hadFocus) {
        pageDots.querySelector('[aria-current="page"]')?.focus();
      }
    };
    const handleTransitionEnd = (event) => {
      if (event.target === movingIndicator && event.propertyName === 'translate') {
        finish();
      }
    };

    indicatorTransitionFinish = finish;
    movingIndicator.addEventListener('transitionend', handleTransitionEnd);
    const transitionTimeout = window.setTimeout(() => finish(), 420);
  };

  const animateVisibleChallenges = () => {
    const firstIndex = currentPage * pageSize;
    const pageChallenges = visibleChallenges.slice(firstIndex, firstIndex + pageSize);
    challenges.forEach((challenge) => challenge.classList.remove('challenge-card-entering'));
    pageChallenges.forEach((challenge, index) => {
      challenge.style.setProperty('--challenge-enter-delay', `${index * 90}ms`);
    });
    requestAnimationFrame(() => {
      pageChallenges.forEach((challenge) => {
        if (!challenge.hidden) {
          challenge.classList.add('challenge-card-entering');
        }
      });
    });
  };

  const renderPage = (page, direction = 'next', animateIndicators = false, animateChallenges = false, focusIndicator = false) => {
    if (indicatorTransitionFinish) {
      indicatorTransitionFinish(false);
    }
    const previousPage = currentPage;
    const pageCount = Math.ceil(visibleChallenges.length / pageSize);
    currentPage = Math.max(0, Math.min(page, pageCount - 1));

    challenges.forEach((challenge) => {
      const visibleIndex = visibleChallenges.indexOf(challenge);
      challenge.hidden = visibleIndex < 0
        || Math.floor(visibleIndex / pageSize) !== currentPage;
    });

    pagination.hidden = pageCount < 2;
    if (pageCount < 2) {
      pageDots.replaceChildren();
      pageDots.removeAttribute('aria-busy');
      pageStatus.textContent = pageCount > 0 ? `Pagina 1 van ${pageCount}` : '';
    } else if (animateIndicators && Math.abs(currentPage - previousPage) === 1) {
      slidePageIndicators(pageCount, direction, focusIndicator);
    } else {
      renderPageIndicators(pageCount);
    }

    if (animateChallenges) {
      animateVisibleChallenges();
    }

    challengeList.classList.remove('challenge-page-animating');
    challengeList.dataset.direction = direction;
    requestAnimationFrame(() => {
      challengeList.classList.add('challenge-page-animating');
    });
  };

  const changePage = (page, focusIndicator = false) => {
    if (page === currentPage || indicatorTransitionFinish) {
      return;
    }
    renderPage(page, page > currentPage ? 'next' : 'previous', true, true, focusIndicator);
  };

  pageDots.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
      return;
    }
    const indicator = event.target.closest('button.challenge-page-indicator');
    if (indicator instanceof HTMLButtonElement && !indicator.disabled) {
      changePage(Number(indicator.dataset.pageIndex), true);
    }
  });

  const updateResults = (animateChallenges = false) => {
    if (indicatorTransitionFinish) {
      indicatorTransitionFinish(false);
    }
    const query = normalize(searchInput instanceof HTMLInputElement ? searchInput.value.trim() : '');
    visibleChallenges = challenges.filter((challenge) =>
      normalize(challenge.dataset.search || '').includes(query));
    currentPage = 0;
    emptyMessage.hidden = visibleChallenges.length > 0;
    renderPage(currentPage, 'next', false, animateChallenges);
  };

  updateResults(true);

  if (searchInput instanceof HTMLInputElement) {
    searchInput.addEventListener('input', updateResults);
  }

  carousel.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'mouse' || event.target instanceof Element
      && event.target.closest('button')) {
      return;
    }
    pointerStart = { x: event.clientX, y: event.clientY };
  });

  carousel.addEventListener('pointerup', (event) => {
    if (!pointerStart) {
      return;
    }
    const deltaX = event.clientX - pointerStart.x;
    const deltaY = event.clientY - pointerStart.y;
    pointerStart = null;

    if (Math.abs(deltaX) < 50 || Math.abs(deltaX) <= Math.abs(deltaY)) {
      return;
    }

    const pageCount = Math.ceil(visibleChallenges.length / pageSize);
    const targetPage = currentPage + (deltaX < 0 ? 1 : -1);
    if (targetPage >= 0 && targetPage < pageCount) {
      suppressClickUntil = Date.now() + 500;
      changePage(targetPage);
    }
  });

  carousel.addEventListener('pointercancel', () => {
    pointerStart = null;
  });

  carousel.addEventListener('click', (event) => {
    if (Date.now() < suppressClickUntil && event.target instanceof Element
      && event.target.closest('#challenge-list a, .challenge-page-indicator')) {
      event.preventDefault();
      event.stopPropagation();
    }
  }, true);

  carousel.addEventListener('keydown', (event) => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
      return;
    }
    event.preventDefault();
    changePage(currentPage + (event.key === 'ArrowRight' ? 1 : -1));
  });

  challengeList.addEventListener('animationend', (event) => {
    if (event.target === challengeList) {
      challengeList.classList.remove('challenge-page-animating');
    }
  });
})();

/*
 * Swipe naar rechts op een challengebeschrijving brengt je terug naar het overzicht.
 */
(() => {
  const detail = document.getElementById('challenge-detail');
  const backLink = detail?.querySelector('a[data-learn-transition]');

  if (!detail || !(backLink instanceof HTMLAnchorElement)) {
    return;
  }

  let pointerStart = null;

  detail.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'mouse' || event.target instanceof Element
      && event.target.closest('a, button, input')) {
      return;
    }

    pointerStart = { x: event.clientX, y: event.clientY };
    detail.setPointerCapture(event.pointerId);
  });

  detail.addEventListener('pointerup', (event) => {
    if (!pointerStart) {
      return;
    }

    const deltaX = event.clientX - pointerStart.x;
    const deltaY = event.clientY - pointerStart.y;
    pointerStart = null;

    if (deltaX >= 70 && deltaX > Math.abs(deltaY)) {
      backLink.click();
    }
  });

  detail.addEventListener('pointercancel', () => {
    pointerStart = null;
  });
})();

/*
 * Slide-overgang (resources/css/learn-page-transition.css) alleen bij links met
 * data-learn-transition: een challenge openen, "Wat is dit?" en "Alle challenges".
 *
 * Home laat de overgang altijd toe (zodat hij ook werkt als je Leren via de
 * navbar opent zonder herladen); bij alle andere navigaties vanaf deze pagina,
 * zoals het versturen van een formulier, wordt hij overgeslagen.
 */
(() => {
  let learnNavigation = false;

  document.addEventListener('click', (event) => {
    learnNavigation = event.target.closest('a[data-learn-transition]') !== null;
  }, true);

  window.addEventListener('pageswap', (event) => {
    if (event.viewTransition && !learnNavigation) {
      event.viewTransition.skipTransition();
    }

    learnNavigation = false;
  });

  // Terug via de browser (pagina uit de cache): opnieuw beginnen.
  window.addEventListener('pageshow', () => {
    learnNavigation = false;
  });
})();
