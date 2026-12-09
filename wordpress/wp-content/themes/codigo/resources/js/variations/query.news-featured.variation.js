/*
 * "News featured" (Figma: News, top): the featured posts as full-width rows, 634 tall at 1920, on slate. The image
 * (950 wide) alternates sides; the title (Headings) and date + categories sit at the top of the other half.
 * Every row is at 40% until hovered; the first one is at full strength while none is hovered.
 * Which posts: app/news.php (query.scNews = 'featured'): every sticky post, topped up with the latest posts to
 * "Featured posts" (Codigo Theme settings → News). Hidden while a filter is on, and after page 1 of the grid.
 * Look: pcss/blocks/news-list.pcss. The editor shows the latest posts.
 */
const date = { format: 'd.m.y', metadata: { bindings: { datetime: { source: 'core/post-data', args: { field: 'date' } } } } };

export default {
  block: 'core/query',
  name: 'news-featured',
  title: 'News featured',
  description: 'The sticky (featured) posts as large rows at the top of the News page.',
  icon: 'star-filled',
  keywords: ['news', 'featured', 'sticky', 'posts', 'query'],
  scope: ['inserter'],
  attributes: {
    className: 'is-news-featured',
    query: {
      perPage: 3, pages: 0, offset: 0, postType: 'post', order: 'desc', orderBy: 'date',
      author: '', search: '', exclude: [], sticky: '', inherit: false, scNews: 'featured',
    },
  },
  innerBlocks: [
    ['core/post-template', {}, [
      ['core/post-featured-image', { sizeSlug: 'large' }],
      ['core/group', { className: 'news-featured__text', layout: { type: 'default' } }, [
        ['core/post-title', { level: 2, isLink: true, fontSize: 'heading' }],
        ['core/group', { className: 'news-meta', layout: { type: 'flex', flexWrap: 'nowrap' } }, [
          ['core/post-date', date],
          ['core/post-terms', { term: 'category', separator: ' ' }],
        ]],
      ]],
    ]],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-news-featured'),
};
