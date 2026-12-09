/*
 * Categories block style "Filter" (Figma: News, top): "Filter", then the categories, shown on hover and kept open
 * once one is chosen; the chosen ones are black, the others faded. Several can be chosen. Each is a link to the
 * News page filtered by it (/news/?category=awards,journal): app/news.php; no page reload: components/news-list.js.
 * Put it in an off-white Section at the top of the News page.
 */
export default {
  block: 'core/categories',
  name: 'filter',
  label: 'Filter',
};
