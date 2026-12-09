/**
 * Where an image drawn with object-fit: cover lands inside its box.
 *
 * @param {number} W, H     the box (px)
 * @param {number} iw, ih   the image's natural size (px)
 * @param {number[]} focal  object-position as fractions [x, y] (Cover block "focal point"; default centred)
 * @returns {{ k: number, dw: number, dh: number, ox: number, oy: number }}
 *          scale, drawn size and offset of the image's top-left corner (negative = cropped off)
 */
export function coverFit(W, H, iw, ih, focal = [0.5, 0.5]) {
  iw = iw || W;
  ih = ih || H;
  const k = Math.max(W / iw, H / ih);
  const dw = iw * k, dh = ih * k;
  return { k, dw, dh, ox: (W - dw) * focal[0], oy: (H - dh) * focal[1] };
}

/**
 * A square window given in % of the image (left, top, size = % of the image width) → px in the box.
 */
export function windowRect(fit, { x = 40, y = 40, size = 10 }) {
  const L = fit.ox + (x / 100) * fit.dw;
  const T = fit.oy + (y / 100) * fit.dh;
  const S = (size / 100) * fit.dw;
  return { L, T, R: L + S, B: T + S, S };
}
