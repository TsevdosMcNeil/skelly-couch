/*
 * core/image as a Map: the sidebar panels and the buildings drawn over the picture (editor/site-map.js).
 */
import { createHigherOrderComponent } from '@wordpress/compose';
import { createElement as h, Fragment } from '@wordpress/element';
import { SiteMap } from '../editor/site-map.js';

export const hook = 'editor.BlockEdit';
export const name = 'sc/image-map-edit';

export const callback = createHigherOrderComponent(
  (BlockEdit) => (props) => {
    if (props.name !== 'core/image') return h(BlockEdit, props);

    return h(Fragment, null, h(BlockEdit, props), h(SiteMap, props));
  },
  'withSiteMap'
);
