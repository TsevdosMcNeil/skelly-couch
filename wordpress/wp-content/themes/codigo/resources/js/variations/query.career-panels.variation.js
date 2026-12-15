/*
 * "Career panels" (0.11.0; Figma: Practice → Careers, recording careers.mov): one full-width photo panel per career
 * (post type `career`, app/careers.php), in the order dragged in the Careers list. A panel (Cover, 640 tall at 1920,
 * the photo darkened 24%): the career's title (Large Body, white, at 180) and its intro (the header's "Subtitle",
 * bound to post meta `subtitle`) at 970, "+ Find out more" (its page) at the bottom, sliding right as the drawn "+"
 * fades in. The photo: the featured image, else the header photo (front end only; the editor shows the featured
 * image). Put it last in the Careers chapter: the chapter then ends with the last panel.
 * Which careers: app/careers.php (query.scCareers). Keep the classes (is-career-panels, career-panel*). Look:
 * pcss/blocks/careers.pcss.
 */
const meta = (key) => ({ bindings: { content: { source: 'core/post-meta', args: { key } } } });

export default {
  block: 'core/query',
  name: 'career-panels',
  title: 'Career panels',
  description: 'The career pages as full-width photo panels with their intro and “Find out more”. For the Practice page.',
  icon: 'welcome-learn-more',
  keywords: ['careers', 'jobs', 'apprenticeships', 'roles', 'practice'],
  scope: ['inserter'],
  attributes: {
    className: 'is-career-panels',
    query: {
      perPage: 50, pages: 0, offset: 0, postType: 'career', order: 'asc', orderBy: 'menu_order',
      author: '', search: '', exclude: [], sticky: '', inherit: false, scCareers: true,
    },
  },
  innerBlocks: [
    ['core/post-template', {}, [
      ['core/cover', {
        useFeaturedImage: true, dimRatio: 20, overlayColor: 'black', isUserOverlayColor: true, sizeSlug: 'full',
        className: 'career-panel', layout: { type: 'default' },
      }, [
        ['core/post-title', { level: 3, className: 'career-panel__title', fontSize: 'lead' }],
        ['core/paragraph', { className: 'career-panel__text', fontSize: 'lead', metadata: meta('subtitle') }],
        ['core/read-more', { content: 'Find out more', className: 'career-panel__more' }],
      ]],
    ]],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-career-panels'),
};
