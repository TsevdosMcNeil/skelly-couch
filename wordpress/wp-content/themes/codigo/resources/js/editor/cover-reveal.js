/*
 * Editor UI for the Cover block's Reveal (see filters/cover.reveal.*.js and components/reveal.js).
 *
 * - Sidebar: "Reveal" panel: the "before" image, the window (size, position, "Place on image"), the S + C letters,
 *   when it starts, the intro option and the headline lift.
 * - On the Cover (while the block is selected): the window, dashed; "Show the start" draws the "before" image around
 *   it, as the animation looks when the window has opened.
 *
 * Written with createElement (no JSX), like editor/image-extras.js.
 */
import { createElement as h, Fragment, useEffect, useState, createPortal } from '@wordpress/element';
import { InspectorControls, MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { PanelBody, ToggleControl, SelectControl, RangeControl, Button, BaseControl, Notice } from '@wordpress/components';
import { coverFit, windowRect } from '../utils/cover-fit.js';

const DEFAULTS = { x: 40, y: 40, size: 10, mark: true, trigger: 'load', intro: false, lift: 4 };
const round = (v) => Math.round(v * 10) / 10;
const clamp = (v, min, max) => Math.min(max, Math.max(min, v));

/** This Cover in the editor canvas (inside the iframe when there is one), and its background image. */
function findCover(clientId) {
  const iframe = document.querySelector('iframe[name="editor-canvas"]');
  const doc = iframe?.contentDocument || document;
  const root = doc.querySelector(`[data-block="${clientId}"]`);
  const img = root?.querySelector(':scope > .wp-block-cover__image-background') || root?.querySelector('.wp-block-cover__image-background');
  return root && img ? { root, img } : null;
}

/** Tracks the Cover's size and its image's natural size. */
function useCoverBox(clientId, active, deps) {
  const [box, setBox] = useState(null);

  useEffect(() => {
    if (!active) { setBox(null); return undefined; }
    let found = null, ro = null, frame = 0;

    const measure = () => {
      const { root, img } = found;
      setBox({ root, W: root.clientWidth, H: root.clientHeight, iw: img.naturalWidth, ih: img.naturalHeight });
    };
    const attach = () => {
      found = findCover(clientId);
      if (!found) { frame = requestAnimationFrame(attach); return; }
      if (getComputedStyle(found.root).position === 'static') found.root.style.position = 'relative';
      ro = new (found.root.ownerDocument.defaultView.ResizeObserver)(measure);
      ro.observe(found.root);
      found.img.addEventListener('load', measure);
      measure();
    };
    attach();

    return () => { cancelAnimationFrame(frame); ro?.disconnect(); found?.img.removeEventListener('load', measure); };
  }, [clientId, active, ...deps]);

  return box;
}

function Preview({ box, reveal, focal, showStart, placing, onPlace }) {
  const { W, H } = box;
  const fit = coverFit(W, H, box.iw, box.ih, focal);
  const { L, T, R, B } = windowRect(fit, reveal);
  const children = [];

  if (showStart && reveal.url) {
    // the "before" image everywhere except the window
    children.push(h('img', {
      key: 'before', src: reveal.url, alt: '',
      style: {
        position: 'absolute', inset: 0, width: '100%', height: '100%', maxWidth: 'none', objectFit: 'cover',
        objectPosition: `${focal[0] * 100}% ${focal[1] * 100}%`,
        clipPath: `polygon(evenodd, 0 0, ${W}px 0, ${W}px ${H}px, 0 ${H}px, 0 0, ${L}px ${T}px, ${R}px ${T}px, ${R}px ${B}px, ${L}px ${B}px, ${L}px ${T}px)`,
      },
    }));
  }
  children.push(h('div', {
    key: 'window',
    style: {
      position: 'absolute', left: L, top: T, width: R - L, height: B - T,
      outline: '2px dashed #fff', boxShadow: '0 0 0 1px rgba(0,0,0,.6)',
    },
  }));

  return createPortal(h('div', {
    style: {
      position: 'absolute', inset: 0, zIndex: 30, overflow: 'hidden',
      pointerEvents: placing ? 'auto' : 'none', cursor: placing ? 'crosshair' : 'default',
      boxShadow: placing ? 'inset 0 0 0 3px #1e4db2' : 'none',
    },
    onClick: placing ? (e) => {
      e.preventDefault(); e.stopPropagation();
      const r = e.currentTarget.getBoundingClientRect();
      // the click, in % of the image (not of the block: the image may be cropped)
      onPlace(((e.clientX - r.left - fit.ox) / fit.dw) * 100, ((e.clientY - r.top - fit.oy) / fit.dh) * 100, fit);
    } : undefined,
  }, children), box.root);
}

export function CoverReveal({ clientId, attributes, setAttributes, isSelected }) {
  const reveal = { ...DEFAULTS, ...(attributes.reveal || {}) };
  const focal = [attributes.focalPoint?.x ?? 0.5, attributes.focalPoint?.y ?? 0.5];
  const [placing, setPlacing] = useState(false);
  const [showStart, setShowStart] = useState(false);
  const hasImage = !!attributes.url && (attributes.backgroundType || 'image') === 'image';

  const box = useCoverBox(clientId, isSelected && reveal.enabled && hasImage,
    [attributes.url, attributes.minHeight, attributes.className, attributes.focalPoint?.x, attributes.focalPoint?.y]);

  useEffect(() => { if (!isSelected) { setPlacing(false); setShowStart(false); } }, [isSelected]);

  const setReveal = (patch) => setAttributes({ reveal: { ...reveal, ...patch } });

  const onPlace = (px, py, fit) => {
    const sizeY = (reveal.size * fit.dw) / fit.dh;   // the window is square: its height in % of the image height
    setReveal({ x: round(clamp(px - reveal.size / 2, 0, 100 - reveal.size)), y: round(clamp(py - sizeY / 2, 0, 100 - sizeY)) });
    setPlacing(false);
  };

  const range = (label, key, min, max, step, help) => h(RangeControl, {
    label, help, min, max, step, value: reveal[key], onChange: (v) => setReveal({ [key]: v ?? DEFAULTS[key] }),
    __nextHasNoMarginBottom: true, __next40pxDefaultSize: true,
  });

  const panel = h(PanelBody, { title: 'Reveal', initialOpen: !!reveal.enabled },
    h(ToggleControl, {
      label: 'Reveal this Cover',
      help: 'Opens on a first image; a window grows over it showing the Cover’s own image (e.g. the x-ray), then grows to fill the block.',
      checked: !!reveal.enabled,
      onChange: (enabled) => setReveal({ enabled }),
      __nextHasNoMarginBottom: true,
    }),
    reveal.enabled && !hasImage && h(Notice, { status: 'warning', isDismissible: false }, 'Give the Cover an image first: it is what the window reveals.'),
    reveal.enabled && h(Fragment, null,
      h(BaseControl, { label: 'First image (before)', help: 'Same size and framing as the Cover’s image, so the window lines up.', __nextHasNoMarginBottom: true },
        h(MediaUploadCheck, null, h(MediaUpload, {
          onSelect: (media) => setReveal({ id: media.id, url: media.url }),
          allowedTypes: ['image'],
          value: reveal.id,
          render: ({ open }) => h('div', null,
            reveal.url && h('img', { src: reveal.url, alt: '', style: { display: 'block', width: '100%', marginBottom: 8 } }),
            h(Button, { variant: 'secondary', onClick: open, __next40pxDefaultSize: true }, reveal.id ? 'Replace image' : 'Choose image')),
        }))),
      range('Window size (% of the image width)', 'size', 2, 40, 0.5),
      h(BaseControl, { label: 'Window position', help: 'Click on the Cover to centre the window there.', __nextHasNoMarginBottom: true },
        h('div', { style: { display: 'flex', gap: 8, flexWrap: 'wrap' } },
          h(Button, {
            variant: placing ? 'primary' : 'secondary', disabled: !hasImage,
            onClick: () => setPlacing(!placing), __next40pxDefaultSize: true,
          }, placing ? 'Click on the Cover…' : 'Place on image'),
          h(Button, {
            variant: 'tertiary', disabled: !reveal.url,
            onClick: () => setShowStart(!showStart), isPressed: showStart,
          }, showStart ? 'Hide the start' : 'Show the start'))),
      range('Left (%)', 'x', 0, 100, 0.1),
      range('Top (%)', 'y', 0, 100, 0.1),
      h(ToggleControl, {
        label: 'S + C letters',
        help: 'The S, + and C slide out of the window and ride its corners as it grows.',
        checked: !!reveal.mark, onChange: (mark) => setReveal({ mark }), __nextHasNoMarginBottom: true,
      }),
      h(SelectControl, {
        label: 'Starts',
        value: reveal.trigger,
        options: [{ label: 'When the page loads', value: 'load' }, { label: 'When it scrolls into view', value: 'inview' }],
        onChange: (trigger) => setReveal({ trigger }),
        __nextHasNoMarginBottom: true, __next40pxDefaultSize: true,
      }),
      reveal.trigger === 'load' && h(ToggleControl, {
        label: 'Intro (homepage)',
        help: 'The page waits for it: no scrolling and no header while it plays; any scroll, key or click skips to the end. Once per visit or every time: Appearance → Codigo Theme settings.',
        checked: !!reveal.intro, onChange: (intro) => setReveal({ intro }), __nextHasNoMarginBottom: true,
      }),
      range('Headline rise (% of the height)', 'lift', 0, 20, 0.5, 'Headings rise this far into place while the window grows. 0 = no movement.'),
    ));

  return h(Fragment, null,
    h(InspectorControls, null, panel),
    box && h(Preview, { box, reveal, focal, showStart, placing, onPlace }));
}
