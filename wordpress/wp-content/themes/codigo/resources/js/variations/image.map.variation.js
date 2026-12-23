/*
 * "Map" (Figma: Site Page): a core Image holding the base map, with the site's buildings drawn on top. Hovering a
 * building fades the others and shows a "+"; a click opens a panel with its project. Buildings: the sidebar's
 * "Buildings" panel (editor/site-map.js). Any Image becomes a Map (and back) with "Use this image as a map".
 */
export default {
  block: 'core/image',
  name: 'site-map',
  title: 'Map',
  description: 'A map of a site with its buildings highlighted. Clicking a building shows its project.',
  icon: 'location-alt',
  keywords: ['map', 'site', 'campus', 'buildings', 'plan'],
  scope: ['inserter'],
  attributes: {
    siteMap: { enabled: true },
    align: 'wide',
    aspectRatio: '3/2',
    scale: 'cover',
    sizeSlug: 'full',
  },
  isActive: (attributes) => Boolean(attributes.siteMap?.enabled),
};
