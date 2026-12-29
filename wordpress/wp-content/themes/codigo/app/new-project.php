<?php

/**
 * New projects (0.15.0): what a new project starts with.
 *
 * - The layout is a pattern (Appearance → Patterns, "not synced"), chosen in Codigo Theme settings → Projects →
 *   "Layout of new projects", so it can be changed in the editor. Each new project gets its own copy: changing the
 *   pattern later doesn't change the projects that exist. No pattern chosen (or it was deleted): the short list of
 *   blocks in app/post-types.php, as before.
 * - `project_layout()` is the layout's content, also for projects created by code (the OpenAsset sync).
 * - A new project's hero shows its featured image, so its main photo is set once.
 * - Texts not filled in yet print nothing on the page (the editor shows their prompts). WordPress already does this
 *   for an Image without a picture.
 */

namespace App;

/**
 * The chosen pattern's content, '' without one. The option is read by name: the post types register before ACF is
 * ready (init, priority 0).
 */
function project_layout(): string
{
    $id = (int) get_option('options_project_layout', 0);
    $pattern = $id ? get_post($id) : null;

    return $pattern && $pattern->post_type === 'wp_block' && $pattern->post_status === 'publish'
        ? trim($pattern->post_content)
        : '';
}

// The editor applies a post type's own template to every new post, over its content: it steps aside for the layout
add_filter('register_post_type_args', function (array $args, string $post_type): array {
    if ($post_type === 'project' && project_layout() !== '') {
        unset($args['template']);
    }

    return $args;
}, 10, 2);

// "Add New Project" (WordPress has just created the empty draft)
add_filter('default_content', function (string $content, \WP_Post $post): string {
    if ($post->post_type !== 'project' || $content !== '') {
        return $content;
    }

    $layout = project_layout();
    if ($layout !== '' && $post->ID) {
        project_hero_featured($post->ID);
    }

    return $layout;
}, 10, 2);

/** Project Hero → "Hero image": the featured image (post meta, as the block saves it). */
function project_hero_featured(int $post_id): void
{
    update_post_meta($post_id, 'hero_source', 'featured');
    update_post_meta($post_id, '_hero_source', 'field_project_hero_hero_source');
}

/*
|--------------------------------------------------------------------------
| Texts still to be written print nothing
|--------------------------------------------------------------------------
| Only blocks with a prompt ("placeholder") or made of them: an empty Paragraph used as a gap stays.
*/
add_filter('render_block', function (string $html, array $block): string {
    $name = $block['blockName'] ?? '';
    $class = ' '.($block['attrs']['className'] ?? '').' ';

    $prompt = in_array($name, ['core/paragraph', 'core/heading'], true) && ! empty($block['attrs']['placeholder']);
    $holder = $name === 'core/quote'
        || ($name === 'core/group' && (str_contains($class, ' is-stat-box ') || str_contains($class, ' is-stats-row ')));

    if (! $prompt && ! $holder) {
        return $html;
    }

    $text = trim(html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{A0}");

    return $text === '' && ! preg_match('/<(img|video|iframe|svg)\b/i', $html) ? '' : $html;
}, 10, 2);
