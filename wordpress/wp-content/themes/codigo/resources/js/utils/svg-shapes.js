/*
 * Building shapes for the Map (Image block, editor/site-map.js): outlines as SVG path data, and reading them out of
 * an SVG file.
 *
 * The file itself is never uploaded nor put in the page: it is parsed as a document (scripts don't run), and only the
 * geometry of its shapes is kept, rewritten as absolute M / L / C / Z commands with every transform applied.
 */
const NUMBER = /[-+]?(?:\d+\.?\d*|\.\d+)(?:e[-+]?\d+)?/gi;
const SIZE = { M: 2, L: 2, H: 1, V: 1, C: 6, S: 4, Q: 4, T: 2, A: 7, Z: 0 };
const r1 = (v) => Math.round(v * 100) / 100;

/** The numbers after a command. Arc flags may be glued together ("0 01.5" = 0, 0, 1.5). */
function numbers(command, text) {
  if (command.toUpperCase() !== 'A') return (text.match(NUMBER) || []).map(Number);
  const out = [];
  let rest = text;
  while (rest.trim()) {
    rest = rest.replace(/^[\s,]+/, '');
    const flag = out.length % 7 === 3 || out.length % 7 === 4;
    const found = rest.match(flag ? /^[01]/ : /^[-+]?(?:\d+\.?\d*|\.\d+)(?:e[-+]?\d+)?/i);
    if (!found) break;
    out.push(Number(found[0]));
    rest = rest.slice(found[0].length);
  }
  return out;
}

/** An elliptical arc as cubic curves (SVG implementation notes, F.6). */
function arc(x1, y1, rx, ry, angle, large, sweep, x2, y2) {
  if (!rx || !ry || (x1 === x2 && y1 === y2)) return [['L', x2, y2]];
  rx = Math.abs(rx); ry = Math.abs(ry);
  const phi = (angle * Math.PI) / 180, cos = Math.cos(phi), sin = Math.sin(phi);
  const dx = (x1 - x2) / 2, dy = (y1 - y2) / 2;
  const px = cos * dx + sin * dy, py = -sin * dx + cos * dy;
  const over = (px * px) / (rx * rx) + (py * py) / (ry * ry);
  if (over > 1) { rx *= Math.sqrt(over); ry *= Math.sqrt(over); }
  const den = rx * rx * py * py + ry * ry * px * px;
  const k = (large === sweep ? -1 : 1) * Math.sqrt(Math.max(0, (rx * rx * ry * ry - den) / den));
  const cxp = (k * rx * py) / ry, cyp = (-k * ry * px) / rx;
  const cx = cos * cxp - sin * cyp + (x1 + x2) / 2, cy = sin * cxp + cos * cyp + (y1 + y2) / 2;
  const start = Math.atan2((py - cyp) / ry, (px - cxp) / rx);
  let delta = Math.atan2((-py - cyp) / ry, (-px - cxp) / rx) - start;
  if (sweep && delta < 0) delta += 2 * Math.PI;
  if (!sweep && delta > 0) delta -= 2 * Math.PI;
  const steps = Math.ceil(Math.abs(delta) / (Math.PI / 2) - 1e-9), step = delta / steps;
  const t = (4 / 3) * Math.tan(step / 4);
  const at = (x, y) => [cx + rx * x * cos - ry * y * sin, cy + rx * x * sin + ry * y * cos];
  return Array.from({ length: steps }, (_, i) => {
    const a = start + i * step, b = a + step;
    return ['C',
      ...at(Math.cos(a) - t * Math.sin(a), Math.sin(a) + t * Math.cos(a)),
      ...at(Math.cos(b) + t * Math.sin(b), Math.sin(b) - t * Math.cos(b)),
      ...at(Math.cos(b), Math.sin(b))];
  });
}

