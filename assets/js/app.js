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

// Mobile hamburger menu.
(function () {
  const nav = document.querySelector('.nav');
  const btn = document.querySelector('[data-nav-toggle]');
  if (!nav || !btn) return;
  const set = (open) => {
    nav.classList.toggle('is-open', open);
    btn.setAttribute('aria-expanded', String(open));
    btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
  };
  btn.addEventListener('click', () => set(!nav.classList.contains('is-open')));
  nav.querySelectorAll('.nav-links a').forEach((a) => a.addEventListener('click', () => set(false)));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && nav.classList.contains('is-open')) { set(false); btn.focus(); }
  });
  document.addEventListener('click', (e) => {
    if (nav.classList.contains('is-open') && !nav.contains(e.target)) set(false);
  });
  window.matchMedia('(min-width: 768px)').addEventListener('change', (e) => { if (e.matches) set(false); });
})();
