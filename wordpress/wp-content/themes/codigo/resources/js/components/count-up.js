import { reducedMotion } from '../utils/motion.js';

/**
 * "Count up" style (Paragraph / Heading): every number in the text counts up from 0 to its value the first time
 * the block scrolls into view (Figma: Impact). Prefixes and suffixes stay ("21%", "£3.5m", "+14", "1,200").
 *
 * - Keeps the number's format: decimals ("3.5") and thousands separators ("1,200").
 * - No layout jump: the block keeps its final width while counting, so a label beside it doesn't move.
 *   (Proportional figures, as in the Figma: tabular-nums would switch Chromatic Pro to different digit shapes.)
 * - Several counters appearing together start one after another (STAGGER).
 * - Screen readers get the final text (aria-label); with reduced motion, or without JS, the final value shows.
 */
const DURATION = 1600;
const STAGGER = 150;
const NUMBER = /\d{1,3}(?:,\d{3})+(?:\.\d+)?|\d+(?:\.\d+)?/g;
const ease = (t) => 1 - (1 - t) ** 4;   // ease-out: fast at first, settling on the value

export function initCountUps(elements) {
  const counters = [...elements].map(prepare).filter(Boolean);
  if (!counters.length || reducedMotion() || !('IntersectionObserver' in window)) return;

  counters.forEach((c) => c.show(0));

  const io = new IntersectionObserver((entries) => {
    entries.filter((e) => e.isIntersecting)
      .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)
      .forEach((e, i) => {
        io.unobserve(e.target);
        const c = counters.find((x) => x.el === e.target);
        setTimeout(() => c.play(), i * STAGGER);
      });
  }, { threshold: 0.6 });

  counters.forEach((c) => io.observe(c.el));
}

/** Wraps each number of an element in a span that can count. */
function prepare(el) {
  const spans = [];
  const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
  const nodes = [];
  while (walker.nextNode()) nodes.push(walker.currentNode);

  nodes.forEach((node) => {
    const text = node.nodeValue;
    if (!NUMBER.test(text)) return;
    NUMBER.lastIndex = 0;
    const frag = document.createDocumentFragment();
    let last = 0;
    text.replace(NUMBER, (match, offset) => {
      frag.append(text.slice(last, offset));
      const span = document.createElement('span');
      span.className = 'count-up__number';
      span.textContent = match;
      span.dataset.to = match;
      frag.append(span);
      spans.push(span);
      last = offset + match.length;
      return match;
    });
    frag.append(text.slice(last));
    node.replaceWith(frag);
  });
  if (!spans.length) return null;

  el.setAttribute('aria-label', el.textContent.trim());
  spans.forEach((s) => s.setAttribute('aria-hidden', 'true'));
  // Keep the final width while counting, so a label beside it (Stat row) doesn't move
  el.style.minWidth = `${el.getBoundingClientRect().width}px`;

  const parse = (s) => {
    const to = s.dataset.to;
    return { value: Number(to.replace(/,/g, '')), decimals: (to.split('.')[1] || '').length, commas: to.includes(',') };
  };
  const format = ({ decimals, commas }, v) => {
    const fixed = v.toFixed(decimals);
    return commas ? Number(fixed).toLocaleString('en-GB', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) : fixed;
  };
  const nums = spans.map((s) => ({ s, ...parse(s) }));

  return {
    el,
    show(t) { nums.forEach((n) => { n.s.textContent = format(n, n.value * t); }); },
    play() {
      const start = performance.now();
      const frame = (now) => {
        const t = Math.min(1, (now - start) / DURATION);
        this.show(ease(t));
        if (t < 1) requestAnimationFrame(frame);
        else nums.forEach((n) => { n.s.textContent = n.s.dataset.to; });   // exact final text
      };
      requestAnimationFrame(frame);
    },
  };
}
