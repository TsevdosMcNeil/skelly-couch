/**
 * The fixed menu icon and S+C mark are white over dark sections and black over light ones.
 * Sections say what they are with data-surface="dark|light"; the innermost one under each of them wins.
 * Two values, because a page can be dark on one side and light on the other: data-over (icon), data-mark-over (mark).
 */
export function initHeaderSurface(header) {
  if (!header) return null;
  const btn = header.querySelector('.menu-btn');
  const mark = header.querySelector('.logo');
  let queued = false;

  /** The surface under an element's place in the header (its layout box: the mark may be slid out of view). */
  function under(el) {
    const { left, top } = header.getBoundingClientRect();
    const x = left + el.offsetLeft + el.offsetWidth / 2, y = top + el.offsetTop + el.offsetHeight / 2;
    // elementsFromPoint ignores the header itself (pointer-events: none on the header, but not on its children)
    const found = document.elementsFromPoint(x, y).find((e) => !header.contains(e) && e.closest('[data-surface]'));
    if (!found) return 'light';
    // A chapter bar turns plaster while it is open or hovered, also in a dark chapter
    const bar = found.closest('[data-chapter-nav]');
    if (bar?.matches('.is-open') || bar?.querySelector('.chapter-bar__row:hover')) return 'light';
    return found.closest('[data-surface]').dataset.surface;
  }

  function update() {
    queued = false;
    header.dataset.over = under(btn);
    if (mark) header.dataset.markOver = under(mark);
  }

  const queue = () => { if (!queued) { queued = true; requestAnimationFrame(update); } };
  addEventListener('scroll', queue, { passive: true });
  addEventListener('resize', queue);
  ['pointerover', 'click', 'keyup'].forEach((type) => document.addEventListener(type, queue, { passive: true }));
  update();
  return { update };
}
