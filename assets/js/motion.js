// Motion layer: scroll-reveal, header shadow, reader image fade-in and the
// cursor-following 3D tilt of the hero character. No dependencies.
// Everything here is progressive enhancement: with JS off, or with
// prefers-reduced-motion, the page simply renders static.
(function () {
  'use strict';

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  // ---------- Header gets a soft shadow once the page scrolls ----------
  const header = document.querySelector('.site-header');
  if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // ---------- Reader: fade comic pages in as they load ----------
  document.querySelectorAll('.reader-pages img').forEach((img) => {
    if (img.complete) return;
    img.classList.add('is-pending');
    const done = () => img.classList.remove('is-pending');
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', done, { once: true });
  });

  // ---------- Scroll reveal: elements appear one by one while scrolling ----------
  // With reduced motion the effect stays but is gentler (fade + a tiny rise).
  if (reduceMotion) document.documentElement.classList.add('reveal-soft');
  const groups = [
    ['.hero-copy > *', 90],
    ['.hero-visual', 0],
    ['.why-intro > *', 80],
    ['.cards-2x2 > .card', 90],
    ['.section-head', 0],
    ['.chapter-mascot', 0],
    ['.chapter-column > .btn', 0],
    ['.episode-list > *', 90],
    ['.comic-grid > *', 70],
    ['.reader-head', 0],
    ['.reader-nav', 0],
    ['.site-footer .container > *', 80],
  ];

  const targets = [];
  groups.forEach(([selector, step]) => {
    document.querySelectorAll(selector).forEach((el, i) => {
      if (el.classList.contains('reveal')) return;
      el.classList.add('reveal');
      el.style.setProperty('--i', String(Math.min(i, 8) * (step / 90)));
      targets.push(el);
    });
  });

  if ('IntersectionObserver' in window && targets.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        io.unobserve(el);
        el.classList.add('is-in');
        // Drop the helper classes afterwards so hover transforms work normally.
        window.setTimeout(() => el.classList.remove("reveal", "is-in"), 1800);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    targets.forEach((el) => io.observe(el));
  } else {
    targets.forEach((el) => el.classList.remove('reveal'));
  }

  // ---------- Hero: 3D tilt that follows the cursor ----------
  const visual = document.querySelector('.hero-visual');
  const character = visual && visual.querySelector('.hero-character');
  if (!visual || !character || !finePointer) return;

  const layers = Array.from(document.querySelectorAll('.hero [data-depth]')).map((el) => ({
    el,
    depth: parseFloat(el.dataset.depth) || 0,
  }));

  // The tilt only moves in response to the cursor. With reduced motion it is
  // kept but softened; the idle float and scroll reveals are switched off.
  const amp = reduceMotion ? 0.5 : 1;
  const MAX_ROT_Y = 18 * amp;  // degrees, left/right
  const MAX_ROT_X = 12 * amp;  // degrees, up/down
  const MAX_SHIFT = 14 * amp;  // px translation toward the cursor

  const target = { x: 0, y: 0 };   // normalised cursor offset, -1..1
  const current = { x: 0, y: 0 };
  let active = false;              // hero visible on screen
  let running = false;
  let last = 0;

  const clamp = (v) => Math.max(-1, Math.min(1, v));

  window.addEventListener('pointermove', (e) => {
    if (e.pointerType === 'touch') return;
    const rect = character.getBoundingClientRect();
    const cx = rect.left + rect.width / 2;
    const cy = rect.top + rect.height * 0.4;
    target.x = clamp((e.clientX - cx) / (window.innerWidth * 0.5));
    target.y = clamp((e.clientY - cy) / (window.innerHeight * 0.5));
    start();
  }, { passive: true });

  // Ease back to rest when the cursor leaves the window.
  document.documentElement.addEventListener('pointerleave', () => {
    target.x = 0;
    target.y = 0;
    start();
  });

  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => {
      active = entry.isIntersecting;
      if (active) start();
    }, { threshold: 0 }).observe(visual);
  } else {
    active = true;
  }

  function start() {
    if (running || !active) return;
    running = true;
    last = performance.now();
    requestAnimationFrame(frame);
  }

  function frame(now) {
    const dt = Math.min(0.05, (now - last) / 1000);
    last = now;
    const k = 1 - Math.exp(-dt * 7); // frame-rate independent easing
    current.x += (target.x - current.x) * k;
    current.y += (target.y - current.y) * k;

    character.style.setProperty('--ry', (current.x * MAX_ROT_Y).toFixed(2) + 'deg');
    character.style.setProperty('--rx', (-current.y * MAX_ROT_X).toFixed(2) + 'deg');
    character.style.setProperty('--tx', (current.x * MAX_SHIFT).toFixed(2) + 'px');
    character.style.setProperty('--ty', (current.y * MAX_SHIFT * 0.5).toFixed(2) + 'px');
    // The hard comic shadow swings to the opposite side of the cursor.
    character.style.setProperty('--sx', (6 - current.x * 8).toFixed(2) + 'px');
    character.style.setProperty('--sy', (6 - current.y * 6).toFixed(2) + 'px');

    layers.forEach(({ el, depth }) => {
      el.style.setProperty('--px', (current.x * depth).toFixed(2) + 'px');
      el.style.setProperty('--py', (current.y * depth).toFixed(2) + 'px');
    });

    const settled = Math.abs(target.x - current.x) < 0.001 && Math.abs(target.y - current.y) < 0.001;
    if (settled || !active) {
      running = false;
      return;
    }
    requestAnimationFrame(frame);
  }
})();
