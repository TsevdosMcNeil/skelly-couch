/*
 * "Project sites" (Figma: Project Page — Sites; recording SitesHoverEffect.mov): one row per site (Sites, app/sites.php)
 * that has projects, in the order dragged in the Sites list. A row: the site's name (Large Body, at 180) and its
 * projects as square images 455 wide from 653, sideways (components/carousel.js). Hovering a row turns it blue with
 * white text and fades in the site's excerpt and "+ Find out more" (the site's page) under the name.
 * An off-white band; "View project grid" under it. Phones: name, text and link above the row.
 * The rows' projects: the Query Loop inside (query.scWork = 'site-row'); app/work.php gives it the row's site and the
 * order chosen in Sort. No Filter in this view. Keep the classes (is-work-site-row, work-site-*, work-view-switch).
 * Look: pcss/blocks/work.pcss.
 */
const query = (postType, scWork) => ({
  perPage: 100, pages: 0, offset: 0, postType, order: 'asc', orderBy: 'title',
  author: '', search: '', exclude: [], sticky: '', inherit: false, scWork,
});

export default {
  block: 'core/query',
  name: 'work-sites',
  title: 'Project sites',
  description: 'The projects grouped by site (campus), one sideways row each. Works with the Index bar (View → Sites).',
  icon: 'location-alt',
  keywords: ['work', 'projects', 'sites', 'campus', 'index'],
  scope: ['inserter'],
  attributes: { className: 'is-work-sites', query: query('site', 'sites') },
  innerBlocks: [
    ['core/post-template', {}, [
      ['core/group', { className: 'work-site-info', layout: { type: 'default' } }, [
        ['core/post-title', { className: 'work-site-name' }],
        ['core/post-excerpt', { showMoreOnNewLine: false, excerptLength: 30, className: 'work-site-description' }],
        ['core/read-more', { content: 'Find out more', className: 'work-site-more' }],
      ]],
      ['core/query', { className: 'is-work-site-row', query: query('project', 'site-row') }, [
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
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-work-sites'),
};
