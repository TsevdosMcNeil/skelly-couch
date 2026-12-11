<?php

/**
 * Seed: the Rhodes House team from the Figma (Project Page Type A, "Team" band). For each of the six members already
 * in Team (admin menu), found by name: fills in their Role if it is empty, and adds Rhodes House to their
 * "Key projects". Creates a member only if one is missing. Nothing else changes; safe to run again.
 *
 *   docker compose run --rm wpcli eval-file wp-content/themes/codigo/scripts/seed-team.php
 *
 * It doesn't touch the project page: add the Team block to it yourself (after the Awards block).
 * The order on the page is the order of the Team list (drag them in the admin).
 * Needs the 0.7.5 patch (Team block).
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

$project = get_page_by_path('rhodes-house', OBJECT, 'project');
if (! $project) {
    WP_CLI::error('Project /work/rhodes-house/ not found.');
}

$team = [
    // [name, role] in the Figma's order
    ['Mark Skelly', 'Founding Director'],
    ['David Hawkins', 'Director'],
    ['Julian Cottrill', 'Associate Director: Bristol Office'],
    ['James A. Nortey-Glover', 'Senior Engineer'],
    ['Mark Holden', 'Senior Engineer'],
    ['Luke Walters', 'Senior Engineer'],
];

foreach ($team as $i => [$name, $role]) {
    $found = get_posts([
        'post_type' => 'member', 'post_status' => 'any', 'numberposts' => 1, 'title' => $name, 'fields' => 'ids',
    ]);

    if ($found) {
        $id = (int) $found[0];
    } else {
        $id = wp_insert_post(wp_slash([
            'post_type' => 'member', 'post_status' => 'publish', 'post_title' => $name, 'menu_order' => $i,
        ]), true);
        if (is_wp_error($id)) {
            WP_CLI::error("{$name}: ".$id->get_error_message());
        }
        update_post_meta($id, '_sc_seed', 'team-'.sanitize_title($name));
        WP_CLI::log("Created member {$name} (#{$id})");
    }

    // Role: only if empty, so a role typed in the admin stays
    $current = function_exists('get_field') ? (string) get_field('role', $id) : (string) get_post_meta($id, 'role', true);
    if ($current === '') {
        function_exists('update_field') ? update_field('role', $role, $id) : update_post_meta($id, 'role', $role);
        $current = $role;
    }

    // Key projects: add Rhodes House (ids as the relationship field stores them)
    $projects = function_exists('get_field') ? (array) get_field('key_projects', $id, false) : (array) get_post_meta($id, 'key_projects', true);
    $projects = array_values(array_filter(array_map('intval', $projects)));
    if (! in_array($project->ID, $projects, true)) {
        $projects[] = $project->ID;
        function_exists('update_field') ? update_field('key_projects', $projects, $id) : update_post_meta($id, 'key_projects', array_map('strval', $projects));
    }

    WP_CLI::log("{$name} — {$current} — key projects: ".implode(', ', $projects));
}

WP_CLI::success('Rhodes House team seeded. Add the Team block to the project (after Awards).');
