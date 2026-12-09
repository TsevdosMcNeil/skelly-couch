/*
 * "News carousel" (Figma: Homepage, News): the latest posts as a sideways carousel (drag, swipe, ← →, snap; no
 * arrows). A core Query Loop: a heading row ("News" + "Read more"), then the Post Template, whose cards are the
 * slides: square featured image, title (Large Body), and date + categories shown on hover.
 * Behaviour: components/carousel.js (as the Gallery "Carousel"); look: pcss/blocks/news.pcss.
 * Put it in a Section (slate) for the Figma's band.
 */
export default {
  block: 'core/query',
  name: 'news-carousel',
  title: 'News carousel',
  description: 'The latest posts as a sideways carousel: image, title, and date + categories on hover.',
  icon: 'slides',
  keywords: ['news', 'posts', 'carousel', 'latest', 'query'],
  scope: ['inserter'],
  attributes: {
    className: 'is-news',
    query: {
      perPage: 6, pages: 0, offset: 0, postType: 'post', order: 'desc', orderBy: 'date',
      author: '', search: '', exclude: [], sticky: '', inherit: false,
    },
  },
  innerBlocks: [
    ['core/group', { className: 'news-head', layout: { type: 'flex', flexWrap: 'nowrap', verticalAlignment: 'bottom' } }, [
      ['core/heading', { level: 2, fontSize: 'lead', content: 'News' }],
      ['core/buttons', {}, [['core/button', { className: 'is-style-more', text: 'Read more', url: '/news/' }]]],
    ]],
    ['core/post-template', {}, [
      ['core/post-featured-image', { aspectRatio: '1', sizeSlug: 'large' }],
      ['core/post-title', { level: 3, isLink: true, fontSize: 'lead' }],
      ['core/group', { className: 'news-meta', layout: { type: 'flex', flexWrap: 'nowrap' } }, [
        ['core/post-date', { format: 'd.m.y' }],
        ['core/post-terms', { term: 'category', separator: ' ' }],
      ]],
    ]],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-news'),
};
