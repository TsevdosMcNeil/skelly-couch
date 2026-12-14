/*
 * core/query + "Choose posts" panel: hide posts from the latest, or pick posts by hand (editor/query-posts.js).
 * Not for loops that inherit the template's query (archives, search…), nor "Site projects" (0.9.6).
 */
import { createHigherOrderComponent } from '@wordpress/compose';
import { createElement as h, Fragment } from '@wordpress/element';
import { QueryPosts } from '../editor/query-posts.js';

export const hook = 'editor.BlockEdit';
export const name = 'sc/query-posts-edit';

export const callback = createHigherOrderComponent(
  (BlockEdit) => (props) => {
    // Not for loops whose posts come from elsewhere: "Site projects" (the site's projects, with its own Sort panel)
    if (props.name !== 'core/query' || props.attributes.query?.inherit || props.attributes.query?.scSite) return h(BlockEdit, props);

    return h(Fragment, null, h(BlockEdit, props), h(QueryPosts, props));
  },
  'withQueryPosts'
);
