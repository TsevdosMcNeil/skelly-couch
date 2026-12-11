/*
 * "Stats row": "Stat (label box)" items side by side (Figma: Careers "32 / 100+ / 5 / 3", Project Page Type B
 * "21% / 35% / 14"). A core Group (Row, wrapping) at 970 like the text; each stat is as wide as its content,
 * 105 apart at 1920 (149 inside a "Side panel", as in the Figma). Phones: two per row.
 * CSS: resources/css/pcss/blocks/stat.pcss.
 */
const stat = (number, label) => [
  'core/group',
  { className: 'is-stat-box', layout: { type: 'flex', orientation: 'vertical', justifyContent: 'left' } },
  [
    ['core/paragraph', { content: number, fontSize: 'heading', textColor: 'blue', className: 'is-style-count-up' }],
    ['core/paragraph', { content: label, backgroundColor: 'blue', textColor: 'white' }],
  ],
];

export default {
  block: 'core/group',
  name: 'stats-row',
  title: 'Stats row',
  description: 'Counting numbers with their labels in boxes, side by side.',
  icon: 'chart-bar',
  keywords: ['stats', 'numbers', 'count', 'impact', 'figures', 'row'],
  scope: ['inserter'],
  attributes: {
    className: 'is-stats-row',
    layout: { type: 'flex', flexWrap: 'wrap', verticalAlignment: 'top' },
  },
  innerBlocks: [
    stat('32', 'Employees'),
    stat('100+', 'Awards'),
    stat('5', 'Vacancies'),
    stat('3', 'Studios'),
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-stats-row'),
};