/** Path data → absolute [command, ...numbers] with only M, L, C and Z. */
export function parsePath(d) {
  const out = [];
  let x = 0, y = 0, sx = 0, sy = 0, last = '', cx = 0, cy = 0;
  for (const [, letter, text] of String(d).matchAll(/([MLHVCSQTAZ])([^MLHVCSQTAZ]*)/gi)) {
    const n = numbers(letter, text), size = SIZE[letter.toUpperCase()], rel = letter !== letter.toUpperCase();
    let command = letter.toUpperCase();
    if (command === 'Z') { out.push(['Z']); x = sx; y = sy; last = 'Z'; continue; }
    for (let i = 0; i + size <= n.length; i += size) {
      let v = n.slice(i, i + size);
      if (rel) {
        if (command === 'H') v = [v[0] + x];
        else if (command === 'V') v = [v[0] + y];
        else if (command === 'A') v = [...v.slice(0, 5), v[5] + x, v[6] + y];
        else v = v.map((value, j) => value + (j % 2 ? y : x));
      }
      const quad = (qx, qy, ex, ey) => ['C', x + (2 / 3) * (qx - x), y + (2 / 3) * (qy - y), ex + (2 / 3) * (qx - ex), ey + (2 / 3) * (qy - ey), ex, ey];
      let next = [];
      if (command === 'M') { next = [['M', ...v]]; [sx, sy] = v; }
      else if (command === 'L') next = [['L', ...v]];
      else if (command === 'H') next = [['L', v[0], y]];
      else if (command === 'V') next = [['L', x, v[0]]];
      else if (command === 'C') { next = [['C', ...v]]; cx = v[2]; cy = v[3]; }
      else if (command === 'S') {
        const smooth = last === 'C' || last === 'S';
        next = [['C', smooth ? 2 * x - cx : x, smooth ? 2 * y - cy : y, ...v]]; cx = v[0]; cy = v[1];
      } else if (command === 'Q') { next = [quad(...v)]; cx = v[0]; cy = v[1]; }
      else if (command === 'T') {
        const smooth = last === 'Q' || last === 'T';
        cx = smooth ? 2 * x - cx : x; cy = smooth ? 2 * y - cy : y;
        next = [quad(cx, cy, ...v)];
      } else if (command === 'A') next = arc(x, y, ...v);
      out.push(...next);
      [x, y] = next[next.length - 1].slice(-2);
      last = command;
      if (command === 'M') command = 'L';   // more pairs after a move are lines
    }
  }
  return out;
}

const apply = (m, x, y) => [m[0] * x + m[2] * y + m[4], m[1] * x + m[3] * y + m[5]];
const multiply = (a, b) => [
  a[0] * b[0] + a[2] * b[1], a[1] * b[0] + a[3] * b[1],
  a[0] * b[2] + a[2] * b[3], a[1] * b[2] + a[3] * b[3],
  a[0] * b[4] + a[2] * b[5] + a[4], a[1] * b[4] + a[3] * b[5] + a[5]];

const transformed = (segments, m) => segments.map(([command, ...v]) => {
  const out = [command];
  for (let i = 0; i < v.length; i += 2) out.push(...apply(m, v[i], v[i + 1]));
  return out;
});
export const toPath = (segments) => segments.map(([command, ...v]) => command + v.map(r1).join(' ')).join('');

/** The box around a shape (from its points; curves stay inside theirs). */
export function pathBox(d) {
  const xs = [], ys = [];
  parsePath(d).forEach(([, ...v]) => v.forEach((value, i) => (i % 2 ? ys : xs).push(value)));
  if (!xs.length) return null;
  const x = Math.min(...xs), y = Math.min(...ys);
  return { x, y, w: Math.max(...xs) - x, h: Math.max(...ys) - y };
}

/** A transform attribute → matrix. */
function matrix(text) {
  let m = [1, 0, 0, 1, 0, 0];
  for (const [, name, args] of String(text || '').matchAll(/(\w+)\s*\(([^)]*)\)/g)) {
    const [a = 0, b, c = 0, ...more] = numbers('M', args);
    const rad = (a * Math.PI) / 180, cos = Math.cos(rad), sin = Math.sin(rad);
    if (name === 'matrix') m = multiply(m, [a, b, c, ...more]);
    if (name === 'translate') m = multiply(m, [1, 0, 0, 1, a, b || 0]);
    if (name === 'scale') m = multiply(m, [a, 0, 0, b ?? a, 0, 0]);
    if (name === 'rotate') m = multiply(multiply(multiply(m, [1, 0, 0, 1, b || 0, c]), [cos, sin, -sin, cos, 0, 0]), [1, 0, 0, 1, -(b || 0), -c]);
    if (name === 'skewX') m = multiply(m, [1, 0, Math.tan(rad), 1, 0, 0]);
    if (name === 'skewY') m = multiply(m, [1, Math.tan(rad), 0, 1, 0, 0]);
  }
  return m;
}

