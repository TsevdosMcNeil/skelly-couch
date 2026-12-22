/*
 * core/cover "Panel" (inside "Statements"): the attribute of its "Panel link" (editor/panel-link.js).
 *
 * No `source`: it is saved in the block comment, so the Cover's saved HTML doesn't change (no "invalid block"
 * warnings). Front-end markup: app/blocks.php (panel_link).
 */
export const hook = 'blocks.registerBlockType';
export const name = 'sc/cover-panel-link-attributes';

export function callback(settings, blockName) {
  if (blockName !== 'core/cover') return settings;

  return {
    ...settings,
    attributes: {
      ...settings.attributes,
      // { url, id + type (a page or post of the site), title, item (the title of an Accordion item on that page) }
      panelLink: { type: 'object', default: {} },
    },
  };
}
