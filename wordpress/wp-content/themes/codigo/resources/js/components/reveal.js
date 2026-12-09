import { reducedMotion } from '../utils/motion.js';
import { coverFit, windowRect } from '../utils/cover-fit.js';

/**
 * Reveal: a "window grows to cover" animation (from the homepage prototype's hero).
 *
 * A first image (the "before", e.g. the Alfriston photo) is shown; a square window grows from a point over it and
 * shows the block's own image through it (e.g. the x-ray); the S, + and C of the logo slide out of the window onto
 * its corners; then the window grows to fill the block, carrying the letters to the block's corners, and the
 * headline rises into place. At the end the block is exactly the normal Cover.
 *
 * Markup (printed by app/blocks.php for a core Cover with "Reveal" on):
 *   .reveal[data-reveal='{…}']
 *     .reveal__base > img          the "before" image (same size and framing as the Cover's image)
 *     .reveal__frame > svg.reveal__mark--s|plus|c   (optional)
 *     .reveal__layer               everything the Cover had: its image, overlay and content
 *       [data-reveal-lift="4"]     rises this many % of the block's height into place while the window grows
 *
 * Config (data-reveal JSON): x, y, size (window: % of the image; size = % of its width, square), focal [x, y],
 * mark (true/false: the S + C letters), trigger 'load' | 'inview' | 'manual', intro, replay 'visit' | 'always',
 * and optional timings in ms: tWindow, tMark, tOpen, duration, pop, markIn, plus easing.
 * (The timings have their own names: `mark` is the letters switch, and a `true` there must never become a delay.)
 *
 * Intro (only with trigger 'load'): the page waits for it (no scrolling, header hidden: html.is-intro) and any
 * scroll, key or click skips it. With replay 'visit' (Appearance → Codigo Theme settings) it plays once per browser
 * session; afterwards, and with reduced motion, the page opens on the final state. A tiny script in <head>
 * (app/blocks.php) adds html.is-intro before the first paint, so the final picture never flashes.
 *
 * The grow uses the Web Animations API on clip-path and transforms only (no layout per frame).
 * initReveal(el) → { play(), skip(), finished }; fires reveal:open and reveal:done on el.
 */
const DEFAULTS = {
  tWindow: 1100,    // ms after start: the window appears (growing from a point for `pop` ms)
  tMark: 3200,      // the S, + and C slide out of the window
  tOpen: 5800,      // the window grows to fill the block
  duration: 1100,   // grow time
  pop: 1100,
  markIn: 900,
  easing: 'cubic-bezier(.76, 0, .24, 1)',
};
const SKIP_EVENTS = ['wheel', 'touchstart', 'keydown', 'pointerdown'];

const storage = {
  get: (k) => { try { return sessionStorage.getItem(k); } catch { return null; } },
  set: (k, v) => { try { sessionStorage.setItem(k, v); } catch { /* private mode: plays every time */ } },
};
export const introKey = () => `sc-intro:${location.pathname}`;

