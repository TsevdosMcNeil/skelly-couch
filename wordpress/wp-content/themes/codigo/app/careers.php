<?php

/**
 * Careers (0.11.0): post type `career`, one page each at /careers/<slug>/ (template single-career: blocks only),
 * shown on the Practice page as full-width photo panels (Figma "Practice" → Careers; "Careers — Apprentice" and
 * "Careers — Engineering" are the pages they open).
 *
 * - The page's header is the Project Hero, style "Title left" (title at 180, intro at 970, then the photo). Its intro
 *   ("Subtitle", post meta `subtitle`) is the panel's text too. The photo (0.11.1): the featured image, which the hero
 *   shows ("Hero image" → "Featured image", the default on careers) and the panel uses, so it is set once.
 * - "Career panels" (core Query Loop variation, query.scCareers): every published career in the order dragged in the
 *   Careers list (menu order). Each panel is a Cover showing the featured image (else the header photo, see the
 *   post_thumbnail_id filter below), the title, the intro (a Paragraph bound to `subtitle`) and "+ Find out more".
 * - "How to apply": a link to `#career-email` in any block is pointed at the career's "Application email", or the
 *   default one in Codigo Theme settings → Careers. With neither, the link is taken out and its words stay.
 * - /careers/ has no page of its own: it goes to the Practice page's Careers chapter.
 */

namespace App;

add_action('init', function () {
    register_post_type('career', [
        'labels' => [
            'name' => __('Careers', 'sage'),
            'singular_name' => __('Career', 'sage'),
            'add_new_item' => __('Add New Career', 'sage'),
            'edit_item' => __('Edit Career', 'sage'),
            'all_items' => __('All Careers', 'sage'),
            'search_items' => __('Search Careers', 'sage'),
            'not_found' => __('No careers found', 'sage'),
        ],
        'description' => __('Career pages (apprenticeships, engineering roles…), shown as photo panels in the Practice page’s Careers chapter. The header’s intro and photo are the panel’s text and image.', 'sage'),
        'public' => true,
        'has_archive' => false,          // the Practice page lists them (Careers chapter)
        'rewrite' => ['slug' => 'careers', 'with_front' => false],
        'menu_icon' => 'dashicons-welcome-learn-more',
        'menu_position' => 23,
        'supports' => ['title', 'editor', 'thumbnail', 'revisions', 'custom-fields', 'page-attributes'], // menu order = order of the panels
        'show_in_rest' => true,
        'template' => career_template(),
    ]);

    // The header's intro, readable by block bindings (the panel's text) and the REST API (the editor's preview)
    register_post_meta('career', 'subtitle', ['type' => 'string', 'single' => true, 'show_in_rest' => true]);
}, 0);

// The new /careers/ addresses: rewrite rules rebuilt once
add_action('init', function () {
    if (get_option('sc_careers_rewrite') !== '1') {
        flush_rewrite_rules(false);
        update_option('sc_careers_rewrite', '1');
    }
}, 99);

add_filter('enter_title_here', fn ($text, $post) => $post->post_type === 'career' ? __('Title, e.g. Apprenticeships', 'sage') : $text, 10, 2);

/**
 * What a new career starts with (not locked): the header, a white Section (heading, then a square image beside the
 * text), the "How to apply" synced pattern (when it exists: option `sc_careers_apply`, set by seed-careers.php) and
 * "+ Back to Practice".
 */
function career_template(): array
{
    $template = [
        ['acf/project-hero', ['className' => 'is-style-title-left']],
        ['acf/section', ['backgroundColor' => 'white', 'style' => ['spacing' => ['padding' => ['top' => '1.04vw', 'bottom' => '4.17vw']]]], [
            ['core/heading', ['fontSize' => 'lead', 'placeholder' => 'Heading, e.g. the role’s full name…']],
            ['core/columns', ['className' => 'is-style-grid-split'], [
                ['core/column', [], [
                    ['core/image', ['width' => '77.3%', 'aspectRatio' => '1', 'scale' => 'cover', 'sizeSlug' => 'large', 'linkDestination' => 'none']],
                ]],
                ['core/column', [], [
                    ['core/heading', ['level' => 3, 'placeholder' => 'About the role']],
                    ['core/paragraph', ['placeholder' => 'Text…']],
                    ['core/list', ['className' => 'is-style-dots']],
                ]],
            ]],
        ]],
    ];

    $apply = (int) get_option('sc_careers_apply');
    if ($apply) {
        $template[] = ['core/block', ['ref' => $apply]];
    }

    $template[] = ['acf/section', ['backgroundColor' => 'white', 'alignContent' => 'center', 'style' => ['dimensions' => ['minHeight' => '9.38vw']]], [
        ['core/buttons', [], [
            ['core/button', ['className' => 'is-style-plus-hover', 'text' => 'Back to Practice', 'url' => '/practice/#careers']],
        ]],
    ]];

    return $template;
}