/** Any basic shape as path data. */
function outline(el) {
  const n = (name) => parseFloat(el.getAttribute(name)) || 0;
  switch (el.localName) {
    case 'path': return el.getAttribute('d') || '';
    case 'polygon':
    case 'polyline': {
      const p = numbers('M', el.getAttribute('points') || '');
      return p.length < 6 ? '' : `M${p.join(' ')}Z`;
    }
    case 'rect': {
      const x = n('x'), y = n('y'), w = n('width'), h = n('height');
      const rx = Math.min(n('rx') || n('ry'), w / 2), ry = Math.min(n('ry') || n('rx'), h / 2);
      if (!rx || !ry) return `M${x} ${y}h${w}v${h}h${-w}Z`;
      const a = (dx, dy) => `a${rx} ${ry} 0 0 1 ${dx} ${dy}`;
      return `M${x + rx} ${y}h${w - 2 * rx}${a(rx, ry)}v${h - 2 * ry}${a(-rx, ry)}h${2 * rx - w}${a(-rx, -ry)}v${2 * ry - h}${a(rx, -ry)}Z`;
    }
    case 'circle':
    case 'ellipse': {
      const rx = n('r') || n('rx'), ry = n('r') || n('ry');
      return `M${n('cx') - rx} ${n('cy')}a${rx} ${ry} 0 1 0 ${2 * rx} 0a${rx} ${ry} 0 1 0 ${-2 * rx} 0Z`;
    }
    default: return '';
  }
}

/** fill / display… of an element: its own style or attribute, else its parents'. Classes: the file's <style>. */
function property(el, name, css) {
  for (let node = el; node && node.nodeType === 1; node = node.parentNode) {
    const inline = (node.getAttribute('style') || '').match(new RegExp(`(?:^|;)\\s*${name}\\s*:\\s*([^;]+)`, 'i'));
    if (inline) return inline[1].trim();
    for (const name_ of (node.getAttribute('class') || '').split(/\s+/)) {
      if (name_ && css[name_]?.[name]) return css[name_][name];
    }
    if (node.getAttribute(name)) return node.getAttribute(name).trim();
  }
  return '';
}

/**
 * The filled shapes in an SVG file, as path data in the file's own units.
 *
 * @returns {{ width: number, height: number, shapes: { d: string, fill: string }[] } | null} null = not a usable SVG
 */
export function readSvg(text) {
  const doc = new DOMParser().parseFromString(text, 'image/svg+xml');
  const svg = doc.documentElement;
  if (doc.querySelector('parsererror') || svg.localName !== 'svg') return null;

  const box = numbers('M', svg.getAttribute('viewBox') || '');
  const [minX, minY, width, height] = box.length === 4
    ? box
    : [0, 0, parseFloat(svg.getAttribute('width')), parseFloat(svg.getAttribute('height'))];
  if (!(width > 0 && height > 0)) return null;

  const css = {};
  [...doc.getElementsByTagName('style')].forEach((style) => {
    for (const [, selectors, rules] of style.textContent.matchAll(/([^{}]+)\{([^}]*)\}/g)) {
      selectors.split(',').forEach((selector) => {
        const name = selector.trim().match(/^\.([\w-]+)$/)?.[1];
        if (!name) return;
        css[name] = { ...css[name] };
        rules.split(';').forEach((rule) => {
          const [key, value] = rule.split(':');
          if (value) css[name][key.trim()] = value.trim();
        });
      });
    }
  });

  const shapes = [];
  doc.querySelectorAll('path, polygon, polyline, rect, circle, ellipse').forEach((el) => {
    if (el.closest('defs, clipPath, mask, pattern, symbol, marker')) return;
    const fill = (property(el, 'fill', css) || '#000000').toLowerCase();
    if (fill === 'none' || fill === 'transparent' || fill.startsWith('url(')) return;
    if (property(el, 'display', css) === 'none') return;
    const segments = parsePath(outline(el));
    if (segments.length < 3) return;
    let m = [1, 0, 0, 1, -minX, -minY];
    const chain = [];
    for (let node = el; node && node !== svg && node.nodeType === 1; node = node.parentNode) chain.unshift(matrix(node.getAttribute('transform')));
    m = chain.reduce(multiply, m);
    shapes.push({ d: toPath(transformed(segments, m)), fill });
  });

  return { width, height, shapes };
}

/** Path data scaled to other units. */
export const scalePath = (d, sx, sy = sx) => toPath(transformed(parsePath(d), [sx, 0, 0, sy, 0, 0]));
