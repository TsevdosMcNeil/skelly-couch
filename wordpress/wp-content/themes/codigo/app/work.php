<?php

/**
 * The Work page (Figma: Project Page — Grid / List / Sites / Collaborations): a normal Page built from blocks, at /work/ (template
 * "Blocks only"). The projects' own pages stay at /work/<project>/ (post type `project`, app/post-types.php).
 *
 * - Index bar (ACF block, app/Blocks/IndexBar.php): "View · Sort · Filter", sticky at the top. Hovering it opens the
 *   three lists together and pushes the projects down so they stay visible (George). Filter = one sector, refined by
 *   any number of its sub-sectors.
 * - Project grid (core Query Loop variation, query.scWork = 'grid'): 12 at a time, one big and two small tiles a
 *   row, the big one moving left → middle → right → middle; "View more work" adds the next 12.
 * - Project list (core Query Loop variation, query.scWork = 'list'): every project, one row each (Project, Year,
 *   Location, Sector, Lead Architect); the column titles sort; the hovered row turns blue and the project's image
 *   follows the cursor (components/work-index.js).
 * - Project sites (core Query Loop variation, query.scWork = 'sites', 0.9.0): one row per site (post type `site`,
 *   app/sites.php) with published projects, in the Sites list's dragged order: the name, on hover the row turns blue
 *   and the site's excerpt and "+ Find out more" (its page) fade in; its projects sideways (a Query Loop inside,
 *   query.scWork = 'site-row', limited here to the row's site). No Filter there either.
 * - Project collaborations (core Terms Query variation, termQuery.scWork = 'collaborations', 0.8.5): one row per
 *   collaborator with projects, in the order dragged in Projects → Collaborators (Taxonomy Terms Order plugin):
 *   the name, its Description on hover, and its projects in a sideways carousel (a Query Loop inside the Term
 *   Template, query.scWork = 'collab', limited here to the row's collaborator). The Index bar has no Filter there.
 * - Everything is in the address, so it can be linked to and works without JavaScript:
 *   /work/?view=list&sort=year-desc&sector=arts-culture&sub=museum,gallery. Only the view in use is rendered.
 *   components/work-index.js follows the links without reloading the page.
 *
 * Project data: taxonomies Sector (hierarchical: the Filter's sectors, their children are the sub-sectors) and
 * Collaborators (slug `architect`; 0.8.5 renamed from Architects); fields in "Project details"
 * (app/Fields/ProjectDetails.php, post meta `architect`, `client`, `year`, `value`, `area`, `location`), also shown
 * on the project page by the Facts block; "Featured" = the order set by dragging in the Projects list (menu
 * order). The list's Lead Architect = the Architect field, else the collaborators.
 * Look: pcss/blocks/work.pcss.
 */

namespace App;

/** The views the Index bar can offer, in the order of the View menu (Figma) */
const WORK_VIEWS = ['grid' => 'Grid', 'list' => 'List', 'sites' => 'Sites', 'collaborations' => 'Collaborations'];

/** Views without the Filter (their rows are the grouping) */
const WORK_UNFILTERED = ['sites', 'collaborations'];

/** Query Loops inside a view's rows: a Collaborations row's projects, a Sites row's projects */
const WORK_ROWS = ['collab', 'site-row'];

/** The Sort menu (Figma). "title" / "year" are also the list's Project / Year columns. */
const WORK_SORTS = ['featured' => 'Featured', 'title' => 'A–Z', 'title-desc' => 'Z–A', 'year-desc' => 'Newest–Oldest', 'year' => 'Oldest–Newest'];

/** The list's columns: what each sorts by, and its title. */
const WORK_COLUMNS = ['title' => 'Project', 'year' => 'Year', 'location' => 'Location', 'sector' => 'Sector', 'architect' => 'Lead Architect'];

