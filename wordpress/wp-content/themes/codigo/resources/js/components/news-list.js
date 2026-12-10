import { reducedMotion } from '../utils/motion.js';

/**
 * News page without page reloads (app/news.php): the Filter's categories and the grid's page numbers are ordinary
 * links (they work without JavaScript too). Here they are followed in the background: the page at the new address
 * is fetched, and its featured rows, grid and filter replace the ones on screen; the address bar changes, so the
 * address can be shared and Back / Forward work. The server renders the same HTML either way, so the cards have one
 * template only.
 *
 * - Filter (George): the list shows on hover and stays visible once a category is chosen (server: .has-active).
 *   Pablo: clicking "Filter" holds it open (.is-open) or hides it (.is-closed), so it can be hidden with categories
 *   chosen, and opened on touch screens. The click looks at whether the list is held open, never at the hover (the
 *   hover shows it just before every click). Hidden with no category chosen, hovering shows it again once the
 *   pointer has left; hidden with categories chosen, it stays hidden until "Filter" is clicked again.
 * - Page numbers: the grid scrolls into view.
 * - A failed request falls back to a normal page load.
 */
const FEATURED = '[data-news-region="featured"]';
const GRID = '[data-news-region="grid"]';
const FILTER = '[data-news-filter]';

export function initNewsList(doc = document) {
  if (!doc.querySelector(`${FILTER}, ${GRID}`)) return null;

  let controller = null;
  // The Filter's list is held open (hover aside): opened with "Filter", or a category is chosen, and not hidden
  const isHeld = (filter) => !filter.classList.contains('is-closed')
    && (filter.classList.contains('is-open') || filter.classList.contains('has-active'));
  const samePage = (url) => url.origin === location.origin && url.pathname === location.pathname;

  function swap(next) {
    [FEATURED, GRID, FILTER].forEach((selector) => {
      const now = doc.querySelector(selector);
      const fresh = next.querySelector(selector);
      if (!now || !fresh) return;
      if (selector === FILTER) {
        // Keep the list as it was: held open (also after removing the last chosen category), or hidden
        const held = isHeld(now);
        fresh.classList.toggle('is-open', held);
        fresh.classList.toggle('is-closed', now.classList.contains('is-closed'));
        fresh.querySelector('.news-filter__toggle')?.setAttribute('aria-expanded', String(held));
      }
      now.replaceWith(fresh);
    });
    if (next.title) doc.title = next.title;
  }

  async function go(href, { push = true, scrollTo = null, focus = null } = {}) {
    controller?.abort();
    controller = new AbortController();
    doc.documentElement.classList.add('is-news-loading');
    try {
      const response = await fetch(href, { signal: controller.signal, credentials: 'same-origin' });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const next = new DOMParser().parseFromString(await response.text(), 'text/html');
      swap(next);
      if (push) history.pushState({ news: true }, '', href);
      if (scrollTo) doc.querySelector(scrollTo)?.scrollIntoView({ behavior: reducedMotion() ? 'auto' : 'smooth', block: 'start' });
      if (focus) doc.querySelector(focus)?.focus({ preventScroll: true });
    } catch (error) {
      if (error.name !== 'AbortError') location.assign(href);
    } finally {
      doc.documentElement.classList.remove('is-news-loading');
    }
  }

  doc.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    // "Filter": show or hide the list
    const toggle = event.target.closest(`${FILTER} .news-filter__toggle`);
    if (toggle) {
      const filter = toggle.closest(FILTER);
      const held = isHeld(filter);
      filter.classList.toggle('is-closed', held);
      filter.classList.toggle('is-open', !held);
      toggle.setAttribute('aria-expanded', String(!held));
      return;
    }

    const link = event.target.closest('a[href]');
    if (!link) return;
    const url = new URL(link.href, location.href);
    if (!samePage(url)) return;   // e.g. a Filter on another page: a normal visit to the News page

    if (link.closest(FILTER)) {
      event.preventDefault();
      const slug = link.closest('li')?.className.match(/cat-item-(\d+)/)?.[1];
      go(url.href, { focus: slug ? `${FILTER} .cat-item-${slug} a` : null });
    } else if (link.closest(`${GRID} .wp-block-query-pagination`)) {
      event.preventDefault();
      go(url.href, { scrollTo: GRID });
    }
  });

  // Hidden with no category chosen: hovering shows the list again once the pointer has left the Filter
  doc.addEventListener('pointerout', (event) => {
    const filter = event.target.closest?.(FILTER);
    if (filter && !filter.contains(event.relatedTarget) && !filter.classList.contains('has-active')) {
      filter.classList.remove('is-closed');
    }
  });

  addEventListener('popstate', () => go(location.href, { push: false }));
  history.replaceState({ news: true }, '', location.href);

  return { go };
}
