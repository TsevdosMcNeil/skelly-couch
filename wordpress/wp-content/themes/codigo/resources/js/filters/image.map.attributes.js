/*
 * core/image as a Map (0.13.0; Figma: Site Page, "Brighton MAP V2"): the attributes.
 *
 * Saved in the block comment, like the aperture and the comments (image.extras.attributes.js): the Image block's own
 * HTML doesn't change. Front end: app/site-map.php. Editor: editor/site-map.js.
 */
export const hook = 'blocks.registerBlockType';
export const name = 'sc/image-map-attributes';

export function callback(settings, blockName) {
  if (blockName !== 'core/image') return settings;

  return {
    ...settings,
    attributes: {
      ...settings.attributes,
      // { enabled, zoom (%, 100 = the picture just covers the block), x, y: which part of a picture bigger than
      //   the block shows at rest (%), color, panelColor (hex),
      //   ratio: width / height of the picture the shapes were made on (warns when another picture differs) }
      siteMap: { type: 'object', default: {} },
      // One item per building: [{ d: the outline (SVG path; units: 1000 = the picture's width), project: post id,
      //    corner: 'auto'|'top-right'|'top-left'|'bottom-right'|'bottom-left' (where the "+" goes), hidden: true,
      //    title, text, photo: { id, url } (empty = the project's) }]
      buildings: { type: 'array', default: [] },
    },
  };
}