/*
|--------------------------------------------------------------------------
| Data: taxonomies, fields in the REST API (block bindings), "Featured" order, the grid image
|--------------------------------------------------------------------------
| Not in the address bar on their own (query_var / rewrite off): /work/?sector=… is the Work page's filter, not a
| term archive. They are "publicly queryable" only because the Post Terms block prints nothing for other taxonomies;
| a term's own address (?taxonomy=sector&term=…) goes to the filtered Work page (below).
*/
add_action('init', function () {
    $common = [
        'public' => true,
        'publicly_queryable' => true,
        'query_var' => false,
        'rewrite' => false,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'show_in_nav_menus' => false,
        'show_tagcloud' => false,
    ];

    register_taxonomy('sector', ['project'], $common + [
        'hierarchical' => true,
        'labels' => [
            'name' => __('Sectors', 'sage'),
            'singular_name' => __('Sector', 'sage'),
            'all_items' => __('All Sectors', 'sage'),
            'parent_item' => __('Sector (leave empty for a sector; choose one for a sub-sector)', 'sage'),
            'parent_item_colon' => __('Sector:', 'sage'),
            'add_new_item' => __('Add New Sector', 'sage'),
            'edit_item' => __('Edit Sector', 'sage'),
            'search_items' => __('Search Sectors', 'sage'),
            'not_found' => __('No sectors found', 'sage'),
            'menu_name' => __('Sectors', 'sage'),
        ],
        'description' => __('The Work page’s Filter: the sectors, and under each its sub-sectors (e.g. Arts + Culture → Museum, Gallery, Theatre).', 'sage'),
    ]);

    register_taxonomy('architect', ['project'], $common + [
        // Hierarchical (0.8.7) so the Taxonomy Terms Order plugin can sort it by dragging (it lists only
        // hierarchical taxonomies); collaborators stay top-level. In the editor: a list of tick boxes, like Sectors.
        'hierarchical' => true,
        // The slug stays `architect` (0.8.5 renamed the labels only, so the terms and their links are kept)
        'labels' => [
            'name' => __('Collaborators', 'sage'),
            'singular_name' => __('Collaborator', 'sage'),
            'all_items' => __('All Collaborators', 'sage'),
            'parent_item' => __('Parent Collaborator (leave empty)', 'sage'),
            'parent_item_colon' => __('Parent Collaborator:', 'sage'),
            'add_new_item' => __('Add New Collaborator', 'sage'),
            'new_item_name' => __('New Collaborator name', 'sage'),
            'edit_item' => __('Edit Collaborator', 'sage'),
            'search_items' => __('Search Collaborators', 'sage'),
            'separate_items_with_commas' => __('Separate collaborators with commas', 'sage'),
            'choose_from_most_used' => __('Choose from the collaborators used most', 'sage'),
            'not_found' => __('No collaborators found', 'sage'),
            'menu_name' => __('Collaborators', 'sage'),
        ],
        'description' => __('Who the project was made with. Each collaborator with projects is a row of the Work page’s Collaborations view, in the order dragged here; its Description shows when the row is hovered.', 'sage'),
    ]);

    // Project details (core/post-meta block bindings need them in the REST API)
    foreach (['architect', 'client', 'year', 'value', 'area', 'location'] as $key) {
        register_post_meta('project', $key, ['type' => 'string', 'single' => true, 'show_in_rest' => true]);
    }

    // "Featured" = the order set by dragging in the Projects list; the Order box lets it be typed too
    add_post_type_support('project', 'page-attributes');
}, 0);

/**
 * A project without a featured image shows its Project Hero image (saved as post meta), then the default image
 * from the theme settings (app/settings.php, priority 10). Front end only, like the default image.
 */
add_filter('post_thumbnail_id', function ($id, $post) {
    if ($id || is_admin() || (function_exists('wp_is_serving_rest_request') && wp_is_serving_rest_request())) {
        return $id;
    }

    $post = get_post($post);
    if (! $post || $post->post_type !== 'project') {
        return $id;
    }

    $hero = hero_image($post->ID);   // 0.11.1: the block's choice ("Featured image" has none to give here)

    return $hero ?: $id;
}, 5, 2);

