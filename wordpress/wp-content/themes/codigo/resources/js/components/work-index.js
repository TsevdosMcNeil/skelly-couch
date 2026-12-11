import { reducedMotion } from '../utils/motion.js';
import { fetchPage } from '../utils/fetch-page.js';

/**
 * Work page (app/work.php): the Index bar, the Project grid and the Project list without page reloads.
 *
 * - Index bar (views/blocks/index-bar.blade.php): hovering it opens View, Sort and Filter together (.is-expanded);
 *   leaving it closes them. Clicking a word opens them and keeps them open, or closes them (Figma recording: a click
 *   on "Filter" closes); on touch screens only the click works. Keyboard: tabbing in opens, Esc closes.
 *   The open lists push the projects down so they stay visible (George): at the top of the page the projects move
 *   only as far as the lists need (they start 250 from the top, Figma); with the bar stuck to the top they move by
 *   the whole height the lists add. CSS does the movement (margin under the bar, --index-gap).
 * - Choices (View, Sort, Filter, Clear, the list's column titles, "View project grid") are ordinary links with the
 *   state in the address (they work without JavaScript). Here the page at the new address is fetched and its bar and
 *   projects replace the ones on screen; the address bar changes, so Back / Forward and sharing work.
 * - "View more work": the next 12 projects are added to the grid (the address doesn't change).
 * - List: the project's image follows the cursor over the rows (George: like Snøhetta's "Disciplines"); it trails
 *   the pointer and settles in about half a second. Not on touch screens, nor with reduced motion.
 * - A failed request falls back to a normal page load.
 */
const BAR = '[data-index-bar]';
const REGION = '[data-work-region]';
const ROW = '[data-work-region="list"] .wp-block-post';

export function initWorkIndex(doc = document) {
  if (!doc.querySelector(`${BAR}, ${REGION}`)) return null;

  const root = doc.documentElement;
  const bar = () => doc.querySelector(BAR);
  let controller = null;
  let held = null;   // 'open': opened by a click, stays open · 'closed': closed by a click while hovered

  // Marks the bar's place in the page, to tell whether the bar is stuck to the top
  let marker = null;
  if (bar()) {
    marker = doc.createElement('span');
    marker.className = 'index-bar__marker';
    marker.setAttribute('aria-hidden', 'true');
    bar().before(marker);
    bar().classList.add('is-ready');
  }

  /* ---------- The bar: open, close, push ---------- */

  function setOpen(on) {
    const b = bar();
    if (!b) return;
    b.classList.toggle('is-expanded', on);
    b.querySelectorAll('.index-bar__label').forEach((label) => label.setAttribute('aria-expanded', String(on)));
    updateGap();
  }

  // The space under the bar: 250 − bar at the top of the page (less while the lists are open, never below 0);
  // unchanged while the bar is stuck, so the projects move by everything the lists add.
  function updateGap() {
    const b = bar();
    if (!b) return;
    if (!b.classList.contains('is-expanded')) {
      b.style.removeProperty('--index-gap');
      return;
    }
    const style = getComputedStyle(b);
    const area = parseFloat(style.getPropertyValue('--index-area')) || 0;      // registered lengths: px here
    const closed = parseFloat(style.getPropertyValue('--index-height')) || 0;
    let open = closed;
    b.querySelectorAll('.index-bar__drop').forEach((drop) => {
      const clip = drop.querySelector('.index-bar__clip');
      if (clip) open = Math.max(open, drop.offsetTop + clip.scrollHeight);
    });
    const stuck = marker && marker.getBoundingClientRect().top < b.getBoundingClientRect().top - 1;
    b.style.setProperty('--index-gap', `${Math.max(0, stuck ? area - closed : area - open)}px`);
  }

  const isHovered = (b) => b.matches(':hover');

  doc.addEventListener('pointerover', (event) => {
    if (event.pointerType === 'touch') return;
    const b = event.target.closest?.(BAR);
    if (!b || b.contains(event.relatedTarget)) return;
    if (held !== 'closed' && !b.classList.contains('is-expanded')) setOpen(true);
  });

  doc.addEventListener('pointerout', (event) => {
    if (event.pointerType === 'touch') return;
    const b = event.target.closest?.(BAR);
    if (!b || b.contains(event.relatedTarget)) return;
    if (held === 'closed') held = null;
    if (held !== 'open' && !b.querySelector(':focus-visible')) setOpen(false);
  });

  doc.addEventListener('focusin', (event) => {
    const b = event.target.closest?.(BAR);
    if (b && event.target.matches(':focus-visible') && !b.classList.contains('is-expanded')) setOpen(true);
  });

  doc.addEventListener('focusout', (event) => {
    const b = event.target.closest?.(BAR);
    if (b && !b.contains(event.relatedTarget) && held !== 'open' && !isHovered(b)) setOpen(false);
  });

  doc.addEventListener('keydown', (event) => {
    const b = event.key === 'Escape' ? bar() : null;
    if (!b || !b.classList.contains('is-expanded')) return;
    held = isHovered(b) ? 'closed' : null;
    setOpen(false);
    if (b.contains(event.target)) {
      (event.target.closest('.index-bar__menu')?.querySelector('.index-bar__label') || b.querySelector('.index-bar__label'))?.focus();
    }
  });

  addEventListener('resize', updateGap);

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
      const gap = now.style.getPropertyValue('--index-gap');
      if (gap) fresh.style.setProperty('--index-gap', gap);
      now.replaceWith(fresh);
    }
    doc.querySelectorAll(REGION).forEach((region) => {
      const replacement = next.querySelector(`[data-work-region="${region.dataset.workRegion}"]`);
      if (replacement) region.replaceWith(replacement);
    });
    if (next.title) doc.title = next.title;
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
      updateGap();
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
      setOpen(!open);
      return;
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

    // Choosing a view closes the lists (Figma); other choices keep them as they are
    if (link.hasAttribute('data-work-view') || link.closest('.work-view-switch')) {
      held = null;
      setOpen(false);
    }
    const inBar = link.closest(BAR);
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
    const offset = 60 * u;
    const w = thumb.offsetWidth;
    const h = thumb.offsetHeight;
    // Right of the cursor; near the right edge, on its left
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
