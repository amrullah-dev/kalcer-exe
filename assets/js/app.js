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
      if (window.kalcerShowLoader) window.kalcerShowLoader();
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

// Page loader: a cute spinner while the next page is loading.
(function () {
  const root = document.documentElement;
  const loader = document.getElementById('page-loader');
  if (!loader) return;
  const msgEl = loader.querySelector('[data-loader-msg]');
  const messages = [
    'Lagi ngopi dulu...',
    'Compiling komik...',
    'Nunggu Yuka selesai deploy...',
    'Ngecek bug terakhir...',
    'Jangan panik, ini cuma 200 OK...',
    'Refill Americano...',
  ];
  let showTimer = 0;
  let msgTimer = 0;
  let failsafe = 0;

  function show() {
    if (root.classList.contains('is-loading')) return;
    let i = Math.floor(Math.random() * messages.length);
    if (msgEl) msgEl.textContent = messages[i];
    loader.setAttribute('aria-hidden', 'false');
    root.classList.add('is-loading');
    msgTimer = window.setInterval(() => {
      i = (i + 1) % messages.length;
      if (msgEl) msgEl.textContent = messages[i];
    }, 1400);
    // If the navigation never completes (cancelled, download…), do not trap the user.
    failsafe = window.setTimeout(hide, 12000);
  }

  function hide() {
    window.clearTimeout(showTimer);
    window.clearTimeout(failsafe);
    window.clearInterval(msgTimer);
    root.classList.remove('is-loading');
    loader.setAttribute('aria-hidden', 'true');
  }

  // Show right away so every click gets visible feedback.
  function scheduleShow() {
    window.clearTimeout(showTimer);
    showTimer = window.setTimeout(show, 0);
  }
  window.kalcerShowLoader = scheduleShow;

  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target instanceof Element ? e.target.closest('a[href]') : null;
    if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download')) return;
    const url = new URL(a.href, window.location.href);
    if (url.origin !== window.location.origin || !/^https?:$/.test(url.protocol)) return;
    // Same page, only the hash differs: that is an in-page scroll, not a navigation.
    if (url.pathname === window.location.pathname && url.search === window.location.search) return;
    scheduleShow();
  });

  // Back/forward cache restores the page with the loader still on: reset it.
  window.addEventListener('pageshow', (e) => { if (e.persisted) hide(); });
})();
