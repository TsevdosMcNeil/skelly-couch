/**
 * Menu bar: wipes down; its own menu icon collapses into one bar (and expands again on close). Esc closes.
 *
 * Menu logo animation (pcss/layout/menu.pcss): while the menu is open, and until it has finished closing, <html> gets
 * .nav-layer, which raises the fixed S+C mark above the bar so its + and C can slide into the wordmark. When the mark
 * is hidden (scrolled away: components/header-mark.js; or under a block that covers the header: data-covers-header,
 * e.g. the homepage hero), <html> also gets .nav-from-top and the mark is wiped in with the bar instead of appearing in one go.
 *
 * Every [data-menu-toggle] on the page opens it: the header's menu icon and the one printed on the homepage hero.
 *
 * Search (components/search.js) lives in the bar. While it is open the menu icon and Esc close the search, not the
 * menu; when the menu closes, the bar sends "menu:close" so the search closes with it. On /?s=… the bar is already
 * open (body.nav-open from the server).
 */
const CLOSE_TIME = 700;   // the longest closing transition (the logo animation, .7s)

export function initMenu(root = document) {
  const navBar = root.getElementById ? root.getElementById('navBar') : root.querySelector('#navBar');
  if (!navBar) return null;
  const html = document.documentElement;
  const navBurger = navBar.querySelector('.burger');
  const closeBtn = navBar.querySelector('[data-menu-close]');
  const toggles = [...root.querySelectorAll('[data-menu-toggle]')];
  const mark = document.querySelector('[data-site-header] .logo');
  let isOpen = document.body.classList.contains('nav-open');
  let timer;
  navBurger.classList.toggle('is-collapsed', isOpen);

  /** Is the fixed mark currently hidden: scrolled away, or under a block that covers the header? */
  const markIsHidden = () => {
    if (!mark) return false;
    if (html.classList.contains('is-mark-up')) return true;
    const m = mark.getBoundingClientRect();
    return [...document.querySelectorAll('[data-covers-header]')].some((el) => {
      const r = el.getBoundingClientRect();
      return r.top <= m.top && r.bottom > m.bottom;
    });
  };

  function set(open) {
    if (open === isOpen) return;
    isOpen = open;
    clearTimeout(timer);
    if (open) {
      html.classList.toggle('nav-from-top', markIsHidden());
      html.classList.add('nav-layer');
      void html.offsetWidth;   // apply the start state before the transitions run
    } else {
      timer = setTimeout(() => {
        html.classList.add('is-mark-still');   // a scrolled-away mark goes back up unseen, not sliding
        html.classList.remove('nav-layer', 'nav-from-top');
        void html.offsetWidth;
        html.classList.remove('is-mark-still');
      }, CLOSE_TIME);
    }
    document.body.classList.toggle('nav-open', open);
    navBurger.classList.toggle('is-collapsed', open);
    toggles.forEach((t) => t.setAttribute('aria-expanded', String(open)));
    if (open) closeBtn.focus({ preventScroll: true });
    else navBar.dispatchEvent(new CustomEvent('menu:close'));
  }

  toggles.forEach((t) => t.addEventListener('click', () => set(true)));
  closeBtn.addEventListener('click', () => { if (!navBar.classList.contains('is-searching')) set(false); });
  navBar.querySelectorAll('.nav-bar__menu a').forEach((a) => a.addEventListener('click', () => set(false)));
  addEventListener('keydown', (e) => { if (e.key === 'Escape' && isOpen) set(false); });

  return { open: () => set(true), close: () => set(false) };
}
