/**
 * Comment "+" markers (Figma: CommentPlus_MagnifyingGlassEffect / CommentPlus_GrowingEffect).
 * Opens on hover over the whole marker, the "+" and its square (mouse), focus (keyboard) or tap (touch).
 * Magnify squares get the picture's own image, enlarged around the square's centre.
 */
const ZOOM = 1.6;

export function initComments(media) {
  const img = media.querySelector('.figure__img');
  const comments = [...media.querySelectorAll('.comment')];
  if (!img || !comments.length) return null;

  function placeZooms() {
    const W = media.clientWidth, H = media.clientHeight;
    const src = img.currentSrc || img.src;
    // The picture as drawn: with object-fit: cover (e.g. the "Full screen" style) it can be bigger than
    // the box and centred, so part of it is cropped. Size and offset the zoom from that, not the box.
    // The image's focal point (object-position, e.g. "30% 70%") decides which part is cropped away.
    const cs = getComputedStyle(img);
    const nw = img.naturalWidth || W, nh = img.naturalHeight || H;
    const fit = cs.objectFit;
    const scaled = fit === 'cover' || fit === 'contain';
    const s = fit === 'cover' ? Math.max(W / nw, H / nh) : Math.min(W / nw, H / nh);
    const RW = scaled ? nw * s : W, RH = scaled ? nh * s : H;
    const [px = '50%', py = '50%'] = cs.objectPosition.split(' ');
    const offset = (v, free) => (v.endsWith('%') ? (free * parseFloat(v)) / 100 : parseFloat(v) || 0);
    const ox = offset(px, W - RW), oy = offset(py, H - RH);
    comments.forEach((c) => {
      const zoom = c.querySelector('.comment__zoom');
      if (!zoom) return;
      const box = c.querySelector('.comment__box');
      // centre of the square, in image px
      const mr = media.getBoundingClientRect(), br = box.getBoundingClientRect();
      const cx = br.left - mr.left + br.width / 2, cy = br.top - mr.top + br.height / 2;
      zoom.style.backgroundImage = `url("${src}")`;
      zoom.style.setProperty('--zoom-size', `${RW * ZOOM}px ${RH * ZOOM}px`);
      zoom.style.setProperty('--zoom-pos', `${br.width / 2 - (cx - ox) * ZOOM}px ${br.height / 2 - (cy - oy) * ZOOM}px`);
    });
  }

  comments.forEach((c) => {
    const plus = c.querySelector('.comment__plus');
    let timer = 0;
    const set = (open) => { clearTimeout(timer); c.classList.toggle('is-open', open); };
    const later = () => { clearTimeout(timer); timer = setTimeout(() => set(false), 120); };

    const box = c.querySelector('.comment__box');

    // The whole marker is the hover target: the "+" and its square (the .comment itself is 0 × 0, so
    // pointerenter / pointerleave on it fire when the pointer enters / leaves either of them)
    c.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') set(true); });
    c.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse') later(); });
    plus.addEventListener('focus', () => set(true));
    plus.addEventListener('blur', () => set(false));
    [plus, box].forEach((el) => el.addEventListener('click', (e) => {
      e.stopPropagation();                         // don't trigger an aperture underneath
      if (e.pointerType === 'touch' || e.pointerType === 'pen') set(!c.classList.contains('is-open'));
    }));
  });
  // a tap anywhere else closes open notes
  document.addEventListener('pointerdown', (e) => {
    if (!media.contains(e.target)) comments.forEach((c) => c.classList.remove('is-open'));
  });

  new ResizeObserver(placeZooms).observe(media);
  img.addEventListener('load', placeZooms);
  return { update: placeZooms };
}
