import { fetchPage } from '../utils/fetch-page.js';

/**
 * Search in the menu bar (app/search.php, sections/header, pcss/layout/search.pcss).
 *
 * - The search icon opens the search line, ready to type. Results come while typing: from 3 letters, .4s after the
 *   last one, or at once with Enter (any length). They are the results of /?s=<words>, fetched and put in the bar;
 *   a failed request falls back to that page.
 * - "Clear" empties the line and its results and stays in the search. The × and the menu icon (a chevron here) close
 *   the search and leave the menu. Esc goes one step back: clear, close the search, then close the menu (menu.js).
 * - Hovering or focusing a result shows its image (data-image).
 * - Coming back to the page from a result opens the search again: the words are kept in the page's history entry.
 * - On /?s=… itself (data-search-page) there is no page behind the bar: closing goes to the homepage.
 */
const MIN_LETTERS = 3;
const PAUSE = 400;
const EDGE_TIME = 600;   // the bar's moving edge (.55s): the old results leave with it

export function initSearch(navBar, menu) {
  const root = navBar?.querySelector('[data-search]');
  if (!root) return null;

  const form = root.querySelector('form');
  const input = root.querySelector('input');
  const status = root.querySelector('[data-search-status]');
  const icon = navBar.querySelector('.nav-search');
  const menuIcon = navBar.querySelector('[data-menu-close]');
  const isPage = !!document.querySelector('[data-search-page]');
  const behind = document.querySelectorAll('#main, #app > footer');
  let controller = null;
  let typing;
  let leaving;
  let shown = root.querySelector('[data-search-results]')?.dataset.query ?? '';   // the words of the results on screen

  const has = (name) => navBar.classList.contains(name);
  const words = () => input.value.trim();

  /** Keeps the words in this page's history entry (null = none). */
  function remember(query) {
    const { search, ...state } = history.state ?? {};
    if (query === null && search === undefined) return;
    history.replaceState(query === null ? state : { ...state, search: query }, '');
  }

  /** The bar fills the screen: the page behind neither scrolls nor takes the focus. */
  function fill(on) {
    navBar.classList.toggle('has-results', on);
    document.documentElement.classList.toggle('is-search-full', on);
    behind.forEach((el) => { el.inert = on; });
  }

  function stop() {
    clearTimeout(typing);
    controller?.abort();
  }

  /** Takes the results away, once the edge has passed over them. */
  function hideResults() {
    stop();
    shown = '';
    status.textContent = '';
    if (!has('has-results')) return;
    fill(false);
    remember(null);
    clearTimeout(leaving);
    leaving = setTimeout(() => root.querySelector('[data-search-results]')?.remove(), EDGE_TIME);
  }

  function showResults(results, query) {
    clearTimeout(leaving);
    root.querySelector('[data-search-results]')?.remove();
    root.append(results);
    void results.offsetWidth;   // so the first results fade in with the edge
    shown = query;
    fill(true);
    status.textContent = results.querySelector('[data-search-count]')?.textContent ?? '';
    remember(query);
  }

  async function search() {
    const query = words();
    stop();
    if (!query || query === shown) return;
    const url = new URL(form.action);
    url.searchParams.set('s', query);
    const request = controller = new AbortController();
    try {
      const results = (await fetchPage(url.href, request.signal)).querySelector('[data-search-results]');
      if (request.signal.aborted) return;
      if (!results) throw new Error('No results in the page');
      showResults(document.adoptNode(results), query);
    } catch (error) {
      if (error.name !== 'AbortError') location.assign(url.href);
    }
  }

  function setText(value) {
    input.value = value;
    navBar.classList.toggle('has-text', value !== '');
  }

  function toggle(on) {
    navBar.classList.toggle('is-searching', on);
    menuIcon.querySelector('[data-label-menu]').hidden = on;
    menuIcon.querySelector('[data-label-search]').hidden = !on;
  }

  function open() {
    toggle(true);
    input.focus({ preventScroll: true });
  }

  function clear() {
    setText('');
    hideResults();
    input.focus({ preventScroll: true });
  }

  function close({ focus = true } = {}) {
    if (!has('is-searching')) return;
    if (isPage) {
      location.assign(navBar.querySelector('.logo').href);
      return;
    }
    hideResults();
    setText('');
    toggle(false);
    if (focus) icon.focus({ preventScroll: true });
  }

  icon.addEventListener('click', (e) => {
    if (e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    open();
  });
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if (words()) search();
    else input.focus({ preventScroll: true });
  });
  input.addEventListener('input', () => {
    navBar.classList.toggle('has-text', input.value !== '');
    stop();
    if (words().length < MIN_LETTERS) hideResults();
    else typing = setTimeout(search, PAUSE);
  });
  root.querySelector('[data-search-close]').addEventListener('click', () => close());
  menuIcon.addEventListener('click', () => close());
  navBar.addEventListener('menu:close', () => { if (!isPage) close({ focus: false }); });   // on /?s=… a menu link is loading
  // Before the menu's own Esc (menu.js listens on the window)
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape' || e.isComposing || !has('is-searching')) return;
    e.preventDefault();
    e.stopPropagation();
    if (input.value) clear();
    else close();
  });

  root.addEventListener('click', (e) => {
    if (e.metaKey || e.ctrlKey || e.shiftKey) return;
    if (e.target.closest('[data-search-clear]')) {
      e.preventDefault();
      clear();
      return;
    }
    // A chapter of the page being read: nothing loads, so close the bar and let the browser go to it
    const link = e.target.closest('.search__link');
    if (link?.hash && link.origin === location.origin && link.pathname === location.pathname && link.search === location.search) menu?.close();
  });

  /** The image of the result under the pointer or the focus (none: the last one fades out). */
  function showImage(link) {
    const box = root.querySelector('[data-search-images]');
    if (!box) return;
    const src = link?.dataset.image;
    let image = src && [...box.children].find((img) => img.dataset.src === src);
    if (src && !image) {
      image = new Image();
      image.alt = '';
      image.dataset.src = src;
      image.src = src;
      box.append(image);
      void image.offsetWidth;
    }
    [...box.children].forEach((img) => img.classList.toggle('is-shown', img === image));
  }
  const onLink = (e) => showImage(e.target.closest?.('.search__link'));
  root.addEventListener('pointerover', onLink);
  root.addEventListener('pointerleave', () => showImage(null));
  root.addEventListener('focusin', onLink);

  // Arrivals: /?s=…, or back from a result
  if (isPage) {
    toggle(true);
    fill(has('has-results'));
    if (!input.value) input.focus({ preventScroll: true });
  } else if (typeof history.state?.search === 'string' && menu) {
    menu.open();
    setText(history.state.search);
    toggle(true);
    search();
  }

  return { open, clear, close };
}
