import { reducedMotion } from '../utils/motion.js';

/**
 * News page without page reloads (app/news.php): the Filter's categories and the grid's page numbers are ordinary
 * links (they work without JavaScript too). Here they are followed in the background: the page at the new address
 * is fetched, and its featured rows, grid and filter replace the ones on screen; the address bar changes, so the
 * address can be shared and Back / Forward work. The server renders the same HTML either way, so the cards have one
 * template only.
 *
 * - Filter: "Filter" opens the list on touch screens (hover does it with a mouse); once a category is chosen the list
 *   stays open (server: .has-active; here: .is-open while it is in use).
 * - Page numbers: the grid scrolls into view.
 * - A failed request falls back to a normal page load.
 */
const FEATURED = '[data-news-region="featured"]';
const GRID = '[data-news-region="grid"]';
const FILTER = '[data-news-filter]';

export function initNewsList(doc = document) {
  if (!doc.querySelector(`${FILTER}, ${GRID}`)) return null;

  let controller = null;
  const samePage = (url) => url.origin === location.origin && url.pathname === location.pathname;

  function swap(next) {
    [FEATURED, GRID, FILTER].forEach((selector) => {
      const now = doc.querySelector(selector);
      const fresh = next.querySelector(selector);
      if (!now || !fresh) return;
      if (selector === FILTER && (now.matches(':hover, :focus-within') || now.classList.contains('is-open'))) {
        fresh.classList.add('is-open');
        fresh.querySelector('.news-filter__toggle')?.setAttribute('aria-expanded', 'true');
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

    // "Filter" on touch screens
    const toggle = event.target.closest(`${FILTER} .news-filter__toggle`);
    if (toggle) {
      const filter = toggle.closest(FILTER);
      const open = !filter.classList.contains('is-open');
      filter.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', String(open || filter.classList.contains('has-active')));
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

  addEventListener('popstate', () => go(location.href, { push: false }));
  history.replaceState({ news: true }, '', location.href);

  return { go };
}
