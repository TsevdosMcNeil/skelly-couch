/*
 * core/cover "Panel": the "Panel link" box in the sidebar (resources/js/editor/panel-link.js).
 */
import { createHigherOrderComponent } from '@wordpress/compose';
import { createElement as h, Fragment } from '@wordpress/element';
import { PanelLink } from '../editor/panel-link.js';

export const hook = 'editor.BlockEdit';
export const name = 'sc/cover-panel-link-edit';

export const callback = createHigherOrderComponent(
  (BlockEdit) => (props) => {
    const isPanel = props.name === 'core/cover' && /\bis-style-panel\b/.test(props.attributes.className || '');
    if (!isPanel) return h(BlockEdit, props);

    return h(Fragment, null, h(BlockEdit, props), h(PanelLink, props));
  },
  'withPanelLink'
);