/*
|--------------------------------------------------------------------------
| Term order: the order dragged in the admin lists (Taxonomy Terms Order plugin)
|--------------------------------------------------------------------------
| The plugin adds a `term_order` column to the terms table. get_terms(['orderby' => 'term_order']) only works with
| object_ids (it means the order in term_relationships), so without them it is pointed at that column; without the
| plugin (no column), terms come by name.
*/
function work_has_term_order(): bool
{
    static $has = null;
    if ($has === null) {
        global $wpdb;
        $has = (bool) $wpdb->get_var("SHOW COLUMNS FROM {$wpdb->terms} LIKE 'term_order'");
    }

    return $has;
}

add_filter('get_terms_orderby', function ($orderby, $args) {
    if (($args['orderby'] ?? '') !== 'term_order' || ! empty($args['object_ids'])) {
        return $orderby;
    }

    return work_has_term_order() ? 't.term_order' : 't.name';
}, 20, 2);

/*
|--------------------------------------------------------------------------
| The state in the address: view, sort, sector, sub-sectors
|--------------------------------------------------------------------------
*/

/**
 * What the Work page shows, from the address. Unknown values are ignored.
 *
 * @return array{view: string, sort: string, sector: string, sub: string[]}
 */
function work_state(): array
{
    static $state = null;

    if ($state !== null) {
        return $state;
    }

    $get = fn (string $key) => isset($_GET[$key]) ? sanitize_text_field(wp_unslash((string) $_GET[$key])) : '';

    $view = $get('view');
    $view = isset(WORK_VIEWS[$view]) ? $view : 'grid';

    $sort = $get('sort');
    $sort = work_sort_valid($sort) ? $sort : '';

    $sector = '';
    $sub = [];
    // No Filter in Collaborations: its rows show every project
    $term = $get('sector') !== '' && ! in_array($view, WORK_UNFILTERED, true) ? get_term_by('slug', sanitize_title($get('sector')), 'sector') : null;
    if ($term instanceof \WP_Term && ! $term->parent) {
        $sector = $term->slug;
        $children = wp_list_pluck(work_subsectors($term->term_id), 'slug');
        $sub = array_values(array_intersect($children, array_map('sanitize_title', explode(',', $get('sub')))));
    }

    return $state = ['view' => $view, 'sort' => $sort, 'sector' => $sector, 'sub' => $sub];
}

/** Is this a sort the page knows? ("featured", or a column, optionally "-desc") */
function work_sort_valid(string $sort): bool
{
    return $sort === 'featured' || isset(WORK_COLUMNS[preg_replace('/-desc$/', '', $sort)]);
}

/** Each view's own order when the address names none (Figma: the grid in its featured order, the list by year). */
function work_default_sort(string $view): string
{
    return $view === 'list' ? 'year-desc' : 'featured';
}

/** The order in use. */
function work_sort(): string
{
    $state = work_state();

    return $state['sort'] ?: work_default_sort($state['view']);
}

/**
 * A sort as [what, direction], e.g. 'year-desc' → ['year', 'desc'].
 *
 * @return array{0: string, 1: string}
 */
function work_sort_parts(string $sort): array
{
    return str_ends_with($sort, '-desc') ? [substr($sort, 0, -5), 'desc'] : [$sort, 'asc'];
}

/** The page the projects are listed on: this page, or /work/. */
function work_base_url(): string
{
    $id = is_page() ? (int) get_queried_object_id() : 0;

    return $id ? (string) get_permalink($id) : home_url('/work/');
}

/**
 * The Work page's address for the current state with some of it changed, e.g. work_url(['view' => 'list']).
 * Defaults are left out; the grid's page number always starts again.
 */
function work_url(array $changes = []): string
{
    $state = array_merge(work_state(), $changes);
    $args = [];

    if ($state['view'] !== 'grid') {
        $args['view'] = $state['view'];
    }
    if ($state['sort'] !== '' && $state['sort'] !== work_default_sort($state['view'])) {
        $args['sort'] = $state['sort'];
    }
    if ($state['sector'] !== '') {
        $args['sector'] = $state['sector'];
        if ($state['sub']) {
            $args['sub'] = implode(',', $state['sub']);
        }
    }

    return add_query_arg($args, work_base_url());
}

