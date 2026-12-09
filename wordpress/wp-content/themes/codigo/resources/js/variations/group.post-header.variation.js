/*
 * "Post header" (Figma: News - Single Page, top): the post's featured image on the left half, its title (Headings)
 * and date + categories at the bottom of the right half, on a coloured band (slate by default; Color panel).
 * A core Group of core blocks that read the post itself (Post Featured Image, Post Title, Post Date, Post Terms),
 * so the header shows the same image and title as the post's card in the News carousel: nothing is typed twice.
 * Front end: app/blocks.php adds the S+C mark on the image and tells the menu icon the band's colour;
 * look: pcss/blocks/post-header.pcss. New posts start with it (app/post-types.php).
 */
export default {
  block: 'core/group',
  name: 'post-header',
  title: 'Post header',
  description: 'Featured image, title, date and categories of the post. One per post, at the top.',
  icon: 'cover-image',
  keywords: ['header', 'hero', 'news', 'post', 'title'],
  scope: ['inserter'],
  attributes: {
    className: 'is-post-header',
    backgroundColor: 'slate',
    textColor: 'white',
    layout: { type: 'default' },
  },
  innerBlocks: [
    ['core/post-featured-image', { sizeSlug: 'full' }],
    ['core/group', { className: 'post-header__text', layout: { type: 'default' } }, [
      ['core/post-title', { level: 1, fontSize: 'heading' }],
      ['core/group', { className: 'post-header__meta', layout: { type: 'flex', flexWrap: 'nowrap' } }, [
        // (the date binding is what WordPress 7.1's editor adds to a Post Date block)
        ['core/post-date', { format: 'd.m.y', metadata: { bindings: { datetime: { source: 'core/post-data', args: { field: 'date' } } } } }],
        ['core/post-terms', { term: 'category', separator: ' ' }],
      ]],
    ]],
  ],
  isActive: (attributes) => (attributes.className || '').split(' ').includes('is-post-header'),
};
