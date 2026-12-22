/*
 * "Statements" (Figma: Homepage, project panels): full-screen Covers stacked one after another, with a shared
 * opening line ("Skelly + Couch are") pinned at the top while they scroll under it. Each Cover (style "Panel")
 * has its phrase (a Heading), which rises and fades in, rides up with the image, pins one line down and fades out when
 * the next Cover comes (components/statements.js), and a "Project link" button.
 *
 * The first block inside is the opening line (a Paragraph); then any number of Covers. All core blocks: change the
 * images, phrases and links, add or remove panels. Front end: app/blocks.php (core/group), pcss/blocks/statements.pcss.
 */
const panel = (phrase, project) => ['core/cover', { className: 'is-style-panel', dimRatio: 0, isDark: true }, [
  ['core/heading', { level: 2, fontSize: 'display', content: phrase }],
  ['core/buttons', {}, [['core/button', { className: 'is-style-project', text: project }]]],
]];

export default {
  block: 'core/group',
  name: 'statements',
  title: 'Statements (project panels)',
  description: 'Full-screen project images with an opening line pinned at the top and a phrase on each image.',
  icon: 'images-alt2',
  keywords: ['statements', 'panels', 'projects', 'sticky', 'homepage'],
  scope: ['inserter'],
  attributes: { className: 'is-statements', align: 'full', layout: { type: 'default' } },
  innerBlocks: [
    ['core/paragraph', { content: 'Skelly + Couch are', fontSize: 'display' }],
    panel('harmonising people with nature', 'Project name'),
    panel('thinking against the grain', 'Project name'),
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-statements'),
};
