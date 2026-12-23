/*
 * Editor UI for the Map (Image block; filters/image.map.*.js, variations/image.map.variation.js).
 *
 * - Sidebar (Settings tab): "Buildings", one item per building, added whenever there is a new one, and "Map" (turn it
 *   on, colours, which part of the picture shows). A building = an outline + a project (its title, photo, text and link) or its
 *   own texts.
 * - An outline is drawn by clicking its corners on the map, or read from an SVG file (utils/svg-shapes.js; only the
 *   geometry is kept, the file isn't uploaded). A file only ever adds buildings, or sets the shape of the one it was
 *   opened from.
 * - Over the picture (always, not only while selected): the map as the page shows it, with its buildings.
 *
 * Coordinates: 1000 = the picture's width, the same scale vertically.
 * Written with createElement (no JSX), like image-extras.js.
 */
import { createElement as h, Fragment, useEffect, useRef, useState, createPortal } from '@wordpress/element';
import { InspectorControls, MediaUpload, MediaUploadCheck, useSettings } from '@wordpress/block-editor';
import { PanelBody, ToggleControl, SelectControl, RangeControl, TextControl, TextareaControl, ComboboxControl, CheckboxControl, Button, Notice, BaseControl, ColorPalette, Icon, FormFileUpload } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import { useImageBox } from './image-extras.js';
import { readSvg, scalePath, pathBox } from '../utils/svg-shapes.js';

const BLUE = '#233f7c';
const UNITS = 1000;
const CLOSE = 12;   // px: a click this near the first corner closes the shape
const CORNERS = [
  { label: 'Automatic', value: 'auto' },
  { label: 'Top right', value: 'top-right' },
  { label: 'Top left', value: 'top-left' },
  { label: 'Bottom right', value: 'bottom-right' },
  { label: 'Bottom left', value: 'bottom-left' },
];
const LIVE = 'publish';
const STATUS = { draft: 'draft', pending: 'pending review', future: 'scheduled', private: 'private' };
const COMMON = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };
const round = (v) => Math.round(v * 100) / 100;

/** Every project (any status) and the site being edited. */
function useProjects(active) {
  return useSelect((select) => {
    if (!active) return { projects: [], site: 0 };
    const editor = select('core/editor');
    const site = editor?.getCurrentPostType?.() === 'site' ? Number(editor.getCurrentPostId()) : 0;
    const records = select(coreStore).getEntityRecords('postType', 'project', PROJECTS);
    return { records, site };
  }, [active]);
}
const PROJECTS = { per_page: -1, status: 'publish,draft,pending,future,private', orderby: 'title', order: 'asc', _fields: 'id,title,status,sc_site' };

/** Width / height of the picture itself (not of the block), once it has loaded. */
function usePictureRatio(box, url) {
  const [ratio, setRatio] = useState(0);
  useEffect(() => {
    if (!url) { setRatio(0); return undefined; }
    const img = new window.Image();
    img.onload = () => setRatio(img.naturalWidth / img.naturalHeight || 0);
    img.src = url;
    return () => { img.onload = null; };
  }, [url]);
  return box ? ratio : 0;
}

