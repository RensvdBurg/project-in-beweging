/*
 * "Samen in beweging": activiteitkaarten (home, /community en profielpagina's).
 *
 * - Reactiepaneel open- en dichtklappen: de knop heeft data-comments-toggle en
 *   verwijst via aria-controls naar het paneel.
 * - Liken, reageren en een reactie verwijderen zonder dat de pagina herlaadt:
 *   het formulier wordt via fetch verstuurd en de server stuurt de bijgewerkte
 *   kaart terug (zelfde Blade-component), die op dezelfde plek wordt vervangen.
 *   Lukt dat niet, dan wordt het formulier gewoon verstuurd zoals vroeger.
 * - Dubbel tikken op een activiteit toont een hart en liket die als dat nog niet zo is.
 *
 * Alles via event delegation, zodat het ook werkt op vervangen kaarten.
 */
(() => {
  const lastTapBySurface = new WeakMap();
  const commentsAnimations = new WeakMap();
  const commentListAnimations = new WeakMap();

  const animateLikeHeart = (form) => {
    const heart = form.querySelector('[data-like-heart]');

    if (!heart) {
      return;
    }

    heart.classList.remove('is-animating');
    void heart.offsetWidth;
    heart.classList.add('is-animating');
  };

  const toggleCommentsPanel = (panel, button) => {
    const opening = button.getAttribute('aria-expanded') !== 'true';
    const previousAnimation = commentsAnimations.get(panel);
    const startHeight = panel.hidden ? 0 : panel.getBoundingClientRect().height;
    const startOpacity = panel.hidden ? 0 : Number.parseFloat(getComputedStyle(panel).opacity);

    button.setAttribute('aria-expanded', String(opening));

    if (previousAnimation) {
      panel.style.height = `${startHeight}px`;
      panel.style.opacity = String(Number.isFinite(startOpacity) ? startOpacity : 1);
      panel.style.overflow = 'hidden';
      previousAnimation.cancel();
    }

    if (opening) {
      panel.hidden = false;
    }

    const clearAnimationStyles = () => {
      panel.style.removeProperty('height');
      panel.style.removeProperty('opacity');
      panel.style.removeProperty('overflow');
    };

    if (!panel.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      previousAnimation?.cancel();
      panel.hidden = !opening;
      clearAnimationStyles();
      commentsAnimations.delete(panel);
      return;
    }

    const endHeight = opening ? panel.scrollHeight : 0;
    panel.style.overflow = 'hidden';

    const animation = panel.animate(
      [
        { height: `${startHeight}px`, opacity: Number.isFinite(startOpacity) ? startOpacity : 1 },
        { height: `${endHeight}px`, opacity: opening ? 1 : 0 },
      ],
      { duration: 160, easing: 'ease-out' },
    );

    commentsAnimations.set(panel, animation);
    animation.onfinish = () => {
      if (commentsAnimations.get(panel) !== animation) {
        return;
      }

      panel.hidden = !opening;
      clearAnimationStyles();
      commentsAnimations.delete(panel);
    };
  };

  const setCommentListExpanded = (list, expanded) => {
    const previousAnimation = commentListAnimations.get(list);
    const startHeight = list.getBoundingClientRect().height;

    if (previousAnimation) {
      list.style.height = `${startHeight}px`;
      list.style.overflow = 'hidden';
      previousAnimation.cancel();
    }

    list.querySelectorAll('[data-community-comment]').forEach((comment, index) => {
      comment.hidden = !expanded && index >= 2;
    });
    list.dataset.expanded = String(expanded);

    const clearAnimationStyles = () => {
      list.style.removeProperty('height');
      list.style.removeProperty('overflow');
    };

    if (!list.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      previousAnimation?.cancel();
      clearAnimationStyles();
      commentListAnimations.delete(list);
      return;
    }

    const fullHeight = list.scrollHeight;
    const maxHeight = Number.parseFloat(getComputedStyle(list).maxHeight);
    const endHeight = expanded && Number.isFinite(maxHeight) ? Math.min(fullHeight, maxHeight) : fullHeight;
    list.style.overflow = 'hidden';

    const animation = list.animate(
      [{ height: `${startHeight}px` }, { height: `${endHeight}px` }],
      { duration: 160, easing: 'ease-out' },
    );

    commentListAnimations.set(list, animation);
    animation.onfinish = () => {
      if (commentListAnimations.get(list) !== animation) {
        return;
      }

      clearAnimationStyles();
      commentListAnimations.delete(list);
    };
  };

  document.addEventListener('pointerup', (event) => {
    const surface = event.target.closest('[data-double-tap-like]');

    if (!surface) {
      return;
    }

    const previousTap = lastTapBySurface.get(surface);
    const now = event.timeStamp;
    const isDoubleTap = previousTap
      && now - previousTap.time <= 350
      && Math.hypot(event.clientX - previousTap.x, event.clientY - previousTap.y) <= 40;

    if (!isDoubleTap) {
      lastTapBySurface.set(surface, { time: now, x: event.clientX, y: event.clientY });
      return;
    }

    lastTapBySurface.delete(surface);

    const card = surface.closest('[data-community-card]');
    const heart = card?.querySelector('[data-double-tap-heart]');
    const likeForm = card?.querySelector('[data-like-form]');
    const likeButton = likeForm?.querySelector('button[aria-pressed]');

    if (heart) {
      heart.classList.remove('is-animating');
      void heart.offsetWidth;
      heart.classList.add('is-animating');
    }

    if (likeForm && likeButton?.getAttribute('aria-pressed') !== 'true' && likeForm.dataset.sending !== 'true') {
      animateLikeHeart(likeForm);
      likeForm.requestSubmit();
    }
  });

  document.addEventListener('click', (event) => {
    const likeButton = event.target.closest('[data-like-form] button[aria-pressed]');

    if (likeButton) {
      animateLikeHeart(likeButton.form);
    }

    const replyButton = event.target.closest('[data-reply-toggle]');

    if (replyButton) {
      document.querySelectorAll('[data-reply-toggle][aria-expanded="true"]').forEach((openButton) => {
        if (openButton === replyButton) {
          return;
        }

        const openPanel = document.getElementById(openButton.getAttribute('aria-controls'));

        if (openPanel) {
          toggleCommentsPanel(openPanel, openButton);
        }
      });

      const panel = document.getElementById(replyButton.getAttribute('aria-controls'));

      if (panel) {
        toggleCommentsPanel(panel, replyButton);

        if (replyButton.getAttribute('aria-expanded') === 'true') {
          panel.querySelector('input[name="body"]')?.focus();
        }
      }

      return;
    }

    const moreButton = event.target.closest('[data-comments-more]');

    if (moreButton) {
      const card = moreButton.closest('[data-community-card]');
      const comments = card?.querySelector('[data-community-comments]');
      const expanded = comments?.dataset.expanded !== 'true';

      if (comments) {
        setCommentListExpanded(comments, expanded);
        moreButton.textContent = expanded ? 'Zie minder' : 'Zie meer';
        moreButton.setAttribute('aria-expanded', String(expanded));

        if (expanded) {
          const panel = card.querySelector('[id^="reacties-"]');
          const commentsToggle = card.querySelector('[data-comments-toggle]');

          if (panel && commentsToggle?.getAttribute('aria-expanded') !== 'true') {
            toggleCommentsPanel(panel, commentsToggle);
          }
        }
      }

      return;
    }

    const button = event.target.closest('[data-comments-toggle]');

    if (!button) {
      return;
    }

    const panel = document.getElementById(button.getAttribute('aria-controls'));

    if (!panel) {
      return;
    }

    toggleCommentsPanel(panel, button);

    if (button.getAttribute('aria-expanded') === 'true') {
      const card = button.closest('[data-community-card]');
      const comments = card?.querySelector('[data-community-comments]');
      const moreButton = card?.querySelector('[data-comments-more]');

      if (comments && comments.dataset.expanded !== 'true') {
        setCommentListExpanded(comments, true);

        if (moreButton) {
          moreButton.textContent = 'Zie minder';
          moreButton.setAttribute('aria-expanded', 'true');
        }
      }

      panel.querySelector('input[name="body"]')?.focus();
    }
  });

  document.addEventListener('submit', async (event) => {
    const form = event.target;
    const card = form.closest('[data-community-card]');

    if (!card || form.dataset.sending === 'true') {
      if (card) {
        event.preventDefault();
      }
      return;
    }

    event.preventDefault();
    form.dataset.sending = 'true';

    const panel = card.querySelector('[id^="reacties-"]');
    const commentsExpanded = card.querySelector('[data-community-comments]')?.dataset.expanded === 'true';
    const isLikeForm = form.matches('[data-like-form]');
    const isCommentLikeForm = form.matches('[data-comment-like-form]');
    const isReplyForm = form.matches('[data-reply-comment-form]');
    const isMainCommentForm = form.matches('[data-main-comment-form]');
    const isCommentForm = isReplyForm || isMainCommentForm;
    const replyParentId = isReplyForm ? form.querySelector('input[name="parent_id"]')?.value : null;

    const data = new FormData(form);
    data.set('profile_from', card.dataset.profileFrom || 'home');

    if (panel && !panel.hidden) {
      data.set('open_comments', '1');
    }

    try {
      const response = await fetch(form.action, {
        method: 'POST', // _method (bijv. DELETE) zit in de FormData
        body: data,
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
      });

      if (!response.ok && response.status !== 422) {
        throw new Error(`HTTP ${response.status}`);
      }

      const { html } = await response.json();
      const template = document.createElement('template');
      template.innerHTML = html.trim();
      const newCard = template.content.firstElementChild;

      if (!newCard) {
        throw new Error('Lege kaart');
      }

      if (isLikeForm || isCommentLikeForm) {
        const formSelector = isCommentLikeForm ? '[data-comment-like-form]' : '[data-like-form]';
        const updatedLikeForm = [...newCard.querySelectorAll(formSelector)]
          .find((candidate) => candidate.action === form.action);
        const currentButton = form.querySelector('button[aria-pressed]');
        const updatedButton = updatedLikeForm?.querySelector('button[aria-pressed]');
        const currentHeart = form.querySelector('svg');
        const updatedHeart = updatedLikeForm?.querySelector('svg');
        const currentCount = currentButton?.querySelector('span');
        const updatedCount = updatedButton?.querySelector('span');

        if (!currentButton || !updatedButton || !currentHeart || !updatedHeart || !currentCount || !updatedCount) {
          throw new Error('Likeknop ontbreekt in de bijgewerkte kaart');
        }

        currentButton.className = updatedButton.className;
        currentButton.setAttribute('aria-pressed', updatedButton.getAttribute('aria-pressed'));
        currentButton.setAttribute('aria-label', updatedButton.getAttribute('aria-label'));
        currentHeart.setAttribute('fill', updatedHeart.getAttribute('fill'));
        currentCount.textContent = updatedCount.textContent;
        delete form.dataset.sending;
      } else {
        card.replaceWith(newCard);

        if (commentsExpanded) {
          const comments = newCard.querySelector('[data-community-comments]');
          const moreButton = newCard.querySelector('[data-comments-more]');

          if (comments && moreButton) {
            setCommentListExpanded(comments, true);
            moreButton.textContent = 'Zie minder';
            moreButton.setAttribute('aria-expanded', 'true');
          }
        }

        if (isCommentForm && response.ok) {
          if (isReplyForm) {
            const parentComment = [...newCard.querySelectorAll('[data-community-comment]')]
              .find((comment) => comment.dataset.commentId === replyParentId);
            parentComment?.querySelector('[data-community-reply]')?.classList.add('community-comment-enter');
          } else {
            newCard.querySelector('[data-community-comment]')?.classList.add('community-comment-enter');
          }
        }

        // Na een reactie (of een fout) direct verder kunnen typen.
        if (isCommentForm) {
          const replyInput = isReplyForm
            ? newCard.querySelector('[data-reply-comment-form] input[name="body"]')
            : newCard.querySelector('[data-main-comment-form] input[name="body"]');
          replyInput?.focus({ preventScroll: true });
        }
      }
    } catch {
      // Terugvallen op het gewone formulier (pagina herlaadt dan wel).
      delete form.dataset.sending;
      form.submit();
    }
  });
})();