/*
|--------------------------------------------------------------------------
| Sectors and projects
|--------------------------------------------------------------------------
*/

/**
 * The Filter's sectors: top-level Sector terms that have published projects (theirs or their sub-sectors').
 * In the order dragged in Projects → Sectors (by name without the Taxonomy Terms Order plugin).
 *
 * @return \WP_Term[]
 */
function work_sectors(): array
{
    $terms = get_terms(['taxonomy' => 'sector', 'hide_empty' => false, 'pad_counts' => true, 'orderby' => 'term_order']);
    if (is_wp_error($terms)) {
        return [];
    }

    return array_values(array_filter($terms, fn ($term) => ! $term->parent && $term->count > 0));
}

/**
 * A sector's sub-sectors that have published projects.
 *
 * @return \WP_Term[]
 */
function work_subsectors(int $sector_id): array
{
    $terms = get_terms(['taxonomy' => 'sector', 'parent' => $sector_id, 'hide_empty' => true, 'orderby' => 'term_order']);

    return is_wp_error($terms) ? [] : array_values($terms);
}

/**
 * A project's sectors as shown in the list: the top-level sectors (a project in "Museum" shows "Arts + Culture").
 *
 * @return string[]
 */
function work_sector_names(int $post_id): array
{
    $terms = get_the_terms($post_id, 'sector');
    if (! is_array($terms)) {
        return [];
    }

    $names = [];
    foreach ($terms as $term) {
        $ancestors = get_ancestors($term->term_id, 'sector', 'taxonomy');
        $top = $ancestors ? get_term((int) end($ancestors), 'sector') : $term;
        if ($top instanceof \WP_Term) {
            $names[$top->term_id] = html_entity_decode($top->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    }

    return array_values($names);
}

/**
 * A project's terms of a taxonomy, as plain text names.
 *
 * @return string[]
 */
function work_term_names(int $post_id, string $taxonomy): array
{
    $terms = get_the_terms($post_id, $taxonomy);

    return is_array($terms) ? array_map(fn ($t) => html_entity_decode($t->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $terms) : [];
}

/** The list's Lead Architect: the "Architect" field, else the project's collaborators. */
function work_lead_architect(int $post_id): string
{
    $field = trim((string) get_post_meta($post_id, 'architect', true));

    return $field !== '' ? $field : implode(', ', work_term_names($post_id, 'architect'));
}

/**
 * The projects the page shows (filter applied), in the order in use.
 *
 * @return int[]
 */
function work_ids(): array
{
    static $ids = null;

    if ($ids !== null) {
        return $ids;
    }

    $state = work_state();
    $args = [
        'post_type' => 'project',
        'post_status' => 'publish',
        'numberposts' => -1,
        'fields' => 'ids',
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
        // Our order exactly (the ordering plugin only sets menu_order, which is used here)
        'suppress_filters' => true,
    ];
    if ($state['sector'] !== '') {
        $args['tax_query'] = [[
            'taxonomy' => 'sector',
            'field' => 'slug',
            'terms' => $state['sub'] ?: [$state['sector']],
            'include_children' => true,
        ]];
    }

    return $ids = work_sort_ids(array_map('intval', get_posts($args)), work_sort());
}

/**
 * Projects in the given order. "featured" keeps the menu order; the others sort by the column, projects without a
 * value last; equal values by title.
 *
 * @param int[] $ids
 * @return int[]
 */
function work_sort_ids(array $ids, string $sort): array
{
    [$key, $dir] = work_sort_parts($sort);
    if ($key === 'featured' || count($ids) < 2) {
        return $ids;
    }

    _prime_post_caches($ids, false, true);
    update_object_term_cache($ids, 'project');

    $plain = fn (string $text) => remove_accents(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $rows = array_map(fn ($id) => [
        'id' => $id,
        'title' => $plain(get_the_title($id)),
        'value' => match ($key) {
            'title' => $plain(get_the_title($id)),
            'year' => (string) get_post_meta($id, 'year', true),
            'location' => $plain((string) get_post_meta($id, 'location', true)),
            'sector' => $plain(implode(', ', work_sector_names($id))),
            'architect' => $plain(work_lead_architect($id)),
            default => '',
        },
    ], $ids);

    usort($rows, function ($a, $b) use ($key, $dir) {
        $emptyA = trim($a['value']) === '';
        $emptyB = trim($b['value']) === '';
        if ($emptyA !== $emptyB) {
            return $emptyA ? 1 : -1;   // no value: last, whichever the direction
        }
        $order = $key === 'year' ? ((int) $a['value'] <=> (int) $b['value']) : strnatcasecmp($a['value'], $b['value']);
        if ($dir === 'desc') {
            $order = -$order;
        }

        return $order ?: strnatcasecmp($a['title'], $b['title']);
    });

    return array_column($rows, 'id');
}

/*
|--------------------------------------------------------------------------
| The Index bar's menus (app/Blocks/IndexBar.php, views/blocks/index-bar.blade.php)
|--------------------------------------------------------------------------
*/

/**
 * The menus as [key, label, items, has_choice], items as [label, url, current] (Filter's items also slug and
 * has_subs). The Filter's fourth column is 'sub': "Clear" ('clear' = its address), 'groups' (each sector's
 * sub-sectors, by sector slug) and 'chosen' (the chosen sector's slug, or '').
 *
 * @param string[] $views Views to offer (keys of WORK_VIEWS)
 * @param string[] $sorts Sorts to offer (keys of WORK_SORTS)
 */
function work_menus(array $views, array $sorts): array
{
    $state = work_state();
    $sort = work_sort();
    $menu = fn (string $key, string $label, array $items, ?bool $choice = null) => [
        'key' => $key,
        'label' => $label,
        'items' => $items,
        'has_choice' => $choice ?? (bool) array_filter(array_column($items, 'current')),
    ];

    $viewItems = [];
    foreach (array_intersect(array_keys(WORK_VIEWS), $views) as $view) {
        // Changing the view keeps the filter (not into Collaborations, which has none); the order goes back to the new
        // view's own unless one was chosen
        $changes = in_array($view, WORK_UNFILTERED, true) ? ['view' => $view, 'sector' => '', 'sub' => []] : ['view' => $view];
        $viewItems[] = ['label' => __(WORK_VIEWS[$view], 'sage'), 'url' => work_url($changes), 'current' => $state['view'] === $view, 'view' => true];
    }

    $sortItems = [];
    foreach (array_intersect(array_keys(WORK_SORTS), $sorts) as $key) {
        $sortItems[] = ['label' => __(WORK_SORTS[$key], 'sage'), 'url' => work_url(['sort' => $key]), 'current' => $sort === $key];
    }

    // Sectors, and every sector's sub-sectors: hovering a sector shows its sub-sectors in the fourth column before
    // it is chosen (Figma prototype); the chosen sector's show when nothing is hovered
    $sectorItems = [];
    $groups = [];
    $filtered = ! in_array($state['view'], WORK_UNFILTERED, true);
    foreach ($filtered ? work_sectors() : [] as $term) {
        $on = $term->slug === $state['sector'];
        $subItems = [];
        foreach (work_subsectors($term->term_id) as $child) {
            $subOn = $on && in_array($child->slug, $state['sub'], true);
            $next = ! $on ? [$child->slug] : ($subOn ? array_values(array_diff($state['sub'], [$child->slug])) : array_merge($state['sub'], [$child->slug]));
            $subItems[] = [
                'label' => html_entity_decode($child->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                // In the chosen sector: add / remove it; in another one: choose that sector with this sub-sector
                'url' => work_url(['sector' => $term->slug, 'sub' => $next]),
                'current' => $subOn,
            ];
        }
        if ($subItems) {
            $groups[$term->slug] = $subItems;
        }
        $sectorItems[] = [
            'label' => html_entity_decode($term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            // A sector: show it (its sub-sectors start unchosen); the chosen one again: show everything
            'url' => work_url(['sector' => $on ? '' : $term->slug, 'sub' => []]),
            'current' => $on,
            'slug' => $term->slug,
            'has_subs' => (bool) $subItems,
        ];
    }

    // The fourth column: "Clear" on the words' line, then the sub-sectors of one sector (faded until chosen, Figma)
    $sub = $sectorItems ? [
        'key' => 'sub',
        'label' => __('Clear', 'sage'),
        'items' => [],
        'has_choice' => true,
        'clear' => work_url(['sector' => '', 'sub' => []]),
        'groups' => $groups,
        'chosen' => $state['sector'],
    ] : null;

    return array_values(array_filter([
        $viewItems ? $menu('view', __('View', 'sage'), $viewItems) : null,
        $sortItems ? $menu('sort', __('Sort', 'sage'), $sortItems) : null,
        $filtered ? $menu('filter', __('Filter', 'sage'), $sectorItems) : null,
        $filtered ? $sub : null,
    ]));
}

/*
|--------------------------------------------------------------------------
| The two Query Loops: which one renders, their projects, their regions
|--------------------------------------------------------------------------
*/

/**
 * Which Work loop a Query Loop belongs to, from its query (context or attribute): a view ('grid', 'list', 'sites'),
 * a row's projects (WORK_ROWS: 'collab', 'site-row') or ''.
 */
function work_role(array $query): string
{
    $role = $query['scWork'] ?? '';

    return isset(WORK_VIEWS[$role]) || in_array($role, WORK_ROWS, true) ? $role : '';
}

/** A Work block's role: Query Loops as work_role(); the Collaborations Terms Query: 'collaborations'. */
function work_block_role(array $block): string
{
    return match ($block['blockName'] ?? '') {
        'core/query' => work_role($block['attrs']['query'] ?? []),
        'core/terms-query' => ($block['attrs']['termQuery']['scWork'] ?? '') === 'collaborations' ? 'collaborations' : '',
        default => '',
    };
}

/**
 * The Work loop whose projects are being rendered ('grid', 'list' or ''). Post Title and Post Terms don't receive the
 * Query Loop's `query` context (their block.json doesn't ask for it), so the loop records itself while it renders.
 * Push a role to enter a loop, pass false to leave it, nothing to read.
 */
function work_loop(string|false|null $role = null): string
{
    static $loops = [];

    if ($role === false) {
        array_pop($loops);
    } elseif ($role !== null) {
        $loops[] = $role;
    }

    return (string) end($loops);
}

// Only the view in use is rendered (and queried); the other leaves an empty region for the page swap to fill.
// The one in use records itself until it has rendered (render_block_core/query below).
add_filter('pre_render_block', function ($html, array $block) {
    $role = work_block_role($block);
    if (! $role || $html !== null) {
        return $html;
    }
    if (isset(WORK_VIEWS[$role]) && $role !== work_state()['view']) {
        return sprintf('<div data-work-region="%s" hidden></div>', esc_attr($role));
    }
    work_loop($role);

    return $html;
}, 10, 2);

// After the "Choose posts" filter in app/blocks.php (priority 10), which these loops don't use
add_filter('query_loop_block_query_vars', function (array $query, $block) {
    $role = $block instanceof \WP_Block ? work_role($block->context['query'] ?? []) : '';
    if (! $role) {
        return $query;
    }

    unset($query['post__not_in'], $query['tax_query'], $query['meta_key']);

    // Sites: the sites with published projects, in the order dragged in the Sites list
    if ($role === 'sites') {
        $sites = sites_with_projects();

        return array_merge($query, [
            'post_type' => 'site',
            'post__in' => $sites ?: [0],
            'orderby' => 'post__in',
            'ignore_sticky_posts' => true,
            'posts_per_page' => max(1, count($sites)),
            'offset' => 0,
            'paged' => 1,
        ]);
    }

    $ids = work_ids();
    $query = array_merge($query, [
        'post_type' => 'project',
        'post__in' => $ids ?: [0],
        'orderby' => 'post__in',
        'ignore_sticky_posts' => true,
    ]);

    // A Collaborations row: that collaborator's projects (the Term Template's termId, see register_block_type_args)
    if ($role === 'collab') {
        $query['tax_query'] = [['taxonomy' => 'architect', 'field' => 'term_id', 'terms' => [(int) ($block->context['termId'] ?? 0)]]];
    }

    // A Sites row: the projects on the row's site (the outer Post Template's postId, see register_block_type_args)
    if ($role === 'site-row') {
        $query['meta_query'] = [['key' => 'site', 'value' => (string) (int) ($block->context['postId'] ?? 0)]];
    }

    // The list and the rows: every project on one page
    if ($role === 'list' || in_array($role, WORK_ROWS, true)) {
        $query = array_merge($query, ['posts_per_page' => max(1, count($ids)), 'offset' => 0, 'paged' => 1]);
    }

    return $query;
}, 20, 2);

// A Query Loop inside a row doesn't know the row's term (Collaborations) or post (Sites); its Post Template is given
// them here (the context is already passed down, only not kept)
add_filter('register_block_type_args', function (array $args, string $name) {
    if ($name === 'core/post-template') {
        $args['uses_context'] = array_values(array_unique(array_merge($args['uses_context'] ?? [], ['termId', 'taxonomy', 'postId'])));
    }

    return $args;
}, 10, 2);

// The Collaborations rows: every collaborator with published projects, in the dragged order
add_filter('get_terms_args', function (array $args) {
    if (work_loop() !== 'collaborations' || ! empty($args['object_ids']) || (array) ($args['taxonomy'] ?? []) !== ['architect']) {
        return $args;
    }

    return array_merge($args, ['number' => 0, 'offset' => 0, 'hide_empty' => true, 'orderby' => 'term_order', 'order' => 'ASC']);
});

add_filter('render_block_core/terms-query', function (string $html, array $block) {
    if (work_block_role($block) !== 'collaborations') {
        return $html;
    }
    work_loop(false);

    $tags = new \WP_HTML_Tag_Processor($html);
    if ($tags->next_tag()) {
        $tags->set_attribute('data-work-region', 'collaborations');
        $tags->set_attribute('data-surface', 'light');
    }

    return $tags->get_updated_html();
}, 10, 2);

add_filter('render_block_core/query', function (string $html, array $block) {
    $role = work_role($block['attrs']['query'] ?? []);
    if (! $role) {
        return $html;
    }
    work_loop(false);
    if (in_array($role, WORK_ROWS, true)) {
        return $html;
    }

    $tags = new \WP_HTML_Tag_Processor($html);
    if (! $tags->next_tag()) {
        return $html;
    }
    $tags->set_attribute('data-work-region', $role);
    $tags->set_attribute('data-surface', 'light');
    if ($role === 'list') {
        $tags->set_attribute('data-sorted', work_sort_parts(work_sort())[0]);
    }

    return $tags->get_updated_html();
}, 10, 2);

/*
|--------------------------------------------------------------------------
| The list: column titles that sort, its cells, the image that follows the cursor, "View project grid"
|--------------------------------------------------------------------------
*/

// Column titles (Paragraphs with the class work-sort-<column>): a link that sorts by the column; the sorted one is
// blue with ↓ / ↑. A second click reverses it. Year starts newest first, the others A–Z.
add_filter('render_block_core/paragraph', function (string $html, array $block) {
    if (! preg_match('/\bwork-sort-(title|year|location|sector|architect)\b/', $block['attrs']['className'] ?? '', $m)) {
        return $html;
    }

    $column = $m[1];
    [$key, $dir] = work_sort_parts(work_sort());
    $on = $key === $column;
    $next = $on ? ($dir === 'desc' ? 'asc' : 'desc') : ($column === 'year' ? 'desc' : 'asc');
    $url = work_url(['sort' => $next === 'desc' ? $column.'-desc' : $column]);
    $arrow = $on ? sprintf(
        ' <span class="work-sort-arrow" aria-hidden="true">%s</span><span class="sr-only">%s</span>',
        $dir === 'desc' ? '↓' : '↑',
        esc_html($dir === 'desc' ? __('(sorted, descending)', 'sage') : __('(sorted, ascending)', 'sage'))
    ) : '';

    $html = preg_replace_callback('#^(\s*<p\b[^>]*>)(.*)(</p>\s*)$#s', fn ($p) => sprintf(
        '%s<a href="%s" data-work-link>%s%s</a>%s',
        $on ? preg_replace('/\bclass="/', 'class="is-sorted ', $p[1], 1) : $p[1],
        esc_url($url),
        $p[2],
        $arrow,
        $p[3]
    ), $html, 1);

    return (string) $html;
}, 10, 2);

// Sector and Lead Architect cells: plain names (top-level sectors only), no links (the row is the link)
add_filter('render_block_core/post-terms', function (string $html, array $block, $instance = null) {
    if (! $instance instanceof \WP_Block || work_loop() !== 'list') {
        return $html;
    }

    $taxonomy = $block['attrs']['term'] ?? '';
    $post_id = (int) ($instance->context['postId'] ?? 0);
    $names = match ($taxonomy) {
        'sector' => work_sector_names($post_id),
        'architect' => array_filter([work_lead_architect($post_id)]),
        default => null,
    };
    if ($names === null) {
        return $html;
    }

    return sprintf(
        '<div class="%s">%s</div>',
        esc_attr(trim('wp-block-post-terms taxonomy-'.$taxonomy.' '.($block['attrs']['className'] ?? ''))),
        esc_html(implode(', ', $names))
    );
}, 10, 3);

// The project's image for the thumbnail that follows the cursor (components/work-index.js)
add_filter('render_block_core/post-title', function (string $html, array $block, $instance = null) {
    if (! $instance instanceof \WP_Block || work_loop() !== 'list') {
        return $html;
    }

    $image = (int) get_post_thumbnail_id((int) ($instance->context['postId'] ?? 0));
    $url = $image ? wp_get_attachment_image_url($image, 'medium_large') : '';
    if (! $url) {
        return $html;
    }

    $tags = new \WP_HTML_Tag_Processor($html);
    if ($tags->next_tag()) {
        $tags->set_attribute('data-thumb', $url);
    }

    return $tags->get_updated_html();
}, 10, 3);

// "View project grid" (Buttons with the class work-view-switch): back to the grid, with the same filter and order
// (as View → Grid)
add_filter('render_block_core/buttons', function (string $html, array $block) {
    if (! preg_match('/\bwork-view-switch\b/', $block['attrs']['className'] ?? '')) {
        return $html;
    }

    $tags = new \WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('a')) {
        $tags->set_attribute('href', work_url(['view' => 'grid']));
        $tags->set_attribute('data-work-link', true);
    }

    return $tags->get_updated_html();
}, 10, 2);

/*
|--------------------------------------------------------------------------
| A sector's own address goes to the Work page filtered by it; a collaborator's to the Collaborations view
|--------------------------------------------------------------------------
*/
add_action('template_redirect', function () {
    if (! is_tax(['sector', 'architect']) || ! (($term = get_queried_object()) instanceof \WP_Term)) {
        return;
    }

    $args = $term->taxonomy === 'architect' ? ['view' => 'collaborations'] : [];
    if ($term->taxonomy === 'sector') {
        $ancestors = get_ancestors($term->term_id, 'sector', 'taxonomy');
        $top = $ancestors ? get_term((int) end($ancestors), 'sector') : $term;
        $args['sector'] = $top->slug;
        if ($top->term_id !== $term->term_id) {
            $args['sub'] = $term->slug;
        }
    }
    $page = get_page_by_path('work');

    wp_safe_redirect(add_query_arg($args, $page ? get_permalink($page) : home_url('/work/')), 301);
    exit;
});
