/*
 * Vrienden: eerst bevestigen voordat je een vriend verwijdert
 * (formulieren met data-confirm-friend, zie components/friend-action.blade.php).
 * Zonder JavaScript wordt het formulier gewoon verstuurd.
 */
(() => {
  document.querySelectorAll('form[data-confirm-friend]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const name = form.dataset.confirmFriend ?? '';

      if (!window.confirm(`Weet je zeker dat je ${name} uit je vrienden wilt verwijderen?`)) {
        event.preventDefault();
      }
    });
  });
})();