/** The careers' list on the Practice page: the page itself, at its Careers chapter. */
function careers_url(): string
{
    $page = get_page_by_path('practice');

    return ($page ? get_permalink($page) : home_url('/practice/')).'#careers';
}

// /careers/ (no archive) → the Practice page's Careers chapter
add_action('template_redirect', function () {
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (is_404() && $path === 'careers') {
        wp_safe_redirect(careers_url(), 301);
        exit;
    }
});

/**
 * A career without a featured image shows its header photo (Project Hero "Choose an image") wherever the featured image
 * is used, e.g. its Practice panel. Front end only, like the projects' (app/work.php); the default image (theme
 * settings, priority 10) comes after.
 */
add_filter('post_thumbnail_id', function ($id, $post) {
    if ($id || is_admin() || (function_exists('wp_is_serving_rest_request') && wp_is_serving_rest_request())) {
        return $id;
    }
    $post = get_post($post);
    if (! $post || $post->post_type !== 'career') {
        return $id;
    }
    $hero = hero_image($post->ID);   // 0.11.1: with "Featured image" chosen there is none, the default image follows

    return $hero ?: $id;
}, 5, 2);

/*
|--------------------------------------------------------------------------
| Practice page: "Career panels" lists the careers
|--------------------------------------------------------------------------
*/
add_filter('query_loop_block_query_vars', function (array $query, $block) {
    if (! $block instanceof \WP_Block || empty($block->context['query']['scCareers'])) {
        return $query;
    }
    unset($query['post__in'], $query['post__not_in'], $query['tax_query'], $query['meta_key'], $query['meta_query']);

    return array_merge($query, [
        'post_type' => 'career',
        'post_status' => 'publish',
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
        'posts_per_page' => 50,
        'offset' => 0,
        'paged' => 1,
        'ignore_sticky_posts' => true,
    ]);
}, 20, 2);

// "Find out more" in a panel: the drawn "+" slides in as the words move right (.plus-title-link, links.pcss)
add_filter('render_block_core/read-more', function (string $html, array $block) {
    if (! str_contains($block['attrs']['className'] ?? '', 'career-panel__more')) {
        return $html;
    }

    return (string) preg_replace('#^(\s*<a\b[^>]*class=")#', '$1plus-title-link ', $html, 1);
}, 10, 2);

/*
|--------------------------------------------------------------------------
| "How to apply": the application email
|--------------------------------------------------------------------------
*/

/** The address applications go to: the career's own, else the default (Codigo Theme settings → Careers). */
function career_email(int $career_id = 0): string
{
    $own = $career_id && get_post_type($career_id) === 'career'
        ? (string) get_post_meta($career_id, 'application_email', true)
        : '';
    $email = sanitize_email($own) ?: sanitize_email((string) setting('careers_email'));

    return is_email($email) ? $email : '';
}

// Links to #career-email (also inside a synced pattern) become mailto: links to that address
add_filter('render_block', function (string $html, array $block) {
    if (! str_contains($html, 'href="#career-email"')) {
        return $html;
    }
    $email = career_email(is_singular('career') ? (int) get_queried_object_id() : 0);

    if ($email === '') {
        // no address anywhere: keep the words, drop the link
        return (string) preg_replace('#<a\b[^>]*href="\#career-email"[^>]*>(.*?)</a>#s', '$1', $html);
    }

    return str_replace('href="#career-email"', 'href="'.esc_attr('mailto:'.$email).'"', $html);
}, 10, 2);

// A career's Project Hero shows the featured image by default (0.11.1): the photo is set once, as the featured image,
// and the Practice panel uses it too. Projects and sites keep "Choose an image".
add_filter('acf/load_field/name=hero_source', function (array $field) {
    $id = editing_post_id();
    $type = $id ? get_post_type($id) : sanitize_key($_GET['post_type'] ?? '');
    if ($type === 'career') {
        $field['default_value'] = 'featured';
    }

    return $field;
});
