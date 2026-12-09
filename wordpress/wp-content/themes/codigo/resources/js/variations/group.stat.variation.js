/*
 * "Stat": a ready-made row for a big counting number with its label beside it (Figma: Impact).
 * Just a core Group (Row, top-aligned) holding a Paragraph at Big Title size with the "Count up" style and a
 * Paragraph for the label. Everything stays editable: change the size, colour, text, or move the label below.
 */
export default {
  block: 'core/group',
  name: 'stat',
  title: 'Stat (count-up number)',
  description: 'A big number that counts up when it scrolls into view, with a label beside it.',
  icon: 'chart-line',
  keywords: ['stat', 'number', 'count', 'impact', 'figure'],
  scope: ['inserter'],
  attributes: {
    className: 'is-stat',
    layout: { type: 'flex', flexWrap: 'nowrap', verticalAlignment: 'top' },
  },
  innerBlocks: [
    ['core/paragraph', { content: '21%', fontSize: 'display', className: 'is-style-count-up' }],
    ['core/paragraph', { content: 'Reduction in<br>fabric heat loss' }],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-stat'),
};
