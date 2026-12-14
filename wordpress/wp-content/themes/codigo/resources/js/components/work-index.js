import { reducedMotion } from '../utils/motion.js';
import { fetchPage } from '../utils/fetch-page.js';
import { initCarousel } from './carousel.js';

/**
 * Work page (app/work.php): the Index bar, the Project grid and the Project list without page reloads.
 *
 * - Index bar (views/blocks/index-bar.blade.php): hovering one of the words (View, Sort, Filter) opens the three
 *   lists together (.is-expanded); the pointer can then move anywhere over the words and their lists
 *   (.index-bar__menus, as tall as the longest list) and they stay open; a moment after it leaves that area they close.
 *   Choosing something in them (a sort, a sector, a sub-sector, Clear) keeps them open until a word is clicked, Esc is
 *   pressed or the page is clicked elsewhere (Pablo: "when it clicks on any of them they stay"); choosing a view
 *   closes them. Clicking a word opens them and keeps them open, or closes them (Figma recording: a click on
 *   "Filter" closes); on touch screens only clicks work. Keyboard: tabbing in opens, Esc closes.
 *   (0.8.1: before, the whole white strip opened them, and as they closed the projects moved back under the pointer,
 *   which could open them again.)
 *   Filter (0.8.3, Figma prototype): hovering a sector previews it: the other sectors fade, "Clear" shows and, if it
 *   has sub-sectors, a "+" follows it and they show in the fourth column (moving right into them keeps them). Leaving
 *   the sectors and that column brings back the chosen state. Keyboard focus on a sector does the same.
 *   Opening and closing (0.8.2, from the Figma prototype HoverFiltersFigma.mov): one edge wipes down over all the
 *   lists at once, 0.365s, on cubic-bezier(.1, .5, .2, .95); closing plays the same movement backwards (fast at
 *   first is the end of the opening: it starts slowly and speeds up). Turning round half-way continues from where it
 *   is. The lists don't fade. Figma lays the lists over the images; here (George) the projects are pushed down with
 *   the edge instead: at the top of the page they stay where they are until the edge reaches them (250 from the top)
 *   and then move with it; with the bar stuck to the top they move with the edge from the start.
 *   The edge is --index-panel (the height of the lists shown, CSS: .index-bar__menus), the push --index-gap (the
 *   margin under the bar), both set here every frame.
 * - Choices (View, Sort, Filter, Clear, the list's column titles, "View project grid") are ordinary links with the
 *   state in the address (they work without JavaScript). Here the page at the new address is fetched and its bar and
 *   projects replace the ones on screen; the address bar changes, so Back / Forward and sharing work.
 * - "View more work": the next 12 projects are added to the grid (the address doesn't change).
 * - Collaborations (0.8.5) and Sites (0.9.0): each row's projects scroll sideways (components/carousel.js), also
 *   after a swap.
 * - List: the project's image follows the cursor over the rows (George: like Snøhetta's "Disciplines"); it trails
 *   the pointer and settles in about half a second. Not on touch screens, nor with reduced motion.
 * - A failed request falls back to a normal page load.
 */
const BAR = '[data-index-bar]';
const REGION = '[data-work-region]';
const ROW = '[data-work-region="list"] .wp-block-post';
const AREA = '.index-bar__menus';     // the words and their lists
const TITLE = '.index-bar__label';    // a word: View, Sort, Filter
const CLOSE_DELAY = 250;              // ms after the pointer leaves the area
const DURATION = 365;                 // ms, opening or closing (Figma prototype)
const EASE = [0.1, 0.5, 0.2, 0.95];   // the opening's cubic-bezier; the closing plays it backwards

// y of a CSS cubic-bezier(x1, y1, x2, y2) at time t (0–1)
function cubicBezier([x1, y1, x2, y2], t) {
  if (t <= 0 || t >= 1) return t <= 0 ? 0 : 1;
  const at = (a, b, s) => 3 * (1 - s) * (1 - s) * s * a + 3 * (1 - s) * s * s * b + s * s * s;
  let lo = 0;
  let hi = 1;
  let s = t;
  for (let i = 0; i < 24; i++) {
    if (at(x1, x2, s) < t) lo = s;
    else hi = s;
    s = (lo + hi) / 2;
  }
  return at(y1, y2, s);
}

