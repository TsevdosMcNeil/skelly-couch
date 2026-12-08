/*
 * core/image + aperture "+" and comment "+" markers: the attributes.
 *
 * They have no `source`, so they're saved in the block comment
 * (<!-- wp:image {"aperture":{…},"comments":[…]} -->), not in the HTML. The Image block's own saved HTML
 * doesn't change: no "invalid block" warnings, and existing images keep working.
 * Front-end markup: app/blocks.php (render_block_core/image).
 */
export const hook = 'blocks.registerBlockType';
export const name = 'sc/image-extras-attributes';

export function callback(settings, blockName) {
  if (blockName !== 'core/image') return settings;

  return {
    ...settings,
    attributes: {
      ...settings.attributes,
      // { enabled, id, url, trigger: 'click'|'hover', plus: hex ('white'|'blue' before 0.0.8), x, y, size } — x/y/size in % of the image
      aperture: { type: 'object', default: {} },
      // [{ x, y, anchor: 'top-left'|…, style: 'magnify'|'grow'|'tag'|'panel', text,
      //    plusInset, plusSize, fontSize (px at 1920), plusColor, plusHover, noteColor (hex),
      //    photo: { id, url } (tag, panel), textSide: 'right'|'left'|'above'|'below', imageSize (square size, every effect), textSize (panel) }]
      // x/y = the note's corner (%)
      comments: { type: 'array', default: [] },
      // How much the picture darkens while the comments are in use, 0–100 (%). Empty = 18.
      commentsDarken: { type: 'number' },
    },
  };
}
