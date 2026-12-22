<?php

/**
 * Theme settings (Appearance → Codigo Theme settings, app/Options/ThemeSettings.php).
 */

namespace App;

/** Defaults, used until the settings page is saved (or if ACF is off). */
const SETTINGS = [
    'intro_replay' => 'visit',
    'intro_background' => '#233F7C',
    'more_label' => 'Find out more',
    'default_image' => 0,
    'news_page' => 0,
    'news_featured' => 3,
    'people_hover_delay' => 3,   // seconds (People grid, Team block style "Practice")
    'careers_email' => '',       // "How to apply" links (app/careers.php); a career can have its own
    'search_placeholder' => 'Search...',
    'search_empty' => 'Nothing found. Try another word, or fewer words.',   // the other Search settings: app/search.php
    // Related: one box per post type, read with related_settings() (app/related.php), defaults in related_types()
];

/**
 * A theme setting, or its default when it's empty.
 */
function setting(string $name): mixed
{
    static $cache = [];

    if (! array_key_exists($name, $cache)) {
        $value = function_exists('get_field') ? get_field($name, 'option') : null;
        $cache[$name] = ($value === null || $value === '' || $value === false) ? (SETTINGS[$name] ?? null) : $value;
    }

    return $cache[$name];
}

/**
 * Posts without a featured image use the default image from the theme settings (front end only), wherever the
 * featured image is shown: the News carousel cards (core Post Featured Image), the_post_thumbnail(), etc.
 * The editor and the REST API keep the real value, so the post's "Featured image" panel stays empty.
 */
add_filter('post_thumbnail_id', function ($id, $post) {
    if ($id || is_admin() || (function_exists('wp_is_serving_rest_request') && wp_is_serving_rest_request())) {
        return $id;
    }

    $post = get_post($post);
    if (! $post || $post->post_type === 'attachment') {
        return $id;
    }

    $default = (int) setting('default_image');

    return $default && wp_attachment_is_image($default) ? $default : $id;
}, 10, 2);