export function initWorkIndex(doc = document) {
  if (!doc.querySelector(`${BAR}, ${REGION}`)) return null;

  const root = doc.documentElement;
  const bar = () => doc.querySelector(BAR);
  let controller = null;
  let held = null;   // 'open': opened by a click or a choice, stays open · 'closed': closed by a click while hovered
  let closeTimer = 0;
  let progress = 0;  // 0 closed … 1 open, in time (the curve is applied in render())
  let direction = 0;
  let frameId = 0;
  let lastTime = 0;

  // Marks the bar's place in the page, to tell whether the bar is stuck to the top
  let marker = null;
  if (bar()) {
    marker = doc.createElement('span');
    marker.className = 'index-bar__marker';
    marker.setAttribute('aria-hidden', 'true');
    bar().before(marker);
    bar().classList.add('is-ready');
  }

  // Collaborations and Sites: each row's projects are a carousel named after the row
  function initRows() {
    doc.querySelectorAll(':is(.is-work-collab, .is-work-site-row) > .wp-block-post-template:not(.is-carousel)').forEach((track) => {
      const name = track.closest('li')?.querySelector('.work-collab-name, .work-site-name')?.textContent.trim();
      if (name) track.setAttribute('aria-label', name);
      initCarousel(track);
    });
  }
  initRows();

  /* ---------- The bar: open, close, push ---------- */

  // Filter: show a sector's sub-sectors while it is hovered (null: back to the chosen sector's)
  function preview(b, slug) {
    if ((b.dataset.preview || null) === slug) return;
    if (slug) b.dataset.preview = slug;
    else delete b.dataset.preview;
    b.classList.toggle('is-previewing', !!slug);
    b.querySelectorAll('.index-bar__menu--filter li[data-sector], .index-bar__sublist')
      .forEach((el) => el.classList.toggle('is-previewed', el.dataset.sector === slug));
    if (progress >= 1) render();   // a longer list of sub-sectors needs more room
  }

  function setOpen(on) {
    const b = bar();
    if (!b) return;
    if (!on) preview(b, null);
    b.classList.toggle('is-expanded', on);
    b.querySelectorAll('.index-bar__label').forEach((label) => label.setAttribute('aria-expanded', String(on)));
    direction = on ? 1 : -1;
    if (reducedMotion()) {
      progress = on ? 1 : 0;
      render();
      return;
    }
    if (!frameId) {
      lastTime = performance.now();
      frameId = requestAnimationFrame(step);
    }
  }

  function step(now) {
    progress = Math.min(1, Math.max(0, progress + (direction * (now - lastTime)) / DURATION));
    lastTime = now;
    render();
    frameId = (direction > 0 ? progress < 1 : progress > 0) ? requestAnimationFrame(step) : 0;
  }

  // The edge (--index-panel) and the push (--index-gap) for the current progress
  function render() {
    const b = bar();
    if (!b) return;
    const area = b.querySelector(AREA);
    const head = b.querySelector('.index-bar__head');
    b.classList.toggle('is-moving', progress > 0 && progress < 1);
    if (!area || !head || progress <= 0) {
      b.style.removeProperty('--index-panel');
      b.style.removeProperty('--index-gap');
      return;
    }
    const full = Math.max(0, area.scrollHeight - head.offsetHeight);   // the lists' whole height
    b.style.setProperty('--index-panel', `${full * cubicBezier(EASE, progress)}px`);

    // At the top of the page the projects start where the bar ends, never above 250 (Figma); with the bar stuck,
    // the space under it stays as it is, so they move with the edge
    const stuck = marker && marker.getBoundingClientRect().top < b.getBoundingClientRect().top - 1;
    if (stuck) {
      b.style.removeProperty('--index-gap');
    } else {
      const space = parseFloat(getComputedStyle(b).getPropertyValue('--index-area')) || 0;   // registered: px here
      b.style.setProperty('--index-gap', `${Math.max(0, space - b.offsetHeight)}px`);
    }
  }

  // Over the words and their lists (a little margin, so a list's edge doesn't close them)
  function inArea(b, x, y) {
    const r = b.querySelector(AREA)?.getBoundingClientRect();
    return !!r && x >= r.left - 12 && x <= r.right + 12 && y >= r.top - 12 && y <= r.bottom + 12;
  }
  const isHovered = (b) => !!b.querySelector(AREA)?.matches(':hover');

  function cancelClose() {
    clearTimeout(closeTimer);
    closeTimer = 0;
  }

  function closeSoon() {
    if (closeTimer) return;
    closeTimer = setTimeout(() => {
      closeTimer = 0;
      const b = bar();
      if (b && held !== 'open' && !b.querySelector(':focus-visible')) setOpen(false);
    }, CLOSE_DELAY);
  }

  // Positions, not enter / leave events: the bar is replaced after every choice and grows while it opens
  doc.addEventListener('pointermove', (event) => {
    if (event.pointerType === 'touch') return;
    const b = bar();
    if (!b) return;
    const inside = inArea(b, event.clientX, event.clientY);
    if (!inside && held === 'closed') held = null;   // clicked shut: a word opens them again once the pointer has left
    if (b.classList.contains('is-expanded')) {
      if (inside || held === 'open') cancelClose();
      else closeSoon();
      const sector = event.target.closest?.('.index-bar__menu--filter li[data-sector]');
      if (sector) preview(b, sector.dataset.sector);
      else if (!event.target.closest?.('.index-bar__menu--filter .index-bar__drop, .index-bar__menu--sub')) preview(b, null);
    } else if (held !== 'closed' && event.target.closest?.(`${BAR} ${TITLE}`)) {
      setOpen(true);
    }
  }, { passive: true });

  root.addEventListener('pointerleave', () => {
    if (bar()?.classList.contains('is-expanded') && held !== 'open') closeSoon();
  });

  doc.addEventListener('focusin', (event) => {
    const b = event.target.closest?.(BAR);
    if (!b || !event.target.matches(':focus-visible')) return;
    if (!b.classList.contains('is-expanded')) setOpen(true);
    const sector = event.target.closest('.index-bar__menu--filter li[data-sector]');
    if (sector) preview(b, sector.dataset.sector);
    else if (!event.target.closest('.index-bar__menu--sub')) preview(b, null);
  });

  doc.addEventListener('focusout', (event) => {
    const b = event.target.closest?.(BAR);
    if (b && !b.contains(event.relatedTarget) && held !== 'open' && !isHovered(b)) setOpen(false);
  });

  doc.addEventListener('keydown', (event) => {
    const b = event.key === 'Escape' ? bar() : null;
    if (!b || !b.classList.contains('is-expanded')) return;
    held = isHovered(b) ? 'closed' : null;
    cancelClose();
    setOpen(false);
    if (b.contains(event.target)) {
      (event.target.closest('.index-bar__menu')?.querySelector('.index-bar__label') || b.querySelector('.index-bar__label'))?.focus();
    }
  });

  addEventListener('resize', render);

  /* ---------- Links: follow them in the background ---------- */

  function swap(next) {
    const now = bar();
    const fresh = next.querySelector(BAR);
    if (now && fresh) {
      // The new bar opens in the state the old one was in (no animation: it is already open)
      const open = now.classList.contains('is-expanded');
      fresh.classList.add('is-ready');
      fresh.classList.toggle('is-expanded', open);
      fresh.querySelectorAll('.index-bar__label').forEach((label) => label.setAttribute('aria-expanded', String(open)));
      fresh.classList.toggle('is-moving', progress > 0 && progress < 1);
      now.replaceWith(fresh);
      render();   // before it is painted: same edge, same push
    }
    doc.querySelectorAll(REGION).forEach((region) => {
      const replacement = next.querySelector(`[data-work-region="${region.dataset.workRegion}"]`);
      if (replacement) region.replaceWith(replacement);
    });
    if (next.title) doc.title = next.title;
    initRows();
  }

  // Below the bar's place in the page: back up to it, so the first results show
  function scrollToProjects() {
    if (!marker) return;
    const top = marker.getBoundingClientRect().top + scrollY;
    if (scrollY > top) scrollTo({ top, behavior: 'auto' });
  }

  async function go(href, { push = true, focusIndex = -1 } = {}) {
    controller?.abort();
    controller = new AbortController();
    root.classList.add('is-work-loading');
    try {
      const next = await fetchPage(href, controller.signal);
      hideThumb();
      swap(next);
      if (push) history.pushState({ work: true }, '', href);
      scrollToProjects();
      if (focusIndex >= 0) bar()?.querySelectorAll('a[data-work-link]')[focusIndex]?.focus({ preventScroll: true });
      render();
    } catch (error) {
      if (error.name !== 'AbortError') location.assign(href);
    } finally {
      root.classList.remove('is-work-loading');
    }
  }

  async function loadMore(link) {
    if (link.dataset.loading) return;
    link.dataset.loading = 'true';
    const keyboard = link.matches(':focus-visible');
    root.classList.add('is-work-loading-more');
    try {
      const next = await fetchPage(link.href);
      const grid = doc.querySelector('[data-work-region="grid"]');
      const fresh = next.querySelector('[data-work-region="grid"]');
      const items = [...(fresh?.querySelectorAll('.wp-block-post-template > li') ?? [])];
      grid.querySelector('.wp-block-post-template')?.append(...items);
      const pager = grid.querySelector('.wp-block-query-pagination');
      const freshPager = fresh?.querySelector('.wp-block-query-pagination');
      if (freshPager) pager?.replaceWith(freshPager);
      else pager?.remove();
      if (keyboard) items[0]?.querySelector('a')?.focus();
    } catch (error) {
      location.assign(link.href);
    } finally {
      root.classList.remove('is-work-loading-more');
    }
  }

  doc.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    // A word in the bar: open the lists and keep them open, or close them
    const label = event.target.closest(`${BAR} .index-bar__label`);
    if (label) {
      const open = bar().classList.contains('is-expanded');
      held = open ? 'closed' : 'open';
      cancelClose();
      setOpen(!open);
      return;
    }

    // Anywhere else on the page: kept-open lists close
    if (!event.target.closest(BAR) && held === 'open') {
      held = null;
      setOpen(false);
    }

    const more = event.target.closest('[data-work-region="grid"] .wp-block-query-pagination-next');
    if (more) {
      event.preventDefault();
      loadMore(more);
      return;
    }

    const link = event.target.closest('a[data-work-link]');
    if (!link) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || url.pathname !== location.pathname) return;
    event.preventDefault();

    // Choosing a view closes the lists (Figma); any other choice in them keeps them open
    const inBar = link.closest(BAR);
    if (link.hasAttribute('data-work-view') || link.closest('.work-view-switch')) {
      held = null;
      cancelClose();
      setOpen(false);
    } else if (inBar) {
      held = 'open';
      cancelClose();
    }
    const focusIndex = inBar && doc.activeElement === link ? [...inBar.querySelectorAll('a[data-work-link]')].indexOf(link) : -1;
    go(url.href, { focusIndex });
  });

  addEventListener('popstate', () => go(location.href, { push: false }));
  history.replaceState({ work: true }, '', location.href);

  /* ---------- List: the project's image follows the cursor ---------- */

  const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
  let thumb = null;
  let image = null;
  let src = '';
  let shown = false;
  let frame = 0;
  let last = 0;
  const target = { x: 0, y: 0 };
  const at = { x: 0, y: 0 };

  function place() {
    const u = innerWidth / 1920;
    const offset = 380 * u;   // Snøhetta's "Disciplines" list (Pablo's ProjectListHoverEffect.mov): ~380 at 1920
    const w = thumb.offsetWidth;
    const h = thumb.offsetHeight;
    // Right of the cursor, centred on it; near the right edge, on its left
    const left = at.x + offset + w > innerWidth - 20 * u ? at.x - offset - w : at.x + offset;
    thumb.style.transform = `translate3d(${left}px, ${at.y - h / 2}px, 0)`;
  }

  // Eases towards the cursor: 14% of the distance every 60th of a second (settles in about half a second)
  function tick(now) {
    const k = 1 - Math.pow(0.86, Math.min(100, now - last) / (1000 / 60));
    last = now;
    at.x += (target.x - at.x) * k;
    at.y += (target.y - at.y) * k;
    place();
    frame = Math.abs(target.x - at.x) > 0.3 || Math.abs(target.y - at.y) > 0.3 ? requestAnimationFrame(tick) : 0;
  }

  function hideThumb() {
    if (!shown) return;
    shown = false;
    thumb.classList.remove('is-shown');
  }

  doc.addEventListener('pointermove', (event) => {
    if (event.pointerType !== 'mouse' || !finePointer.matches || reducedMotion()) return;
    const next = event.target.closest?.(ROW)?.querySelector('[data-thumb]')?.dataset.thumb;
    if (!next) {
      hideThumb();
      return;
    }
    if (!thumb) {
      thumb = doc.createElement('div');
      thumb.className = 'work-thumb';
      thumb.setAttribute('aria-hidden', 'true');
      image = new Image();
      image.alt = '';
      image.decoding = 'async';
      image.addEventListener('load', () => { if (shown) place(); });
      thumb.append(image);
      doc.body.append(thumb);
    }
    target.x = event.clientX;
    target.y = event.clientY;
    if (next !== src) {
      src = next;
      image.src = src;
    }
    if (!shown) {
      // Appears at the cursor, then follows it
      shown = true;
      at.x = target.x;
      at.y = target.y;
      place();
      thumb.classList.add('is-shown');
    }
    if (!frame) {
      last = performance.now();
      frame = requestAnimationFrame(tick);
    }
  }, { passive: true });

  root.addEventListener('pointerleave', hideThumb);

  return { go, setOpen };
}
