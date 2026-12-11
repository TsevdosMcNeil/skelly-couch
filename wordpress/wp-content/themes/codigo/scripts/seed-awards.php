<?php

/**
 * Seed: the Rhodes House awards from the Figma (Project Page Type A, "Awards" band), as Award posts linked to the
 * project /work/rhodes-house/.
 *
 *   docker compose run --rm wpcli eval-file wp-content/themes/codigo/scripts/seed-awards.php
 *
 * Safe to run again: it updates the same awards (found by the meta key _sc_seed) and keeps their order as listed
 * here (menu order). It doesn't touch the project page: add the Awards block to it yourself (inside a blue Section).
 * Needs the 0.7.1 patch (post type `award`).
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

if (! post_type_exists('award')) {
    WP_CLI::error('The post type "award" is not registered. Apply the 0.7.1 patch and build first.');
}

$project = get_page_by_path('rhodes-house', OBJECT, 'project');
if (! $project) {
    WP_CLI::error('Project /work/rhodes-house/ not found.');
}

$awards = [
    // [year, award, result]
    [2025, 'Chicago Athenaeum International Architecture Award: Restoration/Renovation', 'Winner'],
    [2025, 'RIBA Reinvention Award', 'Shortlisted'],
    [2025, 'AJ Retrofit & Reuse Awards', 'Shortlisted'],
    [2025, 'RIBA South Award', 'Winner'],
    [2024, 'World Architecture Festival, Completed Buildings: Retrofit', 'Winner'],
    [2024, 'Oxford Property Festival', 'Project of the Year'],
    [2024, 'Oxford Preservation Trust Awards', 'Green Certificate'],
    [2024, 'Natural Stone Awards 2024, Interiors (Commercial & Residential)', 'Winner'],
    [2024, 'Wood Awards, Small Project: Rhodes House Glass Pavilion', 'Shortlisted'],
];

$set = function (int $id, string $name, $value) {
    // update_field also stores ACF's field-key reference, so the admin screen shows the value
    if (function_exists('update_field')) {
        update_field($name, $value, $id);
    } else {
        update_post_meta($id, $name, $value);
    }
};

foreach ($awards as $i => [$year, $title, $result]) {
    $key = 'rhodes-house-'.($i + 1);
    $existing = get_posts([
        'post_type' => 'award', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids',
        'meta_key' => '_sc_seed', 'meta_value' => $key,
    ]);

    $postarr = [
        'post_type' => 'award',
        'post_status' => 'publish',
        'post_title' => $title,
        'menu_order' => $i,
    ];
    if ($existing) {
        $postarr['ID'] = (int) $existing[0];
    }

    $id = wp_insert_post(wp_slash($postarr), true);
    if (is_wp_error($id)) {
        WP_CLI::error("{$title}: ".$id->get_error_message());
    }

    update_post_meta($id, '_sc_seed', $key);
    $set($id, 'year', $year);
    $set($id, 'result', $result);
    $set($id, 'project', $project->ID);
    $set($id, 'project_name', '');
    $set($id, 'archive', 0);

    WP_CLI::log(($existing ? 'Updated' : 'Created')." award: {$year} {$title} — {$result} (#{$id})");
}

WP_CLI::success(count($awards).' Rhodes House awards seeded. Add the Awards block to the project (in a blue Section).');