/** The map over the core <img>: the picture as the page shows it, the buildings, and what is being drawn. */
function Preview({ box, url, ratio, map, buildings, names, selected, open, onOpen, drawing, onPoint, candidates }) {
  const [cursor, setCursor] = useState(null);
  const layer = useRef();
  const { w, h: H } = box;
  // the picture covers the block, like object-fit: cover, at the chosen starting position
  const LW = Math.max(w, H * ratio) * ((map.zoom ?? 100) / 100), LH = LW / ratio;
  const left = ((w - LW) * (map.x ?? 0)) / 100, top = ((H - LH) * (map.y ?? 50)) / 100;
  const k = LW / UNITS;
  const color = map.color || BLUE;
  const toMap = (event) => {
    const r = layer.current.getBoundingClientRect();
    return [round(((event.clientX - r.left) / r.width) * UNITS), round(((event.clientY - r.top) / r.height) * (UNITS / ratio))];
  };
  const badge = { font: `600 ${11 / k}px system-ui`, fill: '#fff', stroke: '#111', strokeWidth: 3 / k, paintOrder: 'stroke', textAnchor: 'middle', dominantBaseline: 'central', pointerEvents: 'none' };
  const shape = (d, i) => {
    const b = pathBox(d);
    return b && { x: b.x + b.w / 2, y: b.y + b.h / 2, n: i + 1 };
  };

  return createPortal(h('div', {
    className: 'sc-site-map-preview',
    style: { position: 'absolute', left: box.left, top: box.top, width: w, height: H, overflow: 'hidden', zIndex: 20, pointerEvents: drawing || selected ? 'auto' : 'none', cursor: drawing ? 'crosshair' : 'default', boxShadow: drawing ? 'inset 0 0 0 3px #1e4db2' : 'none' },
  }, h('div', {
    ref: layer,
    style: { position: 'absolute', left, top, width: LW, height: LH },
    onPointerMove: drawing ? (e) => setCursor(toMap(e)) : undefined,
    onClick: drawing ? (e) => {
      e.preventDefault(); e.stopPropagation();
      const point = toMap(e);
      const first = drawing[0];
      onPoint(point, drawing.length > 2 && Math.hypot(point[0] - first[0], point[1] - first[1]) * k < CLOSE);
    } : undefined,
  },
    h('img', { src: url, alt: '', draggable: false, style: { position: 'absolute', inset: 0, width: '100%', height: '100%', maxWidth: 'none', objectFit: 'fill', zIndex: -1 } }),
    h('svg', { viewBox: `0 0 ${UNITS} ${UNITS / ratio}`, preserveAspectRatio: 'none', width: '100%', height: '100%', style: { position: 'absolute', inset: 0, overflow: 'visible' }, 'aria-hidden': true },
      buildings.map((b, i) => {
        if (!b.d) return null;
        const at = shape(b.d, i);
        return h('g', { key: i, opacity: b.hidden ? 0.35 : 1 },
          h('path', {
            d: b.d, fill: color, fillOpacity: drawing || candidates ? 0.5 : 1,
            stroke: selected && open === i ? '#fff' : 'none', strokeWidth: 2, strokeDasharray: '4 3', vectorEffect: 'non-scaling-stroke',
            style: { cursor: drawing ? 'crosshair' : 'pointer', pointerEvents: selected && !drawing ? 'auto' : 'none' },
            onClick: drawing ? undefined : () => onOpen(i),
          }, h('title', null, names[i])),
          selected && at && h('text', { x: at.x, y: at.y, style: badge }, String(at.n)));
      }),
      (candidates || []).map((c, i) => {
        const at = shape(c.d, i);
        return h('g', { key: `c${i}`, opacity: c.on ? 1 : 0.35, style: { pointerEvents: 'none' } },
          h('path', { d: c.d, fill: '#d94f00', fillOpacity: 0.45, stroke: '#d94f00', strokeWidth: 2, vectorEffect: 'non-scaling-stroke' }),
          at && h('text', { x: at.x, y: at.y, style: badge }, String(at.n)));
      }),
      drawing && drawing.length > 0 && h('g', { style: { pointerEvents: 'none' } },
        h('polyline', { points: [...drawing, ...(cursor ? [cursor] : [])].map((p) => p.join(',')).join(' '), fill: '#d94f0055', stroke: '#d94f00', strokeWidth: 2, vectorEffect: 'non-scaling-stroke' }),
        drawing.map(([x, y], i) => h('circle', { key: i, cx: x, cy: y, r: (i ? 3 : 6) / k, fill: i ? '#d94f00' : '#fff', stroke: '#d94f00', strokeWidth: 2 / k })))))
  ), box.host);
}

const hex = (color) => {
  const m = color.match(/^#([0-9a-f]{3,8})$/i)?.[1];
  if (m) return (m.length < 6 ? [...m.slice(0, 3)].map((c) => parseInt(c + c, 16)) : [0, 2, 4].map((i) => parseInt(m.slice(i, i + 2), 16)));
  return color.match(/^rgba?\(([^)]+)\)/)?.[1].split(/[\s,/]+/).slice(0, 3).map(Number) || null;
};
/** How far a colour is from the buildings' colour (0 = the same). */
const distance = (a, b) => {
  const x = hex(a), y = hex(b);
  return x && y ? Math.hypot(x[0] - y[0], x[1] - y[1], x[2] - y[2]) : 999;
};

