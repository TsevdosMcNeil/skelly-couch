import { reducedMotion } from '../utils/motion.js';

/**
 * Statements: the panels' phrases (George: explainer video, Figma 4068-7255, measured frame by frame; styles in
 * pcss/blocks/statements.pcss).
 *
 * - A phrase fades in while it moves up one line, as soon as it comes into view at the bottom of the window (.is-in).
 *   It runs on its own time, not with the scroll: it finishes even if the scrolling stops.
 * - It then rides up with its image and pins under the opening line, as before (CSS sticky).
 * - When the next image is a third of the way up, the phrase fades out where it is (.is-out).
 * Scrolling back plays both the other way round. The last phrase never fades out: the next section covers it.
 * Without JavaScript, or with reduced motion, the phrases just stay visible.
 */
const NEXT = 0.66;   // the next panel's top, as a part of the window's height, when a phrase fades out

export function initStatements(group) {
  const panels = [...group.querySelectorAll('.wp-block-cover.is-style-panel')];
  if (!panels.length || reducedMotion()) return null;
  const phrases = panels.map((panel) => panel.querySelector('.wp-block-cover__inner-container > :is(h1, h2, h3, h4)'));
  let queued = false;

  function update() {
    queued = false;
    const H = innerHeight;
    const tops = panels.map((panel) => panel.getBoundingClientRect().top);
    panels.forEach((panel, i) => {
      if (!phrases[i]) return;
      const style = getComputedStyle(phrases[i]);
      const line = parseFloat(style.lineHeight);
      // Its first line, one line lower than its place, is a bit more than half in the window
      const enters = tops[i] + parseFloat(style.paddingTop) + line * 1.6;
      panel.classList.toggle('is-in', enters <= H);
      panel.classList.toggle('is-out', i < panels.length - 1 && tops[i + 1] <= H * NEXT);
    });
  }
  const queue = () => { if (!queued) { queued = true; requestAnimationFrame(update); } };
  addEventListener('scroll', queue, { passive: true });
  addEventListener('resize', queue);

  // The start state, with no animation (the page may open half way down)
  group.classList.add('is-animated', 'is-still');
  update();
  void group.offsetWidth;
  group.classList.remove('is-still');

  return { update };
}
