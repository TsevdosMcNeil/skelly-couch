/*
 * "Project collaborations" (Figma: Project Page — Collaborations): one row per collaborator (Projects →
 * Collaborators) that has projects, in the order dragged in that list (Taxonomy Terms Order plugin). A row: the
 * name (Large Body, at 180) with its Description fading in under it while the row is hovered, and the
 * collaborator's projects as square images 455 wide from 653, sideways (components/carousel.js: drag, swipe,
 * arrow keys), each project's name under it turning blue on hover. A plaster band; "View project grid" under it.
 * Phones: name and description above the row, about two and a half images across.
 * The rows' projects: the Query Loop inside the Term Template (query.scWork = 'collab'); app/work.php gives it the
 * row's collaborator and the order chosen in Sort. No Filter in this view. Keep the classes (is-work-collab,
 * work-collab-*, work-view-switch). Look: pcss/blocks/work.pcss.
 */
export default {
  block: 'core/terms-query',
  name: 'work-collaborations',
  title: 'Project collaborations',
  description: 'The projects grouped by collaborator, one sideways row each. Works with the Index bar (View → Collaborations).',
  icon: 'groups',
  keywords: ['work', 'projects', 'collaborations', 'collaborators', 'architects', 'index'],
  scope: ['inserter'],
  attributes: {
    className: 'is-work-collaborations',
    termQuery: {
      perPage: 100, taxonomy: 'architect', order: 'asc', orderBy: 'name', hideEmpty: true,
      include: [], inherit: false, showNested: false, scWork: 'collaborations',
    },
  },
  innerBlocks: [
    ['core/term-template', {}, [
      ['core/group', { className: 'work-collab-info', layout: { type: 'default' } }, [
        ['core/term-name', { className: 'work-collab-name' }],
        ['core/term-description', { className: 'work-collab-description' }],
      ]],
      ['core/query', {
        className: 'is-work-collab',
        query: {
          perPage: 100, pages: 0, offset: 0, postType: 'project', order: 'asc', orderBy: 'title',
          author: '', search: '', exclude: [], sticky: '', inherit: false, scWork: 'collab',
        },
      }, [
        ['core/post-template', {}, [
          ['core/post-featured-image', { sizeSlug: 'large' }],
          ['core/post-title', { level: 3, isLink: true }],
        ]],
      ]],
    ]],
    ['core/buttons', { className: 'work-view-switch' }, [
      ['core/button', { className: 'is-style-plus-hover', text: 'View project grid', url: '#' }],
    ]],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-work-collaborations'),
};
