/*
 * Query Loop → "Choose posts" panel (e.g. the News carousel). Two ways to fill the loop:
 *
 * - Latest posts (default): the latest posts, with a tick box each. Untick a post to hide it; the next one takes its
 *   place. Saved in core's own `query.exclude` (the front end and the editor preview already honour it).
 * - Only the posts I pick: search, add, reorder and remove posts by hand. Saved as `query.include` (post ids, in
 *   order) with `query.orderby: 'include'`; the editor preview passes both straight to the REST API (core spreads
 *   unknown query keys into its request), and app/blocks.php turns them into post__in on the front end.
 *
 * Only for loops with their own query (not "Inherit query from template"). Written with createElement (no JSX).
 */
import { createElement as h, Fragment, useState } from '@wordpress/element';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RadioControl, CheckboxControl, SearchControl, Button, Notice, Spinner } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import { dateI18n } from '@wordpress/date';

const LATEST = 20;          // how many recent posts the "Latest posts" list offers
const FIELDS = 'id,title,date';
const title = (post) => decodeEntities(post?.title?.rendered || '') || `#${post?.id}`;
const day = (post) => (post?.date ? dateI18n('d.m.y', post.date) : '');

function Row({ post, children }) {
  return h('div', { style: { display: 'flex', alignItems: 'center', gap: 4, padding: '6px 0', borderTop: '1px solid #eee' } },
    h('span', { style: { flex: 1, minWidth: 0 } },
      h('span', { style: { display: 'block', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } }, title(post)),
      h('span', { style: { color: '#757575', fontSize: 12 } }, day(post))),
    children);
}

export function QueryPosts({ attributes, setAttributes }) {
  const query = attributes.query || {};
  const postType = query.postType || 'post';
  const picking = Array.isArray(query.include);
  const include = picking ? query.include : [];
  const exclude = query.exclude || [];
  const [search, setSearch] = useState('');

  const setQuery = (patch) => {
    const next = { ...query, ...patch };
    Object.keys(next).forEach((k) => next[k] === undefined && delete next[k]);
    setAttributes({ query: next });
  };

  const { latest, picked, found } = useSelect((select) => {
    const { getEntityRecords } = select(coreStore);
    const base = { status: 'publish', _fields: FIELDS };
    return {
      latest: picking ? null : getEntityRecords('postType', postType, { ...base, per_page: LATEST, orderby: 'date', order: 'desc' }),
      picked: picking && include.length ? getEntityRecords('postType', postType, { ...base, include, per_page: include.length, orderby: 'include' }) : [],
      found: picking && search.trim() ? getEntityRecords('postType', postType, { ...base, search: search.trim(), per_page: 10, exclude: include }) : null,
    };
  }, [picking, postType, search, include.join(',')]);

  const mode = h(RadioControl, {
    label: 'Posts in this loop',
    selected: picking ? 'pick' : 'latest',
    options: [
      { label: 'Latest posts (untick any to hide them)', value: 'latest' },
      { label: 'Only the posts I pick', value: 'pick' },
    ],
    onChange: (value) => {
      if (value === 'pick') {
        // start from what the loop shows now; remember the number of latest posts for switching back
        const now = (latest || []).filter((p) => !exclude.includes(p.id)).slice(0, query.perPage || 6).map((p) => p.id);
        setQuery({ include: now, orderby: 'include', perPage: Math.max(1, now.length), latestPerPage: query.perPage || 6, exclude: undefined });
      } else {
        setQuery({ include: undefined, orderby: undefined, perPage: query.latestPerPage || 6, latestPerPage: undefined });
      }
    },
  });

  let body;
  if (!picking) {
    const shown = (query.perPage || 6);
    let visible = 0;
    body = h(Fragment, null,
      h('p', { style: { color: '#757575', margin: '0 0 8px' } }, `The loop shows the first ${shown} ticked posts. Unticked posts never show; the next one takes their place.`),
      latest === null ? h(Spinner) : latest.map((post) => {
        const on = !exclude.includes(post.id);
        if (on) visible++;
        return h(Row, { key: post.id, post },
          on && visible <= shown && h('span', { style: { fontSize: 11, color: '#1e4db2', whiteSpace: 'nowrap' } }, 'in the loop'),
          h(CheckboxControl, {
            label: '', 'aria-label': `Show ${title(post)}`, checked: on, __nextHasNoMarginBottom: true,
            onChange: (show) => setQuery({ exclude: show ? exclude.filter((id) => id !== post.id) : [...exclude, post.id] }),
          }));
      }),
      exclude.length > 0 && h(Button, { variant: 'link', onClick: () => setQuery({ exclude: [] }), style: { marginTop: 8 } }, `Show all again (${exclude.length} hidden)`));
  } else {
    const move = (i, d) => {
      const next = [...include];
      [next[i], next[i + d]] = [next[i + d], next[i]];
      setQuery({ include: next });
    };
    const setInclude = (ids) => setQuery({ include: ids, perPage: Math.max(1, ids.length) });
    const byId = Object.fromEntries((picked || []).map((p) => [p.id, p]));
    body = h(Fragment, null,
      include.length === 0 && h(Notice, { status: 'warning', isDismissible: false }, 'Pick at least one post. Until then the loop shows the latest posts.'),
      include.map((id, i) => h(Row, { key: id, post: byId[id] || { id } },
        h(Button, { icon: 'arrow-up-alt2', label: 'Move up', size: 'small', disabled: i === 0, onClick: () => move(i, -1) }),
        h(Button, { icon: 'arrow-down-alt2', label: 'Move down', size: 'small', disabled: i === include.length - 1, onClick: () => move(i, 1) }),
        h(Button, { icon: 'no-alt', label: 'Remove', size: 'small', isDestructive: true, onClick: () => setInclude(include.filter((x) => x !== id)) }))),
      h('div', { style: { marginTop: 16 } },
        h(SearchControl, { label: 'Add a post', value: search, onChange: setSearch, placeholder: 'Search posts…', __nextHasNoMarginBottom: true }),
        found === null ? null : found.length === 0
          ? h('p', { style: { color: '#757575' } }, 'No posts found.')
          : found.map((post) => h(Row, { key: post.id, post },
            h(Button, { variant: 'secondary', size: 'small', onClick: () => { setInclude([...include, post.id]); setSearch(''); } }, 'Add')))));
  }

  return h(InspectorControls, null,
    h(PanelBody, { title: 'Choose posts', initialOpen: picking || exclude.length > 0 }, mode, body));
}
