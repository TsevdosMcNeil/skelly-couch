/**
 * Map (Image block; app/site-map.php, pcss/blocks/site-map.pcss; Figma "Brighton MAP V2" and siteMap.mov).
 *
 * - Hovering a building (or tabbing to its "+") fades the others and shows its "+".
 * - A click / tap / Enter opens its panel: it grows out of the "+" while the "+" turns and the map slides (sideways,
 *   up or down) to make room, as far as the picture goes. Another building switches to its panel; × and Esc close.
 * - Place: the "+" sits at a corner of the building ("“+” corner"; Automatic = top right, or top left when the panel
 *   has no room on the right). The panel opens to that side, downwards or upwards from the "+": the
 *   one that needs the map to slide less (0.13.2). If the picture has no room for that slide, the panel is moved just
 *   enough and stands clear of the "+".
 * - Phones: the panel opens under the map, full width; the map doesn't slide.
 */
const PHONE = window.matchMedia('(max-width: 820px)');
// px at 1920
const OUT = { x: 4, y: 30 };   // the "+" centre, from the building's corner
const STROKE = 6.24 / 24.11;   // the "+" bars, part of its size
const MARGIN = 126;            // between the open panel and the map's edge, when the map can slide that far
const CLEAR = 6;               // between the "+" and a panel that couldn't start at it
const EDGE = 20;               // between the panel and the map's top / bottom edge, once the map has to slide

const clamp = (value, min, max) => Math.min(Math.max(value, min), Math.max(min, max));

