/*
 * core/query + "Choose posts" panel: hide posts from the latest, or pick posts by hand (editor/query-posts.js).
 * Not for loops that inherit the template's query (archives, search…).
 */
import { createHigherOrderComponent } from '@wordpress/compose';
import { createElement as h, Fragment } from '@wordpress/element';
import { QueryPosts } from '../editor/query-posts.js';

export const hook = 'editor.BlockEdit';
export const name = 'sc/query-posts-edit';

export const callback = createHigherOrderComponent(
  (BlockEdit) => (props) => {
    if (props.name !== 'core/query' || props.attributes.query?.inherit) return h(BlockEdit, props);

    return h(Fragment, null, h(BlockEdit, props), h(QueryPosts, props));
  },
  'withQueryPosts'
);
