// Admin helpers: confirm destructive actions, preview chosen files, auto-slug.
(function () {
  // Confirm before submitting forms marked with data-confirm.
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  // Auto-fill slug from title while the slug field hasn't been edited by hand.
  const title = document.querySelector('[data-slug-source]');
  const slug = document.querySelector('[data-slug-target]');
  if (title && slug) {
    let touched = slug.value !== '';
    slug.addEventListener('input', () => { touched = slug.value !== ''; });
    title.addEventListener('input', () => {
      if (touched) return;
      slug.placeholder = title.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    });
  }

  // Image pick: preview uploaded file or chosen preset.
  document.querySelectorAll('[data-image-pick]').forEach((box) => {
    const preview = box.querySelector('.preview');
    const file = box.querySelector('input[type="file"]');
    const select = box.querySelector('select');
    if (!preview) return;
    file?.addEventListener('change', () => {
      const f = file.files?.[0];
      if (f) preview.src = URL.createObjectURL(f);
    });
    select?.addEventListener('change', () => {
      if (select.value) preview.src = select.selectedOptions[0].dataset.url;
    });
  });

  // Page upload dropzone: list chosen files, support drag & drop.
  const zone = document.querySelector('[data-dropzone]');
  if (zone) {
    const input = zone.querySelector('input[type="file"]');
    const list = document.querySelector('[data-file-list]');
    const max = Number(zone.dataset.maxFiles || 20);
    const render = () => {
      if (!list) return;
      const names = Array.from(input.files).map((f) => f.name)
        .sort((a, b) => a.localeCompare(b, undefined, { numeric: true }));
      list.innerHTML = '';
      names.forEach((n) => {
        const li = document.createElement('li');
        li.textContent = n;
        list.appendChild(li);
      });
      if (names.length > max) {
        const li = document.createElement('li');
        li.textContent = `Maksimal ${max} file per upload — sisanya upload di batch berikutnya.`;
        li.style.color = 'var(--vermilion)';
        list.appendChild(li);
      }
    };
    input.addEventListener('change', render);
    ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => {
      e.preventDefault();
      zone.classList.add('is-over');
    }));
    ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.remove('is-over')));
    zone.addEventListener('drop', (e) => {
      e.preventDefault();
      if (e.dataTransfer?.files?.length) {
        input.files = e.dataTransfer.files;
        render();
      }
    });
  }
})();
