/*
 * core/cover + Reveal ("window grows to cover", the homepage intro): the attribute.
 *
 * No `source`: it is saved in the block comment (<!-- wp:cover {"reveal":{…}} -->), so the Cover's saved HTML doesn't
 * change (no "invalid block" warnings). Front-end markup: app/blocks.php (render_block_core/cover);
 * behaviour: resources/js/components/reveal.js.
 */
export const hook = 'blocks.registerBlockType';
export const name = 'sc/cover-reveal-attributes';

export function callback(settings, blockName) {
  if (blockName !== 'core/cover') return settings;

  return {
    ...settings,
    attributes: {
      ...settings.attributes,
      // { enabled, id, url (the "before" image), x, y, size (window: % of the image, size = % of its width, square),
      //   mark (S + C letters, default on), trigger: 'load'|'inview', intro (lock the page while it plays),
      //   lift (% of the block's height the headings rise, default 4) }
      reveal: { type: 'object', default: {} },
    },
  };
}
