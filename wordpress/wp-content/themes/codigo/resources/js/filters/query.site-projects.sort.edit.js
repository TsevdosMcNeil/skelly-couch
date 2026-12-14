/*
 * "Site projects" (query.scSite = 'projects') → "Sort" panel (0.9.6), in place of "Choose posts" (the projects come
 * from the site: "Projects on this site" / each project's Site field). The orders are the Work page's Sort menu;
 * saved as query.scSort (app/sites.php reads it on the page and, through the REST request, in the editor preview).
 */
import { createHigherOrderComponent } from '@wordpress/compose';
import { createElement as h, Fragment } from '@wordpress/element';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RadioControl } from '@wordpress/components';

export const hook = 'editor.BlockEdit';
export const name = 'sc/site-projects-sort';

// Same orders and words as the Work page's Sort menu (app/work.php WORK_SORTS); default first
const SORTS = [
  { value: 'year-desc', label: 'Newest–Oldest (Completion Date)' },
  { value: 'year', label: 'Oldest–Newest' },
  { value: 'title', label: 'A–Z' },
  { value: 'title-desc', label: 'Z–A' },
  { value: 'featured', label: 'Featured (the order dragged in the Projects list)' },
];

export const callback = createHigherOrderComponent(
  (BlockEdit) => (props) => {
    const query = props.attributes.query;
    if (props.name !== 'core/query' || query?.scSite !== 'projects') return h(BlockEdit, props);

    return h(Fragment, null,
      h(BlockEdit, props),
      h(InspectorControls, null,
        h(PanelBody, { title: 'Sort', initialOpen: true },
          h('p', { style: { color: '#757575', marginTop: 0 } }, 'The projects on this site (“Projects on this site”, under the content), in this order.'),
          h(RadioControl, {
            selected: query.scSort || 'year-desc',
            options: SORTS,
            onChange: (value) => props.setAttributes({ query: { ...query, scSort: value === 'year-desc' ? undefined : value } }),
          }))));
  },
  'withSiteProjectsSort'
);
