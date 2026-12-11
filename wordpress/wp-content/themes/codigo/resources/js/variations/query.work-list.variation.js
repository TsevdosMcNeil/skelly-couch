/*
 * "Project list" (Figma: Project Page — List): every project on one row: Project (180) · Year (495) · Location (654)
 * · Sector (970) · Lead Architect (1287), Body, 42 apart. The column titles sort (a second click reverses); the sorted
 * column is blue with ↓ / ↑. The hovered row turns blue edge to edge, fading out slowly behind the cursor, and the
 * project's image follows the cursor (George; components/work-index.js). "View project grid" goes back to the grid.
 * Year and Location are the project's "Project details" (post meta, shown with block bindings); Sector shows the
 * top-level sectors; Lead Architect is the Architect taxonomy.
 * Which projects, in which order: app/work.php (query.scWork = 'list'), from the address. Keep the classes:
 * work-sort-<column> on the titles, work-col-<column> on the cells, work-view-switch on the button.
 * Look: pcss/blocks/work.pcss.
 */
const meta = (key) => ({ bindings: { content: { source: 'core/post-meta', args: { key } } } });

export default {
  block: 'core/query',
  name: 'work-list',
  title: 'Project list',
  description: 'The projects as a sortable list (Project, Year, Location, Sector, Lead Architect). Works with the Index bar.',
  icon: 'list-view',
  keywords: ['work', 'projects', 'list', 'table', 'index', 'query'],
  scope: ['inserter'],
  attributes: {
    className: 'is-work-list',
    query: {
      perPage: 100, pages: 0, offset: 0, postType: 'project', order: 'asc', orderBy: 'title',
      author: '', search: '', exclude: [], sticky: '', inherit: false, scWork: 'list',
    },
  },
  innerBlocks: [
    ['core/group', { className: 'work-list-head', layout: { type: 'default' } }, [
      ['core/paragraph', { className: 'work-sort-title', content: 'Project' }],
      ['core/paragraph', { className: 'work-sort-year', content: 'Year' }],
      ['core/paragraph', { className: 'work-sort-location', content: 'Location' }],
      ['core/paragraph', { className: 'work-sort-sector', content: 'Sector' }],
      ['core/paragraph', { className: 'work-sort-architect', content: 'Lead Architect' }],
    ]],
    ['core/post-template', {}, [
      ['core/post-title', { level: 3, isLink: true, className: 'work-col-title' }],
      ['core/paragraph', { className: 'work-col-year', metadata: meta('year') }],
      ['core/paragraph', { className: 'work-col-location', metadata: meta('location') }],
      ['core/post-terms', { term: 'sector', className: 'work-col-sector' }],
      ['core/post-terms', { term: 'architect', className: 'work-col-architect' }],
    ]],
    ['core/query-no-results', {}, [
      ['core/paragraph', { content: 'No projects in this sector yet.' }],
    ]],
    ['core/buttons', { className: 'work-view-switch' }, [
      ['core/button', { className: 'is-style-plus-hover', text: 'View project grid', url: '#' }],
    ]],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-work-list'),
};
