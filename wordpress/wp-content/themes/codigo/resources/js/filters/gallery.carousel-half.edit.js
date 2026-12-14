/*
 * Gallery "Carousel" → "Start at the right half" toggle (Figma: Practice, Social Impact: the slides start under the
 * text at 970 instead of the page margin). Saved as the class `is-start-half` in the block's own "Additional CSS
 * class(es)", so the saved markup of other carousels doesn't change. Shown only while the Carousel style is chosen.
 * CSS: resources/css/pcss/blocks/carousel.pcss.
 */
import { createHigherOrderComponent } from '@wordpress/compose';
import { createElement as h, Fragment } from '@wordpress/element';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';

export const hook = 'editor.BlockEdit';
export const name = 'sc/gallery-carousel-half';

const CLASS = 'is-start-half';
const classes = (className) => (className || '').split(/\s+/).filter(Boolean);

export const callback = createHigherOrderComponent(
  (BlockEdit) => (props) => {
    const list = classes(props.attributes.className);
    if (props.name !== 'core/gallery' || !list.includes('is-style-carousel')) return h(BlockEdit, props);

    const on = list.includes(CLASS);
    const toggle = (value) => {
      const next = list.filter((c) => c !== CLASS);
      if (value) next.push(CLASS);
      props.setAttributes({ className: next.join(' ') || undefined });
    };

    return h(Fragment, null,
      h(BlockEdit, props),
      h(InspectorControls, null,
        h(PanelBody, { title: 'Carousel' },
          h(ToggleControl, {
            label: 'Start at the right half',
            help: on ? 'The slides start under the text (970 at 1920) and run off the right edge.' : 'The slides start at the page margin.',
            checked: on,
            onChange: toggle,
            __nextHasNoMarginBottom: true,
          }))));
  },
  'withCarouselHalf'
);
