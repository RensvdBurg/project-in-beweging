/*
 * Afbeelding kiezen voor een nieuwe activiteit: gewone <input type="file">
 * met een voorbeeldweergave.
 */
(() => {
  const preview = document.getElementById('activity-image-preview');
  const fileInput = document.getElementById('activity-image');

  if (!(fileInput instanceof HTMLInputElement) || !(preview instanceof HTMLImageElement)) {
    return;
  }

  let objectUrl = null;

  fileInput.addEventListener('change', () => {
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl);
      objectUrl = null;
    }

    const file = fileInput.files?.[0];
    preview.classList.toggle('hidden', !file);

    if (file) {
      objectUrl = URL.createObjectURL(file);
      preview.src = objectUrl;
    } else {
      preview.removeAttribute('src');
    }
  });
})();
