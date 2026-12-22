import { scrollToY, reducedMotion } from '../utils/motion.js';

/**
 * Links to one item of an Accordion: /practice/#united-in-curiosity (the homepage's panels: "Panel link").
 *
 * Every item carries its title as an address part (data-item, app/blocks.php). It isn't an id on purpose: the browser
 * would jump there at once. Here the page opens at its top, scrolls down to the Accordion with the Figma "Scroll to"
 * easing, and then opens the item. The whole Accordion stays in view when it fits; otherwise the item does.
 */
const SCROLL_TIME = 1400;
const START = 350;      // ms: the page is seen before it moves
const wait = (ms) => new Promise((resolve) => { setTimeout(resolve, ms); });

function find(hash) {
  let name = hash.slice(1);
  try { name = decodeURIComponent(name); } catch { /* as it is */ }
  return name ? [...document.querySelectorAll('.wp-block-accordion-item[data-item]')].find((item) => item.dataset.item === name) : null;
}

/** Where to scroll so the Accordion (or at least the item, opened) sits under the chapter bar. */
function destination(item) {
  const accordion = item.closest('.wp-block-accordion');
  const bar = item.closest('.chapter')?.querySelector('.chapter-bar');
  const admin = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--wp-admin--admin-bar--height')) || 0;
  const above = admin + (bar?.offsetHeight ?? 0) + innerWidth * (innerWidth > 820 ? 60 / 1920 : 0.05);
  const y = (el) => el.getBoundingClientRect().top + scrollY - above;
  // Its place once the item is open: the items before it are closed by then (Auto-close)
  const row = item.querySelector('.wp-block-accordion-heading').offsetHeight;
  const index = [...accordion.children].indexOf(item);
  const itemTop = y(accordion) + row * index;
  const itemBottom = itemTop + row + (item.querySelector('.wp-block-accordion-panel')?.scrollHeight ?? 0);
  const room = innerHeight - above - 24;
  return Math.max(0, Math.min(itemTop, Math.max(y(accordion), itemBottom - room)));
}

/** WordPress's own script opens the item (one click); it may still be loading, so try until it answers. */
async function openItem(item) {
  const toggle = item.querySelector('.wp-block-accordion-heading__toggle');
  if (!toggle) return;
  for (let i = 0; i < 25 && toggle.getAttribute('aria-expanded') !== 'true'; i++) {
    toggle.click();
    await wait(160);
  }
  // The keyboard and screen readers go on from here (the item, not its button: no focus ring after a mouse click)
  item.tabIndex = -1;
  item.focus({ preventScroll: true });
}

async function go(item) {
  const y = destination(item);
  const far = Math.abs(y - scrollY) > 2 && !reducedMotion();
  scrollToY(y, SCROLL_TIME);
  if (far) await wait(SCROLL_TIME + 50);
  openItem(item);
}

export function initAccordionLink() {
  addEventListener('hashchange', () => { const item = find(location.hash); if (item) go(item); });

  const item = find(location.hash);
  if (!item) return;
  // Back or reload: the browser puts the page where it was
  if (performance.getEntriesByType('navigation')[0]?.type !== 'navigate') { openItem(item); return; }
  const start = () => setTimeout(() => go(item), START);
  if (document.readyState === 'complete') start();
  else addEventListener('load', start, { once: true });
}
