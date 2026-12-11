/*
 * "Project grid" (Figma: Project Page — Grid): the projects 12 at a time, three a row, one big square and two small
 * ones, the big one moving left → middle → right → middle (950 | 455 | 475, 475 | 930 | 475, 475 | 455 | 950,
 * 475 | 930 | 475 at 1920; the tiles at the sides run to the screen's edge). A card: the featured image (else the
 * Project Hero image, else the default image), zooming a little on hover; the project name under it.
 * "View more work" (an off-white band) adds the next 12 without reloading (components/work-index.js); without
 * JavaScript it opens the next page.
 * Which projects, in which order: app/work.php (query.scWork = 'grid'), from the Index bar's choices in the address.
 * Look: pcss/blocks/work.pcss.
 */
export default {
  block: 'core/query',
  name: 'work-grid',
  title: 'Project grid',
  description: 'The projects as a grid of images, 12 at a time, with “View more work”. Works with the Index bar.',
  icon: 'grid-view',
  keywords: ['work', 'projects', 'grid', 'index', 'portfolio', 'query'],
  scope: ['inserter'],
  attributes: {
    className: 'is-work-grid',
    query: {
      perPage: 12, pages: 0, offset: 0, postType: 'project', order: 'asc', orderBy: 'title',
      author: '', search: '', exclude: [], sticky: '', inherit: false, scWork: 'grid',
    },
  },
  innerBlocks: [
    ['core/post-template', {}, [
      ['core/post-featured-image', { sizeSlug: 'large' }],
      ['core/post-title', { level: 3, isLink: true }],
    ]],
    ['core/query-no-results', {}, [
      ['core/paragraph', { content: 'No projects in this sector yet.' }],
    ]],
    ['core/query-pagination', { layout: { type: 'flex', flexWrap: 'nowrap' } }, [
      ['core/query-pagination-next', { label: 'View more work' }],
    ]],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-work-grid'),
};
