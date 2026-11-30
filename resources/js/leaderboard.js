(() => {
  const tabsContainer = document.querySelector('[data-ranking-tabs]');
  const panelsContainer = document.querySelector('[data-ranking-panels]');

  if (!tabsContainer || !panelsContainer) {
    return;
  }

  const tabs = Array.from(document.querySelectorAll('[data-ranking-tab]'));
  const panels = Array.from(panelsContainer.querySelectorAll('[data-ranking-panel]'));
  const duration = 420;
  let activeCategory = tabs.find((tab) => tab.hasAttribute('aria-current'))?.dataset.rankingTab ?? 'algemeen';
  let isAnimating = false;

  function setActiveTab(category) {
    tabsContainer.dataset.activeCategory = category;

    tabs.forEach((tab) => {
      const active = tab.dataset.rankingTab === category;

      tab.classList.toggle('text-white', active);
      tab.classList.toggle('text-muted', !active);
      tab.classList.toggle('hover:bg-app-bg', !active);

      if (active) {
        tab.setAttribute('aria-current', 'page');
      } else {
        tab.removeAttribute('aria-current');
      }
    });
  }

  function resetPanelStyles(panel) {
    panel.style.position = '';
    panel.style.top = '';
    panel.style.left = '';
    panel.style.right = '';
    panel.style.width = '';
  }

  function showCategory(category, animate = true) {
    if (category === activeCategory || isAnimating) {
      return;
    }

    const tab = tabs.find((item) => item.dataset.rankingTab === category);
    const incoming = panels.find((panel) => panel.dataset.rankingPanel === category);
    const outgoing = panels.find((panel) => panel.dataset.rankingPanel === activeCategory);

    if (!tab || !incoming || !outgoing) {
      return;
    }

    const url = new URL(tab.href);
    history.replaceState(history.state, '', url);
    setActiveTab(category);

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!animate || reduceMotion || typeof incoming.animate !== 'function') {
      outgoing.hidden = true;
      outgoing.setAttribute('aria-hidden', 'true');
      incoming.hidden = false;
      incoming.setAttribute('aria-hidden', 'false');
      activeCategory = category;
      return;
    }

    const direction = tabs.findIndex((item) => item.dataset.rankingTab === category)
      > tabs.findIndex((item) => item.dataset.rankingTab === activeCategory)
      ? 1
      : -1;
    const outgoingHeight = outgoing.getBoundingClientRect().height;

    incoming.hidden = false;
    incoming.setAttribute('aria-hidden', 'false');
    incoming.style.position = 'absolute';
    incoming.style.top = '0';
    incoming.style.left = '0';
    incoming.style.right = '0';
    incoming.style.width = '100%';

    const incomingHeight = incoming.getBoundingClientRect().height;

    outgoing.style.position = 'absolute';
    outgoing.style.top = '0';
    outgoing.style.left = '0';
    outgoing.style.right = '0';
    outgoing.style.width = '100%';
    panelsContainer.style.height = `${outgoingHeight}px`;
    panelsContainer.setAttribute('aria-busy', 'true');
    isAnimating = true;
    activeCategory = category;

    let finishedAnimations = 0;
    const animations = [];
    const finish = () => {
      finishedAnimations += 1;

      if (finishedAnimations < 3) {
        return;
      }

      outgoing.hidden = true;
      outgoing.setAttribute('aria-hidden', 'true');
      animations.forEach((animation) => {
        animation.onfinish = null;
        animation.cancel();
      });
      resetPanelStyles(outgoing);
      resetPanelStyles(incoming);
      panelsContainer.style.height = '';
      panelsContainer.removeAttribute('aria-busy');
      isAnimating = false;
    };

    const options = {
      duration,
      easing: 'cubic-bezier(0.2, 0.75, 0.25, 1)',
      fill: 'both',
    };

    const outgoingAnimation = outgoing.animate([
      { transform: 'translateX(0)' },
      { transform: `translateX(${-direction * 100}%)` },
    ], options);
    const incomingAnimation = incoming.animate([
      { transform: `translateX(${direction * 100}%)` },
      { transform: 'translateX(0)' },
    ], options);
    const heightAnimation = panelsContainer.animate([
      { height: `${outgoingHeight}px` },
      { height: `${incomingHeight}px` },
    ], options);
    animations.push(outgoingAnimation, incomingAnimation, heightAnimation);

    outgoingAnimation.onfinish = finish;
    incomingAnimation.onfinish = finish;
    heightAnimation.onfinish = finish;
  }

  tabs.forEach((tab) => {
    tab.addEventListener('click', (event) => {
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
      }

      event.preventDefault();
      showCategory(tab.dataset.rankingTab);
    });
  });
})();
