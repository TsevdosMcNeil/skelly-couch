/*
 * Image, Embed and Video: Dimensions → Margin (top / bottom) in the block sidebar.
 * By default the theme puts 80 (at 1920) between blocks in a chapter / section (flow.pcss: `.flow > * + *`).
 * A margin set here is saved as an inline style on the block, so it wins over that default: set 0 to remove the
 * gap (e.g. an image straight under a coloured band), or any other value. Empty = the theme's default.
 */
export const hook = 'blocks.registerBlockType';
export const name = 'sc/media-margin-supports';

const BLOCKS = ['core/image', 'core/embed', 'core/video'];

export function callback(settings, blockName) {
  if (!BLOCKS.includes(blockName)) return settings;
  const spacing = settings.supports?.spacing || {};
  if (spacing.margin) return settings;   // core already offers it

  return {
    ...settings,
    supports: {
      ...settings.supports,
      spacing: { ...spacing, margin: ['top', 'bottom'] },
    },
  };
}
