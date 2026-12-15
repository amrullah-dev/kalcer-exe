// Theme toggle (dark default) persisted in localStorage.
(function () {
  const root = document.documentElement;
  const toggle = document.querySelector('[data-theme-toggle]');
  if (toggle) {
    const sync = () => {
      const isLight = root.dataset.theme === 'light';
      toggle.setAttribute('aria-pressed', String(isLight));
      toggle.setAttribute('aria-label', isLight ? 'Ganti ke mode gelap' : 'Ganti ke mode terang');
    };
    sync();
    toggle.addEventListener('click', () => {
      root.dataset.theme = root.dataset.theme === 'light' ? 'dark' : 'light';
      try {
        localStorage.setItem('theme', root.dataset.theme);
      } catch (err) {
        console.warn('Theme preference not saved:', err);
      }
      sync();
    });
  }

  // Reader: jump to the chapter chosen in the select.
  const select = document.querySelector('[data-chapter-select]');
  if (select) {
    select.addEventListener('change', () => {
      window.location.href = select.value;
    });
  }
})();
