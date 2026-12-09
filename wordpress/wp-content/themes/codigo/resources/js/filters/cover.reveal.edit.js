/*
 * core/cover + Reveal: the sidebar panel and the window preview on the Cover (resources/js/editor/cover-reveal.js).
 */
import { createHigherOrderComponent } from '@wordpress/compose';
import { createElement as h, Fragment } from '@wordpress/element';
import { CoverReveal } from '../editor/cover-reveal.js';

export const hook = 'editor.BlockEdit';
export const name = 'sc/cover-reveal-edit';

export const callback = createHigherOrderComponent(
  (BlockEdit) => (props) => {
    if (props.name !== 'core/cover') return h(BlockEdit, props);

    return h(Fragment, null, h(BlockEdit, props), h(CoverReveal, props));
  },
  'withCoverReveal'
);
