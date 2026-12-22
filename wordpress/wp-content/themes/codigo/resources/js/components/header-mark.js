/**
 * The fixed S+C mark (George: "Menu Visual" video, Figma 2426-6971): hidden while scrolling down, it drops down from
 * the top when scrolling up, and the chapter bar under it grows to hold it (pcss/blocks/chapter.pcss). At the top of
 * the page it always shows. The homepage keeps its mark in place (data-mark-fixed, sections/header).
 *
 * <html> gets .is-mark-up while it is hidden (pcss/layout/header.pcss); the chapter bar that is at the top of the
 * window gets .is-stuck, so only that one grows. While the menu is open nothing changes: the mark is part of the
 * menu's logo then (components/menu.js).
 */
const TOP = 4;     // px from the top of the page that count as "at the top"
const DOWN = 6;    // px down before it hides
const UP = 12;     // px up before it shows: small corrections of the hand don't call it

export function initHeaderMark(header) {
  const mark = header?.querySelector('.logo');
  if (!mark || header.hasAttribute('data-mark-fixed')) return null;
  const html = document.documentElement;
  const bars = [...document.querySelectorAll('[data-chapter-nav]')];
  let last = 0;     // the previous scroll position
  let turn = 0;     // where the scroll last changed direction
  let queued = false;

  // Inside the page's limits: browsers that bounce at the ends would read as a change of direction
  const position = () => Math.max(0, Math.min(scrollY, html.scrollHeight - innerHeight));

  function update() {
    queued = false;
    const top = header.getBoundingClientRect().top + 1;
    bars.forEach((bar) => bar.classList.toggle('is-stuck', bar.getBoundingClientRect().top <= top));

    const y = position();
    if (!document.body.classList.contains('nav-open')) {
      if ((y > last && turn > last) || (y < last && turn < last)) turn = last;
      if (y <= TOP) html.classList.remove('is-mark-up');
      else if (y - turn > DOWN) html.classList.add('is-mark-up');
      else if (turn - y > UP) html.classList.remove('is-mark-up');
    } else turn = y;
    last = y;
  }

  const queue = () => { if (!queued) { queued = true; requestAnimationFrame(update); } };
  addEventListener('scroll', queue, { passive: true });
  addEventListener('resize', queue);

  // A page opened further down (a link to a chapter, a reload) starts without it, with no animation
  last = turn = position();
  html.classList.add('is-mark-still');
  html.classList.toggle('is-mark-up', last > TOP);
  update();
  void mark.offsetWidth;
  html.classList.remove('is-mark-still');

  return { update };
}