export function SiteMap({ clientId, attributes, setAttributes, isSelected }) {
  const map = attributes.siteMap || {};
  const buildings = attributes.buildings || [];
  const enabled = Boolean(map.enabled);
  const [open, setOpen] = useState(null);          // the building whose settings are expanded
  const [drawing, setDrawing] = useState(null);    // { index, points } while a shape is being drawn
  const [reading, setReading] = useState(null);    // an SVG file being imported: { index | null, fill, shapes, note }
  const [error, setError] = useState('');
  const [palette] = useSettings('color.palette');
  const { records, site } = useProjects(enabled);
  const box = useImageBox(clientId, enabled && Boolean(attributes.url),
    [attributes.url, attributes.width, attributes.height, attributes.aspectRatio, attributes.align, isSelected]);
  const ratio = usePictureRatio(box, attributes.url);

  useEffect(() => { if (!isSelected) { setDrawing(null); setReading(null); setError(''); } }, [isSelected]);

  const setMap = (patch) => setAttributes({ siteMap: { ...map, ...patch } });
  const setBuilding = (i, patch) => setAttributes({ buildings: buildings.map((b, j) => (j === i ? { ...b, ...patch } : b)) });
  /** New shapes were made on this picture: remember its proportions. */
  const save = (next) => setAttributes({ buildings: next, siteMap: { ...map, ratio: Math.round(ratio * 10000) / 10000 } });

  const projects = records || [];
  const find = (id) => projects.find((p) => p.id === id);
  const label = (p) => decodeEntities(p.title?.rendered || p.title?.raw || '') || '(no title)';
  const names = buildings.map((b) => b.title || (b.project ? (find(b.project) ? label(find(b.project)) : `Project ${b.project}`) : ''));
  const here = projects.filter((p) => site && p.sc_site === site);
  const missing = here.filter((p) => !buildings.some((b) => b.project === p.id));
  const options = [...here, ...projects.filter((p) => !here.includes(p))].map((p) => ({
    value: String(p.id),
    label: [label(p), STATUS[p.status] && `(${STATUS[p.status]})`, site && !here.includes(p) && '· not on this site'].filter(Boolean).join(' '),
  }));

  /** What visitors won't see, and why. */
  const note = (b) => {
    if (!b.d) return 'No shape yet: not on the map';
    if (b.hidden) return 'Hidden';
    if (b.project && records) {
      const p = find(b.project);
      if (!p) return 'Its project no longer exists: not on the map';
      if (p.status !== LIVE) return `Not on the map until its project is published (${STATUS[p.status] || p.status})`;
    }
    if (!b.project && !b.title) return 'No project or title: can’t be opened';
    return '';
  };

  /* ---------- Drawing ---------- */
  const finish = (points = drawing.points) => {
    if (points.length < 3) return;
    const d = `M${points.map((p) => p.join(' ')).join('L')}Z`;
    save(buildings.map((b, i) => (i === drawing.index ? { ...b, d } : b)));
    setDrawing(null);
  };
  const undo = () => setDrawing({ ...drawing, points: drawing.points.slice(0, -1) });

  // Enter = finish, Backspace = undo a corner, Esc = cancel (before WordPress uses them on the block)
  const keys = useRef();
  keys.current = (event) => {
    if (event.target.closest?.('input, textarea, select, button')) return;
    const action = { Enter: () => finish(), Backspace: undo, Delete: undo, Escape: () => setDrawing(null) }[event.key];
    if (!action) return;
    event.preventDefault(); event.stopPropagation();
    action();
  };
  const isDrawing = Boolean(drawing);
  useEffect(() => {
    if (!isDrawing || !box) return undefined;
    const docs = [...new Set([document, box.host.ownerDocument])];
    const listen = (event) => keys.current(event);
    docs.forEach((doc) => doc.addEventListener('keydown', listen, true));
    return () => docs.forEach((doc) => doc.removeEventListener('keydown', listen, true));
  }, [isDrawing, box?.host]);

  const draw = (index) => { setReading(null); setDrawing({ index, points: [] }); setOpen(index); };

  /* ---------- Reading an SVG file ---------- */
  const read = async (file, index) => {
    setError(''); setDrawing(null); setReading(null);
    const svg = file && readSvg(await file.text());
    if (!svg) { setError('This file couldn’t be read as an SVG.'); return; }
    // same proportions: the file covers the picture; else by height, from the left (a wider or cropped picture)
    const height = UNITS / ratio;
    const same = Math.abs(svg.width / svg.height / ratio - 1) < 0.02;
    const sy = height / svg.height, sx = same ? UNITS / svg.width : sy;
    const shapes = svg.shapes.map((s) => ({ ...s, d: scalePath(s.d, sx, sy) })).filter((s) => {
      const b = pathBox(s.d);
      return b && b.w > 1 && b.h > 1 && b.w * b.h < 0.6 * UNITS * height;   // no backgrounds, no specks
    });
    if (!shapes.length) { setError('No building shapes in this SVG: they must be filled shapes, not a picture or lines.'); return; }
    // one colour at a time, starting with the one nearest to the buildings' colour
    const fills = [...new Set(shapes.map((s) => s.fill))].sort((a, b) => distance(a, map.color || BLUE) - distance(b, map.color || BLUE));
    setReading({
      index, fills, fill: fills[0], shapes: shapes.map((s) => ({ ...s, on: index === null })),
      note: same ? '' : 'The SVG and the map have different proportions. The shapes were lined up from the left, at the map’s height: check they sit on the right place.',
    });
  };
  const shown = reading ? reading.shapes.filter((s) => s.fill === reading.fill) : null;
  const toggle = (item, on) => setReading({
    ...reading,
    shapes: reading.shapes.map((s) => (s === item ? { ...s, on } : reading.index === null ? s : { ...s, on: false })),
  });
  const chosen = shown ? shown.filter((s) => s.on) : [];
  const importShapes = () => {
    if (reading.index === null) {
      save([...buildings, ...chosen.map(({ d }) => ({ d, corner: 'auto' }))]);
      setOpen(null);
    } else {
      save(buildings.map((b, i) => (i === reading.index ? { ...b, d: chosen[0].d } : b)));
    }
    setReading(null);
  };

  const fileButton = (index, text) => h(FormFileUpload, {
    accept: '.svg,image/svg+xml', variant: 'secondary', disabled: !ratio, ...COMMON,
    onChange: (event) => { const file = event.target.files[0]; event.target.value = ''; if (file) read(file, index); },
  }, text);

  const importPanel = reading && h('div', { style: { display: 'grid', gap: 12, padding: 12, border: '1px solid #ddd' } },
    h('strong', null, reading.index === null ? 'Shapes found in the SVG' : 'Choose this building’s shape'),
    reading.note && h(Notice, { status: 'warning', isDismissible: false }, reading.note),
    reading.fills.length > 1 && h(SelectControl, {
      label: 'Colour of the shapes in the file', value: reading.fill, ...COMMON,
      options: reading.fills.map((fill) => ({ value: fill, label: `${fill} (${reading.shapes.filter((s) => s.fill === fill).length})` })),
      onChange: (fill) => setReading({ ...reading, fill }),
    }),
    h('div', { style: { display: 'grid', gap: 8, maxHeight: 240, overflow: 'auto', padding: 2 } },
      shown.map((s, i) => h(CheckboxControl, { key: i, label: `Shape ${i + 1}`, checked: s.on, onChange: (on) => toggle(s, on), __nextHasNoMarginBottom: true }))),
    h('div', { style: { display: 'flex', gap: 8 } },
      h(Button, { variant: 'primary', disabled: !chosen.length, onClick: importShapes, ...COMMON },
        reading.index !== null ? 'Use this shape' : `Add ${chosen.length} building${chosen.length === 1 ? '' : 's'}`),
      h(Button, { variant: 'tertiary', onClick: () => setReading(null), ...COMMON }, 'Cancel')));

  /* ---------- Sidebar ---------- */
  const color = (key, text, help) => h(BaseControl, { label: text, help, __nextHasNoMarginBottom: true },
    h(ColorPalette, { colors: palette || [], value: map[key], onChange: (value) => setMap({ [key]: value }), enableAlpha: false, clearable: true }));

  const mapPanel = h(PanelBody, { title: 'Map', initialOpen: enabled },
    h(ToggleControl, {
      label: 'Use this image as a map', checked: enabled, __nextHasNoMarginBottom: true,
      help: enabled
        ? 'The picture is the base map, without the highlighted buildings: they are added in “Buildings”. A picture bigger than the block (to the right and below) leaves the map room to slide when a building opens.'
        : 'Adds buildings over the picture; clicking one shows its project.',
      onChange: (on) => setMap({ enabled: on }),
    }),
    enabled && h(Fragment, null,
      h(RangeControl, { label: 'Zoom (%)', help: '100 = the picture just covers the block. More = closer, with room to slide up and down too when a building opens.', min: 100, max: 300, step: 1, value: map.zoom ?? 100, onChange: (zoom) => setMap({ zoom }), ...COMMON }),
      h(RangeControl, { label: 'Starting position: left – right (%)', help: 'When the picture is wider than the block, or zoomed.', min: 0, max: 100, step: 1, value: map.x ?? 0, onChange: (x) => setMap({ x }), ...COMMON }),
      h(RangeControl, { label: 'Starting position: top – bottom (%)', help: 'When the picture is taller than the block, or zoomed.', min: 0, max: 100, step: 1, value: map.y ?? 50, onChange: (y) => setMap({ y }), ...COMMON }),
      color('color', 'Buildings and “+”', 'Empty = blue.'),
      color('panelColor', 'Panel background', 'Empty = blue. The text turns black or white to stay readable.')));

  const settings = (b, i) => h('div', { style: { display: 'grid', gap: 16, paddingBottom: 16 } },
    h(BaseControl, { label: 'Shape', help: b.d ? undefined : 'Click the building’s corners on the map, or take it from an SVG.', __nextHasNoMarginBottom: true },
      drawing?.index === i
        ? h('div', { style: { display: 'grid', gap: 8 } },
          h('p', { style: { margin: 0 } }, 'Click each corner on the map. Click the first one again (or press Enter) to finish.'),
          h('div', { style: { display: 'flex', gap: 8, flexWrap: 'wrap' } },
            h(Button, { variant: 'primary', disabled: drawing.points.length < 3, onClick: () => finish(), ...COMMON }, 'Finish'),
            h(Button, { variant: 'secondary', disabled: !drawing.points.length, onClick: undo, ...COMMON }, 'Undo corner'),
            h(Button, { variant: 'tertiary', onClick: () => setDrawing(null), ...COMMON }, 'Cancel')))
        : h('div', { style: { display: 'flex', gap: 8, flexWrap: 'wrap' } },
          h(Button, { variant: b.d ? 'secondary' : 'primary', disabled: !ratio, onClick: () => draw(i), ...COMMON }, b.d ? 'Redraw' : 'Draw on the map'),
          fileButton(i, 'From an SVG'))),
    reading?.index === i && importPanel,
    h(ComboboxControl, {
      label: 'Project', value: b.project ? String(b.project) : '', options, allowReset: true, ...COMMON,
      help: 'Gives the panel its title, photo, text (the project’s excerpt, else its subtitle) and link.',
      onChange: (value) => setBuilding(i, { project: value ? Number(value) : undefined }),
    }),
    h(TextControl, { label: 'Title', help: b.project ? 'Only to replace the project’s.' : 'For a building without a project page.', placeholder: b.project && find(b.project) ? label(find(b.project)) : '', value: b.title || '', onChange: (title) => setBuilding(i, { title: title || undefined }), ...COMMON }),
    h(TextareaControl, { label: 'Text', help: b.project ? 'Only to replace the project’s.' : undefined, rows: 3, value: b.text || '', onChange: (text) => setBuilding(i, { text: text || undefined }), __nextHasNoMarginBottom: true }),
    h(BaseControl, { label: 'Photo', help: b.project ? 'Only to replace the project’s.' : undefined, __nextHasNoMarginBottom: true },
      h(MediaUploadCheck, null, h(MediaUpload, {
        onSelect: (media) => setBuilding(i, { photo: { id: media.id, url: media.sizes?.medium?.url || media.url } }),
        allowedTypes: ['image'], value: b.photo?.id,
        render: ({ open: choose }) => h('div', null,
          b.photo?.url && h('img', { src: b.photo.url, alt: '', style: { display: 'block', width: 160, height: 80, objectFit: 'cover', marginBottom: 8 } }),
          h('div', { style: { display: 'flex', gap: 8 } },
            h(Button, { variant: 'secondary', onClick: choose, ...COMMON }, b.photo?.id ? 'Replace photo' : 'Choose photo'),
            b.photo?.id && h(Button, { variant: 'tertiary', isDestructive: true, onClick: () => setBuilding(i, { photo: undefined }) }, 'Remove'))),
      }))),
    h(SelectControl, { label: '“+” corner', help: 'The panel opens to the same side. Automatic: top right, or top left when there is no room.', value: b.corner || 'auto', options: CORNERS, onChange: (corner) => setBuilding(i, { corner }), ...COMMON }),
    h(ToggleControl, { label: 'Show on the map', checked: !b.hidden, onChange: (on) => setBuilding(i, { hidden: on ? undefined : true }), __nextHasNoMarginBottom: true }),
    h('div', null, h(Button, {
      variant: 'tertiary', isDestructive: true,
      onClick: () => { setDrawing(null); setReading(null); setOpen(null); setAttributes({ buildings: buildings.filter((_, j) => j !== i) }); },
    }, 'Remove building')));

  const add = (project) => {
    setAttributes({ buildings: [...buildings, { corner: 'auto', ...(project ? { project } : {}) }] });
    draw(buildings.length);
  };
  const reframed = ratio && map.ratio && buildings.some((b) => b.d) && Math.abs(ratio / map.ratio - 1) > 0.02;

  const buildingsPanel = enabled && h(PanelBody, { title: `Buildings (${buildings.length})`, initialOpen: true },
    !attributes.url && h('p', { style: { marginTop: 0 } }, 'Choose the base map first.'),
    error && h(Notice, { status: 'error', onRemove: () => setError('') }, error),
    reframed && h(Notice, { status: 'warning', isDismissible: false }, 'This picture has different proportions from the one the buildings were drawn on: check that they still sit on the right place.'),
    buildings.map((b, i) => h('div', { key: i, style: { borderTop: '1px solid #ddd' } },
      h(Button, {
        onClick: () => { setDrawing(null); setReading(null); setOpen(open === i ? null : i); },
        'aria-expanded': open === i,
        style: { width: '100%', height: 'auto', padding: '12px 0', justifyContent: 'space-between', gap: 8, textAlign: 'left', boxShadow: 'none', whiteSpace: 'normal' },
      },
        h('span', { style: { minWidth: 0 } },
          h('strong', null, `${i + 1}. ${names[i] || 'Building'}`),
          note(b) && h('span', { style: { display: 'block', marginTop: 2, color: '#757575' } }, note(b))),
        h(Icon, { icon: open === i ? 'arrow-up-alt2' : 'arrow-down-alt2', size: 16 })),
      open === i && settings(b, i))),
    h('div', { style: { display: 'grid', gap: 12, borderTop: buildings.length ? '1px solid #ddd' : 0, paddingTop: buildings.length ? 16 : 0 } },
      missing.length > 0 && h(Notice, { status: 'info', isDismissible: false },
        h('p', { style: { margin: '0 0 4px' } }, missing.length === 1 ? '1 project on this site isn’t on the map yet:' : `${missing.length} projects on this site aren’t on the map yet:`),
        missing.map((p) => h('div', { key: p.id }, h(Button, { variant: 'link', disabled: !ratio, onClick: () => add(p.id) }, `Add ${label(p)}`)))),
      h('div', { style: { display: 'flex', gap: 8, flexWrap: 'wrap' } },
        h(Button, { variant: 'secondary', disabled: !ratio, onClick: () => add(), ...COMMON }, 'Add building'),
        fileButton(null, 'Add from an SVG')),
      reading?.index === null && importPanel));

  return h(Fragment, null,
    h(InspectorControls, null, buildingsPanel, mapPanel),
    box && ratio > 0 && h(Preview, {
      box, url: attributes.url, ratio, map, buildings, names, selected: isSelected, open,
      onOpen: (i) => { setReading(null); setOpen(i); },
      drawing: drawing?.points, candidates: shown,
      onPoint: (point, closes) => (closes ? finish() : setDrawing({ ...drawing, points: [...drawing.points, point] })),
    }));
}
