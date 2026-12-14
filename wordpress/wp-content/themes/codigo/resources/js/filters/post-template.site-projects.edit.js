/*
 * "Site projects" (query.scSite = 'projects') in the editor: the preview shows the same projects as the page.
 *
 * The Post Template's preview asks the REST API for its posts with the Query Loop's settings (its `query` context),
 * and core passes keys it doesn't know (here scSite) straight into that request. The request doesn't say which site
 * is being edited, so this hands the Post Template a copy of the query with the edited post's id added (scSiteId,
 * from the postId context); app/sites.php (rest_project_query) then returns that site's published projects, newest
 * first, as on the page. Nothing is saved: the block's own attributes don't change.
 * (Checked in the editor, 14 Dec: the request then carries scSite and scSiteId.)
 */
import { createHigherOrderComponent } from '@wordpress/compose';
import { createElement as h } from '@wordpress/element';

export const hook = 'editor.BlockEdit';
export const name = 'sc/site-projects-preview';

export const callback = createHigherOrderComponent(
  (BlockEdit) => (props) => {
    const query = props.context?.query;
    if (props.name !== 'core/post-template' || query?.scSite !== 'projects') return h(BlockEdit, props);

    return h(BlockEdit, { ...props, context: { ...props.context, query: { ...query, scSiteId: props.context.postId || 0 } } });
  },
  'withSiteProjectsPreview'
);