export function initReveal(el) {
  let cfg = {};
  try { cfg = JSON.parse(el.dataset.reveal || '{}'); } catch { /* defaults */ }
  const opt = { ...DEFAULTS, x: 40, y: 40, size: 10, focal: [0.5, 0.5], mark: true, trigger: 'load', ...cfg };
  const html = document.documentElement;
  const isIntro = !!opt.intro && opt.trigger === 'load';

  const layer = el.querySelector(':scope > .reveal__layer');
  const baseImg = el.querySelector(':scope > .reveal__base img');
  const frame = opt.mark ? el.querySelector(':scope > .reveal__frame') : null;
  if (!layer || !baseImg) return null;
  const marks = frame ? {
    s: frame.querySelector('.reveal__mark--s'),
    plus: frame.querySelector('.reveal__mark--plus'),
    c: frame.querySelector('.reveal__mark--c'),
  } : {};
  const lifts = [...layer.querySelectorAll('[data-reveal-lift]')];

  const timers = [], anims = [];
  let g, done = false, resolve;
  const finished = new Promise((r) => { resolve = r; });
  const set = (state) => { el.dataset.state = state; };

  // The window, from % of the image to px in the block (object-fit: cover with the Cover's focal point)
  function place() {
    const W = el.clientWidth, H = el.clientHeight;
    const fit = coverFit(W, H, baseImg.naturalWidth, baseImg.naturalHeight, opt.focal);
    const { L, T, R, B } = windowRect(fit, opt);
    g = { W, H, L, T, R, B };
    g.inset = `inset(${T}px ${W - R}px ${H - B}px ${L}px)`;
    const cx = (L + R) / 2, cy = (T + B) / 2;
    g.point = `inset(${cy}px ${W - cx}px ${H - cy}px ${cx}px)`;
    if (el.dataset.state !== 'idle') layer.style.clipPath = g.inset;
    if (frame) Object.assign(frame.style, { left: `${L}px`, top: `${T}px`, width: `${R - L}px`, height: `${B - T}px` });
    el.style.setProperty('--rv-m', `${Math.min(R - L, B - T)}px`);   // the letters scale with the window
  }
  const onResize = () => { if (['idle', 'window', 'mark'].includes(el.dataset.state)) place(); };

  function finish() {
    if (done) return;
    done = true;
    timers.forEach(clearTimeout);
    anims.forEach((a) => a.cancel());
    removeEventListener('resize', onResize);
    SKIP_EVENTS.forEach((ev) => removeEventListener(ev, onSkipEvent));
    set('done');
    layer.style.clipPath = '';
    frame?.removeAttribute('style');
    el.style.removeProperty('--rv-m');
    el.classList.remove('is-closing');
    if (isIntro) html.classList.remove('is-intro');
    el.dispatchEvent(new CustomEvent('reveal:done'));
    resolve();
  }

  function open() {
    if (done || el.dataset.state === 'open') return;
    set('open');
    anims.forEach((a) => a.cancel());
    anims.length = 0;
    const { W, H, L, T, R, B } = g;
    const o = { duration: opt.duration, easing: opt.easing, fill: 'forwards' };
    // Clip and letters share duration and easing, so the letters stay locked to the corners
    anims.push(layer.animate([{ clipPath: g.inset }, { clipPath: 'inset(0px 0px 0px 0px)' }], o));
    const move = (m, dx, dy) => m && anims.push(m.animate([{ transform: 'none' }, { transform: `translate(${dx}px, ${dy}px)` }], o));
    move(marks.s, -L, -T);
    move(marks.plus, -L, H - B);
    move(marks.c, W - R, H - B);
    lifts.forEach((n) => anims.push(n.animate(
      [{ transform: `translateY(${(H * (Number(n.dataset.revealLift) || 4)) / 100}px)` }, { transform: 'none' }], o)));
    el.dispatchEvent(new CustomEvent('reveal:open'));
    timers.push(setTimeout(() => el.classList.add('is-closing'), opt.duration * 0.8));
    anims[0].finished.then(() => timers.push(setTimeout(finish, 400))).catch(() => {});
  }

  async function play() {
    if (done || el.dataset.state !== 'idle') return finished;
    if (reducedMotion()) { finish(); return finished; }
    // Wait for both images, so the window never shows a half-loaded picture
    await Promise.all([...el.querySelectorAll('img')].map((i) => i.decode().catch(() => {})));
    if (done) return finished;
    place();
    addEventListener('resize', onResize);
    timers.push(setTimeout(() => {
      set('window');
      layer.style.clipPath = g.inset;
      // grows from a point in the middle of the window to the full square
      anims.push(layer.animate([{ clipPath: g.point }, { clipPath: g.inset }], { duration: opt.pop, easing: 'cubic-bezier(.22, 1, .36, 1)' }));
    }, opt.tWindow));
    if (frame) {
      timers.push(setTimeout(() => {
        set('mark');
        // The letters start in the middle of the window (hidden behind the revealed layer) and slide out to its corners
        const hw = (g.R - g.L) / 2, hh = (g.B - g.T) / 2;
        const from = { s: [hw, hh], plus: [hw, -hh], c: [-hw, -hh] };
        Object.entries(marks).forEach(([k, m]) => m && anims.push(m.animate(
          [{ transform: `translate(${from[k][0]}px, ${from[k][1]}px)`, opacity: 0 }, { opacity: 1, offset: 0.3 }, { transform: 'none', opacity: 1 }],
          { duration: opt.markIn, easing: 'cubic-bezier(.22, 1, .36, 1)' })));
      }, opt.tMark));
    }
    timers.push(setTimeout(open, opt.tOpen));
    return finished;
  }

  /** Jump straight to the final grow (or, if it is already growing, to the end). */
  function skip() {
    if (done) return;
    if (el.dataset.state === 'open') { finish(); return; }
    if (el.dataset.state === 'idle' && !g) { finish(); return; }   // images not ready yet: just show the result
    timers.forEach(clearTimeout);
    timers.length = 0;
    layer.style.clipPath = g.inset;
    open();
  }

  // A scroll, key or click starts the final grow; once it is growing, more input doesn't cut it short
  function onSkipEvent() { if (el.dataset.state !== 'open') skip(); }

  set('idle');

  if (isIntro) {
    // Once per visit: a second visit in the same browser session opens on the final picture
    if ((opt.replay !== 'always' && storage.get(introKey())) || reducedMotion()) {
      finish();
      return { el, play, skip, finished };
    }
    storage.set(introKey(), '1');
    html.classList.add('is-intro');
    scrollTo(0, 0);
    SKIP_EVENTS.forEach((ev) => addEventListener(ev, onSkipEvent, { passive: true }));
  }

  if (opt.trigger === 'load') play();
  if (opt.trigger === 'inview') {
    const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { io.disconnect(); play(); } }, { threshold: 0.6 });
    io.observe(el);
  }

  return { el, play, skip, finished };
}
