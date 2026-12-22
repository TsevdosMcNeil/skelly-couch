/*
 * "Panel link" (Cover style "Panel"): where a click on the panel's photo or phrase goes. The Project link button inside
 * keeps its own link.
 *
 * Any page of the site or any address. When the chosen page has an Accordion, "Open an accordion item" lists its
 * items: the page then scrolls to the Accordion and opens that one (components/accordion-link.js).
 *
 * Written with createElement (no JSX), like the other files here.
 */
import { createElement as h } from '@wordpress/element';
import * as blockEditor from '@wordpress/block-editor';
import { PanelBody, SelectControl, Spinner } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { parse } from '@wordpress/blocks';
import { decodeEntities } from '@wordpress/html-entities';

const { InspectorControls } = blockEditor;
const LinkControl = blockEditor.LinkControl || blockEditor.__experimentalLinkControl;

// WordPress's link box is made for a popover, wider than the sidebar
const FIT = '.components-panel__body .block-editor-link-control { min-width: 0; margin: 0 -16px; } .components-panel__body .block-editor-link-control__field { min-width: 0 !important; }';

const plain = (html) => {
  const text = new DOMParser().parseFromString(String(html ?? ''), 'text/html').body.textContent;
  return text.replace(/\s+/g, ' ').trim();
};

/** The titles of every Accordion item in some blocks, in order. */
function itemTitles(blocks) {
  return blocks.flatMap((block) => (block.name === 'core/accordion-heading'
    ? [plain(block.attributes.title)]
    : itemTitles(block.innerBlocks || []))).filter(Boolean);
}

export function PanelLink({ attributes, setAttributes }) {
  const link = attributes.panelLink || {};

  const { items, loading } = useSelect((select) => {
    if (!link.id || !link.type) return { items: [], loading: false };
    const post = select(coreStore).getEntityRecord('postType', link.type, link.id);
    const raw = post?.content?.raw;
    return { items: raw, loading: post === undefined };
  }, [link.id, link.type]);
  const titles = typeof items === 'string' && items.includes('wp:accordion') ? itemTitles(parse(items)) : [];
  const missing = link.item && !loading && !titles.includes(link.item);

  const choose = (next) => setAttributes({
    panelLink: {
      url: next.url,
      title: next.title || '',
      // a page or post of the site; anything else (an address, a category) is kept as an address only
      ...(next.kind === 'post-type' && next.id ? { id: Number(next.id), type: next.type } : {}),
      // same page as before: keep the accordion item
      ...(link.item && link.id && Number(next.id) === link.id && next.url === link.url ? { item: link.item } : {}),
    },
  });

  return h(InspectorControls, null,
    h(PanelBody, { title: 'Panel link', initialOpen: true },
      h('style', null, FIT),
      h('p', { style: { marginTop: 0 } }, 'Where a click on the photo or the phrase goes. The project link keeps its own link.'),
      h(LinkControl, {
        key: link.url || 'none',
        value: link.url ? { url: link.url, title: decodeEntities(link.title || link.url), id: link.id, type: link.type, kind: link.id ? 'post-type' : undefined } : undefined,
        settings: [],
        forceIsEditingLink: !link.url,
        onChange: choose,
        onRemove: () => setAttributes({ panelLink: {} }),
      }),
      loading && h(Spinner),
      (titles.length > 0 || missing) && h(SelectControl, {
        label: 'Open an accordion item',
        help: missing
          ? 'This item is no longer on the page (its title may have changed). Choose it again.'
          : 'The page scrolls down to the accordion and opens this item.',
        value: link.item || '',
        options: [
          { value: '', label: 'None: open the page at the top' },
          ...(missing ? [{ value: link.item, label: `${link.item} (not found)` }] : []),
          ...titles.map((title) => ({ value: title, label: title })),
        ],
        onChange: (item) => {
          const { item: _, ...rest } = link;
          setAttributes({ panelLink: item ? { ...rest, item } : rest });
        },
        __next40pxDefaultSize: true,
        __nextHasNoMarginBottom: true,
      })));
}
