<?php

/**
 * Sites (0.9.0): a site is a campus with several projects (buildings) on it, e.g. Brighton College. Post type `site`,
 * one page each at /sites/<slug>/ (template single-site: blocks only; its own blocks come later, Figma "Site Page"),
 * with Related at the end once "Sites" is ticked in Codigo Theme settings → Related.
 *
 * The link (one site per project, many projects per site), editable on both sides and always in step:
 * - the project's "Site" field (app/Fields/ProjectSite.php, post meta `site` = the site's id) is the only stored
 *   value;
 * - the site's "Projects on this site" field (app/Fields/SiteProjects.php) is built from it when the site is opened
 *   (acf/load_value), and saving it writes the site into the ticked projects and takes it out of the removed ones
 *   (acf/update_value). A project added to one site thereby leaves the site it was on.
 *
 * Work page → View → Sites (app/work.php, query.scWork = 'sites'): one row per site with published projects, in the
 * order dragged in the Sites list (menu order); its projects in a sideways row (query.scWork = 'site-row').
 *
 * Site page (0.9.1): "Site projects" (core Query Loop variation, query.scSite = 'projects'): the published projects
 * on the site being shown, in the block's Sort (0.9.6, query.scSort, one of the Work page's sorts; default newest
 * first: Completion Date, then title).
 */

namespace App;

add_action('init', function () {
    register_post_type('site', [
        'labels' => [
            'name' => __('Sites', 'sage'),
            'singular_name' => __('Site', 'sage'),
            'add_new_item' => __('Add New Site', 'sage'),
            'edit_item' => __('Edit Site', 'sage'),
            'all_items' => __('All Sites', 'sage'),
            'search_items' => __('Search Sites', 'sage'),
            'not_found' => __('No sites found', 'sage'),
        ],
        'description' => __('Campuses with several projects on them. The excerpt is the short text shown when its row is hovered on the Work page (View → Sites).', 'sage'),
        'public' => true,
        'has_archive' => false,          // the Work page lists them (View → Sites)
        'rewrite' => ['slug' => 'sites', 'with_front' => false],
        'menu_icon' => 'dashicons-location-alt',
        'menu_position' => 21,           // after Projects
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields', 'page-attributes'],
        'show_in_rest' => true,
    ]);
}, 0);

// The new /sites/ addresses: rewrite rules rebuilt once
add_action('init', function () {
    if (get_option('sc_sites_rewrite') !== '1') {
        flush_rewrite_rules(false);
        update_option('sc_sites_rewrite', '1');
    }
}, 99);

/** The site a project is on (0 = none). */
function project_site(int $project_id): int
{
    $site = (int) get_post_meta($project_id, 'site', true);

    return $site && get_post_type($site) === 'site' ? $site : 0;
}

/**
 * The projects on a site, in one of the Work page's orders (WORK_SORTS; default newest first: Completion Date, then
 * title). 'featured' = the order dragged in the Projects list.
 *
 * @return int[]
 */
function site_projects(int $site_id, string $status = 'any', string $sort = SITE_PROJECTS_SORT): array
{
    if (! $site_id) {
        return [];
    }
    $ids = get_posts([
        'post_type' => 'project',
        'post_status' => $status,
        'numberposts' => -1,
        'fields' => 'ids',
        'meta_query' => [['key' => 'site', 'value' => (string) $site_id]],
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],   // 'featured'
        'suppress_filters' => true,
    ]);

    return work_sort_ids(array_map('intval', $ids), site_projects_sort($sort));
}

/** "Site projects" default order: newest first */
const SITE_PROJECTS_SORT = 'year-desc';

/** A valid "Site projects" order (one of WORK_SORTS), else the default */
function site_projects_sort(?string $sort): string
{
    return is_string($sort) && isset(WORK_SORTS[$sort]) ? $sort : SITE_PROJECTS_SORT;
}

/**
 * The sites with published projects, in the order dragged in the Sites list.
 *
 * @return int[]
 */
function sites_with_projects(): array
{
    global $wpdb;

    $ids = $wpdb->get_col(
        "SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = 'site' AND p.post_type = 'project' AND p.post_status = 'publish' AND pm.meta_value <> ''"
    );
    if (! $ids) {
        return [];
    }

    return array_map('intval', get_posts([
        'post_type' => 'site',
        'post_status' => 'publish',
        'numberposts' => -1,
        'fields' => 'ids',
        'post__in' => array_map('intval', $ids),
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
        'suppress_filters' => true,
    ]));
}

