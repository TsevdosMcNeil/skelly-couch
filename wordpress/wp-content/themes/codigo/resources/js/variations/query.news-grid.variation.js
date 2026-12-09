/*
 * "News grid" (Figma: News): the posts, two cards a row with their widths repeating every six cards (614 | 930,
 * 771 | 772, 930 | 614 at 1920), then "Pages" and the page numbers. A card: the featured image (zooms a little on
 * hover), the title (Large Body), date + categories on hover, as in the homepage News carousel.
 * Image shape: the slot's (Figma), or the post's own ("News list" box in the post sidebar).
 * Which posts: app/news.php (query.scNews = 'grid'): all but the featured ones; with a filter on, every post in any
 * of the chosen categories. Filtering and the page numbers don't reload the page (components/news-list.js).
 * Look: pcss/blocks/news-list.pcss.
 */
const date = { format: 'd.m.y', metadata: { bindings: { datetime: { source: 'core/post-data', args: { field: 'date' } } } } };

export default {
  block: 'core/query',
  name: 'news-grid',
  title: 'News grid',
  description: 'The posts in a grid of cards, with page numbers. Works with the Categories block’s “Filter” style.',
  icon: 'grid-view',
  keywords: ['news', 'grid', 'posts', 'list', 'pagination', 'query'],
  scope: ['inserter'],
  attributes: {
    className: 'is-news-grid',
    enhancedPagination: false,
    query: {
      perPage: 12, pages: 0, offset: 0, postType: 'post', order: 'desc', orderBy: 'date',
      author: '', search: '', exclude: [], sticky: '', inherit: false, scNews: 'grid',
    },
  },
  innerBlocks: [
    ['core/post-template', {}, [
      ['core/post-featured-image', { sizeSlug: 'large' }],
      ['core/post-title', { level: 3, isLink: true, fontSize: 'lead' }],
      ['core/group', { className: 'news-meta', layout: { type: 'flex', flexWrap: 'nowrap' } }, [
        ['core/post-date', date],
        ['core/post-terms', { term: 'category', separator: ' ' }],
      ]],
    ]],
    ['core/group', { className: 'news-pages', layout: { type: 'flex', flexWrap: 'nowrap' } }, [
      ['core/paragraph', { content: 'Pages', fontSize: 'lead' }],
      ['core/query-pagination', { paginationArrow: 'none', showLabel: false, layout: { type: 'flex', flexWrap: 'nowrap' } }, [
        ['core/query-pagination-numbers', {}],
      ]],
    ]],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-news-grid'),
};
