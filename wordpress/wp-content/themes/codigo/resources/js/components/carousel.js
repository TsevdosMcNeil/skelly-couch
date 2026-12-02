import { reducedMotion } from '../utils/motion.js';

/**
 * Carousel: a row of slides that scrolls sideways (first used on the homepage prototype's News section).
 *
 * - Trackpad and touch scroll it natively; CSS scroll snapping stops on a slide.
 * - Mouse: drag it. On release it snaps to the nearest slide. A drag never counts as a click, so it doesn't
 *   open an aperture, a comment or a link by mistake.
 * - Keyboard: the row is focusable; ← → move one slide.
 *
 * Used on the Gallery block's "Carousel" style (`.wp-block-gallery.is-style-carousel`). Slides = its Image blocks.
 * Works on any element whose children are the slides.
 */
const SLIDE = ':scope > :is(figure.wp-block-image, .wp-block-image, li, article)';

export function initCarousel(track) {
  const slides = () => [...track.querySelectorAll(SLIDE)];
  if (!slides().length) return null;

  // The gallery's own caption would become a slide: show it under the row instead
  const caption = track.querySelector(':scope > .blocks-gallery-caption');
  if (caption) {
    caption.classList.add('carousel__caption');
    track.after(caption);
  }

  track.classList.add('is-carousel');
  track.tabIndex = 0;
  track.setAttribute('role', 'region');
  track.setAttribute('aria-roledescription', 'carousel');
  if (!track.hasAttribute('aria-label')) track.setAttribute('aria-label', caption?.textContent.trim() || 'Images');

  const start = () => slides()[0].offsetLeft;
  const positions = () => slides().map((s) => s.offsetLeft - start());
  const nearest = (x) => positions().reduce((best, p) => (Math.abs(p - x) < Math.abs(best - x) ? p : best), 0);
  const go = (left) => track.scrollTo({ left, behavior: reducedMotion() ? 'auto' : 'smooth' });

  // Mouse drag
  let drag = null;
  let suppressClick = false;
  track.addEventListener('dragstart', (e) => e.preventDefault());   // no ghost image / link dragging
  track.addEventListener('pointerdown', (e) => {
    if (e.pointerType !== 'mouse' || e.button !== 0) return;
    drag = { x: e.clientX, left: track.scrollLeft, moved: false };
  });
  window.addEventListener('pointermove', (e) => {
    if (!drag) return;
    const dx = e.clientX - drag.x;
    if (!drag.moved && Math.abs(dx) > 4) {
      drag.moved = true;
      track.classList.add('is-dragging');
    }
    if (drag.moved) track.scrollLeft = drag.left - dx;
  });
  window.addEventListener('pointerup', () => {
    if (!drag) return;
    const { moved } = drag;
    drag = null;
    if (!moved) return;
    suppressClick = true;
    setTimeout(() => { suppressClick = false; }, 0);   // the click that ends this drag is swallowed below
    go(nearest(track.scrollLeft));
    setTimeout(() => track.classList.remove('is-dragging'), 450);   // then native snapping takes over again
  });
  // Capture phase: runs before the aperture / comments / links inside the slides
  track.addEventListener('click', (e) => {
    if (!suppressClick) return;
    e.preventDefault();
    e.stopPropagation();
  }, true);

  // Keyboard
  track.addEventListener('keydown', (e) => {
    if (e.target !== track || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) return;
    e.preventDefault();
    const list = positions();
    const here = list.indexOf(nearest(track.scrollLeft));
    const next = Math.max(0, Math.min(list.length - 1, here + (e.key === 'ArrowRight' ? 1 : -1)));
    go(list[next]);
  });

  return { go };
}
