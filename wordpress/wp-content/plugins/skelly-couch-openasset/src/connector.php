<?php

/**
 * The OpenAsset plugin: what it downloaded, and keeping it out of the public website.
 */

namespace SkellyCouch\OpenAsset;

/** Is the OpenAsset plugin active? */
function connector_active(): bool
{
    return defined('OPENASSET_VERSION');
}

/** Has its setup been finished (the client's address and token)? */
function connector_ready(): bool
{
    $settings = get_option('openasset_settings');

    return connector_active() && is_array($settings) && ! empty($settings['check-credentials']);
}

/** Its settings: a value from "General Settings" or "Data Options". */
function connector_setting(string $group, string $key): mixed
{
    $settings = get_option('openasset_settings');

    return is_array($settings) ? ($settings[$group][$key] ?? null) : null;
}

/**
 * The records it downloaded, by OpenAsset id, sorted by name.
 *
 * @param  string  $type  our post type: project | member
 * @return array<string, array{post: int, name: string, code: string}>
 */
function records(string $type): array
{
    $records = [];
    $ids = get_posts([
        'post_type' => TYPES[$type],
        'post_status' => ['publish', 'private', 'draft', 'pending'],
        'numberposts' => -1,
        'fields' => 'ids',
        'meta_key' => 'openasset_id',
        'suppress_filters' => true,
    ]);

    foreach ($ids as $id) {
        $data = get_post_meta($id, 'openasset_data', true);
        $records[(string) get_post_meta($id, 'openasset_id', true)] = [
            'post' => $id,
            'name' => text((string) get_post_field('post_title', $id)),
            'code' => is_array($data) ? (string) ($data['code'] ?? '') : '',
        ];
    }
    uasort($records, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

    return $records;
}

/** A title as plain text (get_the_title() returns HTML, and "Private: " before private posts). */
function plain(string $title): string
{
    $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $private = str_replace('%s', '', html_entity_decode(__('Private: %s'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    return trim(str_starts_with($title, $private) ? substr($title, strlen($private)) : $title);
}

/*
|--------------------------------------------------------------------------
| Not on the website
|--------------------------------------------------------------------------
| Its "Sync Projects" / "Sync Employees" settings also make these post types public, with pages of their own; turning
| them off deletes everything it downloaded. So they stay on and are made private here. In the admin they move under
| the OpenAsset menu: its "Projects" next to ours would be confusing.
*/
add_filter('register_post_type_args', function (array $args, string $type): array {
    if (! in_array($type, THEIR_TYPES, true)) {
        return $args;
    }

    return [
        'public' => false,
        'publicly_queryable' => false,
        'exclude_from_search' => true,
        'show_in_nav_menus' => false,
        'show_ui' => true,
        'show_in_menu' => 'openasset',
        'has_archive' => false,
        'rewrite' => false,
        'query_var' => false,
    ] + $args;
}, 20, 2);

add_filter('register_taxonomy_args', function (array $args, string $taxonomy): array {
    if (! in_array($taxonomy, ['oa-keyword', 'oa-text-category'], true)) {
        return $args;
    }

    return ['public' => false, 'publicly_queryable' => false, 'show_in_nav_menus' => false, 'show_ui' => true, 'rewrite' => false, 'query_var' => false] + $args;
}, 20, 2);

// Its styles and scripts for its own page templates (1.2 MB, jQuery, Select2 from another server): not used here
add_action('wp_enqueue_scripts', function (): void {
    foreach (['openasset-frontend', 'select2-css'] as $style) {
        wp_dequeue_style($style);
    }
    foreach (['openasset-frontend-js', 'select2-js'] as $script) {
        wp_dequeue_script($script);
    }
}, 100);
