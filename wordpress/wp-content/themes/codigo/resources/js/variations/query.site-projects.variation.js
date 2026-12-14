/*
 * "Site projects" (Figma: Site Page, "Projects on the site"): a white band listing the projects on the site being
 * shown, newest first: the title (Large Body, at 180), then a row per project: Completion Date (970) and the project's
 * name (1129, Large Body, linked) with its Architect under it (Body). Hovering a row slides it right as a drawn "+"
 * fades in before the year (recording sitepageProjectHoverEffect.mov).
 * Which projects: app/sites.php (query.scSite = 'projects'; the page's site), in the editor too (0.9.5,
 * filters/post-template.site-projects.edit.js). Order: the block's Sort panel (0.9.6, query.scSort; no "Choose
 * posts" here: filters/query.site-projects.sort.edit.js). Keep the classes (is-site-projects, site-projects-*). Look:
 * pcss/blocks/site.pcss.
 */
const meta = (key) => ({ bindings: { content: { source: 'core/post-meta', args: { key } } } });

export default {
  block: 'core/query',
  name: 'site-projects',
  title: 'Site projects',
  description: 'The projects on this site, newest first, with year and architect. For site pages.',
  icon: 'list-view',
  keywords: ['site', 'projects', 'list', 'campus'],
  scope: ['inserter'],
  attributes: {
    className: 'is-site-projects',
    query: {
      perPage: 100, pages: 0, offset: 0, postType: 'project', order: 'desc', orderBy: 'date',
      author: '', search: '', exclude: [], sticky: '', inherit: false, scSite: 'projects',
    },
  },
  innerBlocks: [
    ['core/heading', { className: 'site-projects-title', content: 'Projects on the site' }],
    ['core/post-template', {}, [
      ['core/paragraph', { className: 'site-projects-year', metadata: meta('year') }],
      ['core/group', { className: 'site-projects-name', layout: { type: 'default' } }, [
        ['core/post-title', { level: 3, isLink: true }],
        ['core/paragraph', { className: 'site-projects-architect', metadata: meta('architect') }],
      ]],
    ]],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-site-projects'),
};