/*
|--------------------------------------------------------------------------
| The two fields in step
|--------------------------------------------------------------------------
*/

// Opening a site: its projects are the ones whose "Site" is this site
add_filter('acf/load_value/name=site_projects', function ($value, $post_id) {
    return is_numeric($post_id) && get_post_type((int) $post_id) === 'site'
        ? array_map('strval', site_projects((int) $post_id))
        : $value;
}, 10, 2);

// Saving a site: the ticked projects get this site (leaving any other), the removed ones lose it. Nothing is kept on
// the site itself.
add_filter('acf/update_value/name=site_projects', function ($value, $post_id, $field) {
    if (! is_numeric($post_id) || get_post_type((int) $post_id) !== 'site') {
        return $value;
    }
    $site = (int) $post_id;
    $wanted = array_map('intval', array_filter((array) $value));
    $before = site_projects($site);

    foreach (array_diff($wanted, $before) as $project) {
        if (get_post_type($project) === 'project') {
            update_post_meta($project, 'site', (string) $site);
            update_post_meta($project, '_site', 'field_project_site_site');
        }
    }
    foreach (array_diff($before, $wanted) as $project) {
        delete_post_meta($project, 'site');
    }

    return null;   // not stored on the site: the projects hold the link
}, 10, 3);

/*
|--------------------------------------------------------------------------
| Site page: "Site projects" lists the site's projects
|--------------------------------------------------------------------------
| The site is the post being shown (the postId context every block on a page gets; the Post Template keeps it since
| 0.9.0). In the editor (0.9.5) the preview asks the REST API with scSite = 'projects' and scSiteId = the site being
| edited (resources/js/filters/post-template.site-projects.edit.js), answered below with the same projects.
*/
add_filter('query_loop_block_query_vars', function (array $query, $block) {
    if (! $block instanceof \WP_Block || ($block->context['query']['scSite'] ?? '') !== 'projects') {
        return $query;
    }
    $site = (int) ($block->context['postId'] ?? 0) ?: (int) get_queried_object_id();
    $sort = site_projects_sort($block->context['query']['scSort'] ?? null);
    $ids = get_post_type($site) === 'site' ? site_projects($site, 'publish', $sort) : [];
    unset($query['post__not_in'], $query['tax_query'], $query['meta_key'], $query['meta_query']);

    return array_merge($query, [
        'post_type' => 'project',
        'post__in' => $ids ?: [0],
        'orderby' => 'post__in',
        'ignore_custom_sort' => true,   // the post-type ordering plugin would put menu order back
        'ignore_sticky_posts' => true,
        'posts_per_page' => max(1, count($ids)),
        'offset' => 0,
        'paged' => 1,
    ]);
}, 20, 2);

// The editor's preview of "Site projects": the edited site's published projects, newest first
add_filter('rest_project_query', function (array $args, \WP_REST_Request $request) {
    if ($request->get_param('scSite') !== 'projects') {
        return $args;
    }
    $site = (int) $request->get_param('scSiteId');
    $ids = get_post_type($site) === 'site' ? site_projects($site, 'publish', site_projects_sort($request->get_param('scSort'))) : [];
    unset($args['post__not_in'], $args['tax_query'], $args['meta_key'], $args['meta_query']);

    return array_merge($args, [
        'post_status' => 'publish',
        'post__in' => $ids ?: [0],
        'orderby' => 'post__in',
        'ignore_custom_sort' => true,   // the post-type ordering plugin would put menu order back (it did, 14 Dec)
        'posts_per_page' => max(1, count($ids)),
        'offset' => 0,
        'paged' => 1,
        'ignore_sticky_posts' => true,
    ]);
}, 10, 2);

/*
|--------------------------------------------------------------------------
| Work page → Sites: "+ Find out more" under the site's text
|--------------------------------------------------------------------------
*/

// The Read More block in a Sites row gets the site's drawn "+" link look (.more, globals.pcss): the words in a span
add_filter('render_block_core/read-more', function (string $html, array $block) {
    if (! str_contains($block['attrs']['className'] ?? '', 'work-site-more')) {
        return $html;
    }

    return (string) preg_replace_callback('#^(\s*<a\b[^>]*class=")([^"]*)("[^>]*>)(.*?)(<span class="screen-reader-text">.*)?(</a>\s*)$#s', fn ($m) => $m[1].$m[2].' more'.$m[3].'<span>'.trim($m[4]).'</span>'.($m[5] ?? '').$m[6], $html, 1);
}, 10, 2);
