<?php

/**
 * Custom post types.
 *
 * Fields for these live in app/Fields (ACF Composer).
 */

namespace App;

// Priority 0: before ACF builds its field groups (acf/init runs at init 5), so the Codigo Theme settings can list
// these post types (Related → "Post types with Related").
add_action('init', function () {
    register_post_type('project', [
        'labels' => [
            'name' => __('Projects', 'sage'),
            'singular_name' => __('Project', 'sage'),
            'add_new_item' => __('Add New Project', 'sage'),
            'edit_item' => __('Edit Project', 'sage'),
            'all_items' => __('All Projects', 'sage'),
        ],
        'public' => true,
        'has_archive' => false,          // the Work page will list them
        'rewrite' => ['slug' => 'work', 'with_front' => false],
        'menu_icon' => 'dashicons-building',
        'menu_position' => 20,
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields'],
        'show_in_rest' => true,          // block editor
        // A new project starts with: hero, blue introduction (facts + lead), contents, first chapter; or with the
        // pattern chosen in Codigo Theme settings → Projects (0.15.0, app/new-project.php)
        'template' => [
            ['acf/project-hero'],
            ['acf/section', ['backgroundColor' => 'blue']],
            ['acf/contents'],
            ['acf/chapter'],
        ],
    ]);

    register_post_type('member', [
        'labels' => [
            'name' => __('Team', 'sage'),
            'singular_name' => __('Team member', 'sage'),
            'add_new_item' => __('Add New Team member', 'sage'),
            'edit_item' => __('Edit Team member', 'sage'),
            'all_items' => __('All Team members', 'sage'),
        ],
        // (0.10.6) No pages of their own: members only show in the People grid (Practice page) and the project Team
        // lists. Not public, not queryable, no rewrite rules and no query var, so `?member=<slug>` is free for the
        // People grid (with the default query var "member", /practice/?member=x loaded the bare single page). Still
        // edited in the admin (show_ui) with the block editor (show_in_rest).
        'public' => false,
        'publicly_queryable' => false,
        'exclude_from_search' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_nav_menus' => false,
        'query_var' => false,
        'rewrite' => false,
        'has_archive' => false,
        'menu_icon' => 'dashicons-businessperson',   // not dashicons-groups: that is the Users icon
        'menu_position' => 21,
        'supports' => ['title', 'editor', 'thumbnail', 'page-attributes'], // photo = featured image; menu order = order on the People page
        'show_in_rest' => true,
    ]);

    // Awards: listed on projects (Awards block) and, later, on the Practice page. No page of their own on the site.
    // Fields: app/Fields/Award.php. Order within a year = the order set by dragging in the admin list (menu order).
    register_post_type('award', [
        'labels' => [
            'name' => __('Awards', 'sage'),
            'singular_name' => __('Award', 'sage'),
            'add_new_item' => __('Add New Award', 'sage'),
            'edit_item' => __('Edit Award', 'sage'),
            'all_items' => __('All Awards', 'sage'),
            'search_items' => __('Search Awards', 'sage'),
            'not_found' => __('No awards found', 'sage'),
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => false,         // a title and a few fields: the classic edit screen is enough
        'menu_icon' => 'dashicons-awards',
        'menu_position' => 22,
        'supports' => ['title', 'page-attributes'],
    ]);
}, 0);

/**
 * "Full name" placeholder for team members.
 */
add_filter('enter_title_here', fn ($text, $post) => match ($post->post_type) {
    'member' => __('Full name', 'sage'),
    'award' => __('Award, e.g. RIBA South Award', 'sage'),
    default => $text,
}, 10, 2);

/**
 * Awards admin list: Year, Result and Project columns; sortable by year.
 */
add_filter('manage_award_posts_columns', function (array $columns) {
    $date = $columns['date'] ?? null;
    unset($columns['date']);
    $columns['award_year'] = __('Year', 'sage');
    $columns['award_result'] = __('Result', 'sage');
    $columns['award_project'] = __('Project', 'sage');

    return $columns + ($date ? ['date' => $date] : []);
});

add_action('manage_award_posts_custom_column', function (string $column, int $post_id) {
    match ($column) {
        'award_year' => print(esc_html((string) get_post_meta($post_id, 'year', true))),
        'award_result' => print(esc_html((string) get_post_meta($post_id, 'result', true))),
        'award_project' => print(esc_html(award_project_name($post_id))),
        default => null,
    };
}, 10, 2);

add_filter('manage_edit-award_sortable_columns', fn (array $columns) => $columns + ['award_year' => 'award_year']);

add_action('pre_get_posts', function (\WP_Query $query) {
    if (is_admin() && $query->is_main_query() && $query->get('orderby') === 'award_year') {
        $query->set('meta_key', 'year');
        $query->set('orderby', 'meta_value_num');
    }
});

/**
 * An award's project name: the linked projects' titles (comma-separated when there are several), or the "Project
 * name" field for projects without a page. Plain text (titles decoded), ready to escape.
 */
function award_project_name(int $award_id): string
{
    $projects = award_projects($award_id);
    if (! $projects) {
        return (string) get_post_meta($award_id, 'project_name', true);
    }

    return implode(', ', array_map(
        fn ($id) => html_entity_decode(get_the_title($id), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        $projects,
    ));
}

/**
 * An award's linked project ids. The "Project" field holds a list (0.7.6) or, for older awards, one id.
 *
 * @return int[]
 */
function award_projects(int $award_id): array
{
    $value = get_post_meta($award_id, 'project', true);

    return array_values(array_filter(array_map('intval', (array) maybe_unserialize($value))));
}

/**
 * Flush rewrite rules once when the post types (or their slugs) change.
 * 3 (0.14.3): also drops the /homepage-prototype/ route and its leftover option (app/prototype.php was removed).
 */
const POST_TYPES_VERSION = '3';

add_action('init', function () {
    if (get_option('sc_post_types') !== POST_TYPES_VERSION) {
        delete_option('sc_prototype_routes');
        flush_rewrite_rules(false);
        update_option('sc_post_types', POST_TYPES_VERSION);
    }
}, 99);

/**
 * News posts start with: Post header (resources/js/variations/group.post-header.variation.js) and an off-white
 * Section for the text and images. Not locked: editors can remove or reorder them.
 */
add_filter('register_post_type_args', function (array $args, string $post_type) {
    if ($post_type !== 'post') {
        return $args;
    }

    $args['template'] = [
        ['core/group', ['className' => 'is-post-header', 'backgroundColor' => 'slate', 'textColor' => 'white', 'layout' => ['type' => 'default']], [
            ['core/post-featured-image', ['sizeSlug' => 'full']],
            ['core/group', ['className' => 'post-header__text', 'layout' => ['type' => 'default']], [
                ['core/post-title', ['level' => 1, 'fontSize' => 'heading']],
                ['core/group', ['className' => 'post-header__meta', 'layout' => ['type' => 'flex', 'flexWrap' => 'nowrap']], [
                    ['core/post-date', ['format' => 'd.m.y', 'metadata' => ['bindings' => ['datetime' => ['source' => 'core/post-data', 'args' => ['field' => 'date']]]]]],
                    ['core/post-terms', ['term' => 'category', 'separator' => ' ']],
                ]],
            ]],
        ]],
        ['acf/section', ['backgroundColor' => 'off-white'], [
            ['core/paragraph', ['placeholder' => 'Write the story…']],
        ]],
    ];

    return $args;
}, 10, 2);