export function initSiteMap(root) {
  const frame = root.querySelector('.site-map__window');
  const layer = root.querySelector('.site-map__layer');
  const by = (selector) => new Map([...root.querySelectorAll(selector)].map((el) => [el.dataset.building, el]));
  const shapes = by('.site-map__building');
  const pluses = by('.site-map__plus');
  const panels = by('.site-map__panel');
  if (!frame || !layer || !shapes.size) return null;

  let current = null;    // the open building
  let hovered = null;
  let leaving = 0;
  const pans = new Map();

  const show = () => {
    const active = [current, hovered].filter((id) => id !== null);
    root.classList.toggle('is-dimmed', active.length > 0);
    [shapes, pluses].forEach((list) => list.forEach((el, id) => {
      el.classList.toggle('is-current', active.includes(id));
      el.classList.toggle('is-open', id === current);
    }));
  };
  // The "+" is outside its building: a moment to get from one to the other
  const hover = (id) => { clearTimeout(leaving); hovered = id; show(); };
  const leave = () => { clearTimeout(leaving); leaving = setTimeout(() => { hovered = null; show(); }, 80); };

  /** Where a building's "+" and panel go, for one corner. */
  const measure = (id, corner, u) => {
    const right = corner.endsWith('right');
    const W = frame.clientWidth, H = frame.clientHeight;
    const LW = layer.offsetWidth, L0 = layer.offsetLeft, T0 = layer.offsetTop;
    const k = LW / shapes.get(id).ownerSVGElement.viewBox.baseVal.width;
    const box = shapes.get(id).getBBox();
    const plus = pluses.get(id).offsetWidth;
    const out = PHONE.matches ? { x: 2, y: plus / 2 + 4 } : { x: OUT.x * u, y: OUT.y * u };
    const above = corner.startsWith('top');
    const x = clamp((right ? box.x + box.width : box.x) * k + (right ? out.x : -out.x), plus / 2 - L0, W - L0 - plus / 2);
    const y = clamp((above ? box.y : box.y + box.height) * k + (above ? -out.y : out.y), plus / 2 - T0, H - T0 - plus / 2);

    const panel = panels.get(id);
    const P = panel.offsetWidth, PH = panel.offsetHeight;
    const nest = (plus * STROKE) / 2;
    // up or down: how far the map would slide for each, and whether the picture allows it
    const LH = layer.offsetHeight;
    const vertical = [{ top: y + nest, origin: 0 }, { top: y - nest - PH, origin: PH }].map((way) => {
      const from = T0 + way.top, to = H - from - PH;
      const wanted = to < 0 ? to - EDGE * u : from < 0 ? EDGE * u - from : 0;
      const panY = clamp(wanted, H - LH - T0, -T0);
      return { ...way, panY, off: Math.max(0, -(from + panY), from + panY + PH - H) };
    });
    const [down, up] = vertical;
    const fits = vertical.filter((way) => way.off < 1).sort((m, n) => Math.abs(m.panY) - Math.abs(n.panY));
    const way = fits[0] || (up.off < down.off ? up : down);
    let { top, origin } = way;
    const { panY } = way;
    let edge = nest;
    if (!fits.length) {
      top = clamp(top, EDGE * u - T0 - panY, H - EDGE * u - T0 - panY - PH);
      origin = clamp(y - top, 0, PH);
      edge = plus / 2 + CLEAR * u;
    }
    // slide the map until the panel has its margin, but never past the picture's edges
    const start = L0 + (right ? x + edge : x - edge - P);
    const wanted = right ? Math.min(0, W - MARGIN * u - P - start) : Math.max(0, MARGIN * u - start);
    const pan = clamp(wanted, W - LW - L0, -L0);
    const over = Math.max(0, start + pan + P - W, -(start + pan));

    return { x, y, top, origin, right, pan, panY, over, left: start - L0 + (right ? -1 : 1) * over };
  };

  /** Puts every "+" and panel in its place (also after a resize). */
  const place = () => {
    const u = window.innerWidth / 1920;
    panels.forEach((panel, id) => {
      const wasHidden = panel.hidden;
      panel.hidden = false;
      const wish = pluses.get(id).dataset.corner;
      let spot = measure(id, wish === 'auto' ? 'top-right' : wish, u);
      if (wish === 'auto' && spot.over > 0 && !PHONE.matches) {
        const other = measure(id, 'top-left', u);
        if (other.over < spot.over) spot = other;
      }
      pluses.get(id).style.left = `${spot.x}px`;
      pluses.get(id).style.top = `${spot.y}px`;
      panel.style.left = `${spot.left}px`;
      panel.style.top = `${spot.top}px`;
      const ox = spot.right ? 0 : 100, oy = panel.offsetHeight ? (spot.origin / panel.offsetHeight) * 100 : 0;
      panel.style.setProperty('--closed', `inset(${oy}% ${100 - ox}% ${100 - oy}% ${ox}%)`);
      pans.set(id, [spot.pan, spot.panY]);
      panel.hidden = wasHidden;
    });
    slide();
  };
  const slide = () => {
    const [x, y] = current === null || PHONE.matches ? [0, 0] : pans.get(current);
    root.style.setProperty('--pan', `${x}px`);
    root.style.setProperty('--pan-y', `${y}px`);
  };

  const close = (id, focus = false) => {
    const panel = panels.get(id);
    panel.classList.remove('is-open');
    pluses.get(id).classList.add('is-closing');   // turns back, then fades (CSS)
    pluses.get(id).setAttribute('aria-expanded', 'false');
    const done = (event) => {
      if (event && (event.target !== panel || event.propertyName !== 'clip-path')) return;
      panel.removeEventListener('transitionend', done);
      clearTimeout(timer);
      pluses.get(id).classList.remove('is-closing');
      if (!panel.classList.contains('is-open')) panel.hidden = true;
    };
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const timer = setTimeout(done, still ? 0 : 1100);   // in case no transition runs
    panel.addEventListener('transitionend', done);
    if (current === id) current = null;
    if (focus) pluses.get(id).focus({ preventScroll: true });
    show();
    slide();
  };

  const open = (id, focus = false) => {
    if (id === current || !panels.has(id)) return;
    if (current !== null) close(current);
    const panel = panels.get(id);
    panel.hidden = false;
    void panel.offsetWidth;   // start from the closed clip
    panel.classList.add('is-open');
    pluses.get(id).classList.remove('is-closing');
    pluses.get(id).setAttribute('aria-expanded', 'true');
    current = id;
    show();
    slide();
    if (focus) panel.querySelector('.site-map__close').focus({ preventScroll: true });
    if (PHONE.matches) panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  };

  pluses.forEach((plus, id) => {
    [shapes.get(id), plus].forEach((el) => {
      el.addEventListener('pointerenter', (event) => { if (event.pointerType === 'mouse') hover(id); });
      el.addEventListener('pointerleave', (event) => { if (event.pointerType === 'mouse') leave(); });
      el.addEventListener('click', (event) => open(id, el === plus && event.detail === 0));   // keyboard: focus moves to ×
    });
    plus.addEventListener('focus', () => { if (plus.matches(':focus-visible')) hover(id); });
    plus.addEventListener('blur', leave);
    panels.get(id).querySelector('.site-map__close').addEventListener('click', (event) => close(id, event.detail === 0));
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && current !== null) close(current, panels.get(current).contains(document.activeElement));
  });

  // The panels' photos load once the map is near the screen (hidden, they would only start when a panel opens)
  new IntersectionObserver((entries, observer) => {
    if (!entries.some((entry) => entry.isIntersecting)) return;
    root.querySelectorAll('.site-map__photo img').forEach((img) => { img.loading = 'eager'; });
    observer.disconnect();
  }, { rootMargin: '50%' }).observe(root);

  let width = 0;
  new ResizeObserver(() => {
    if (frame.clientWidth === width) return;
    width = frame.clientWidth;
    root.classList.add('is-instant');
    place();
    requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('is-instant')));
  }).observe(frame);
  document.fonts?.ready.then(place);   // the panels' height depends on the font

  return { open, close };
}
