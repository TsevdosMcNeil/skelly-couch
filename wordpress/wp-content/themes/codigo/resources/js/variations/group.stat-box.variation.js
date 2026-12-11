/*
 * "Stat (label box)": a counting number with its label in a coloured box under it
 * (Figma: Project Page Type B "Impact", Careers "32 Employees").
 * Just a core Group (stack, left-aligned) holding a Paragraph at Headings size with the "Count up" style and a
 * Paragraph for the label. The box is the label paragraph's own background: pick the number's text colour and the
 * box's background and text colours in the Color panel (blue on white pages, white on blue panels).
 * CSS (box padding, gap, box as wide as its text): resources/css/pcss/blocks/stat.pcss.
 * Put several in a "Stats row".
 */
export default {
  block: 'core/group',
  name: 'stat-box',
  title: 'Stat (label box)',
  description: 'A number that counts up when it scrolls into view, with its label in a coloured box under it.',
  icon: 'chart-bar',
  keywords: ['stat', 'number', 'count', 'impact', 'figure', 'box'],
  scope: ['inserter'],
  attributes: {
    className: 'is-stat-box',
    layout: { type: 'flex', orientation: 'vertical', justifyContent: 'left' },
  },
  innerBlocks: [
    ['core/paragraph', { content: '32', fontSize: 'heading', textColor: 'blue', className: 'is-style-count-up' }],
    ['core/paragraph', { content: 'Employees', backgroundColor: 'blue', textColor: 'white' }],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-stat-box'),
};
