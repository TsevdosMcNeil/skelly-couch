<?php

/**
 * Facts (0.8.6; sites 0.9.5): the details table of project and site pages, printed by the Facts block
 * (app/Blocks/Facts.php) from the page's "Project details" (app/Fields/ProjectDetails.php) or "Site details"
 * (app/Fields/SiteDetails.php).
 *
 * - Fixed facts: projects FACTS, sites SITE_FACTS. Each has its value (post meta `<key>`), an optional label for this
 *   page (`<key>_label`; empty = the default) and a "Show" tick (`<key>_show`; never saved = shown). A fact is
 *   printed when it is ticked and has a value. Sites: an empty Site shows the site's title, an empty "Buildings in
 *   site" the number of its published projects.
 * - Default labels: Appearance → Codigo Theme settings → Projects (options `facts_label_<key>`) and Sites
 *   (`facts_site_label_<key>`), app/Options/ThemeSettings.php, else the English
 *   names below. The label fields show the default as their placeholder.
 * - Extra rows: the "Extra facts" repeater (label + value), printed after the fixed ones.
 */

namespace App;

/** Project facts in table order: meta key => default label */
const FACTS = [
    'architect' => 'Architect',
    'client' => 'Client',
    'year' => 'Completion Date',
    'value' => 'Value',
    'area' => 'Area',
];

/** Site facts in table order (Figma: Site Page): meta key => default label */
const SITE_FACTS = [
    'site_name' => 'Site',
    'location' => 'Location',
    'buildings' => 'Buildings in site',
    'timescale' => 'Timescale',
    'area' => 'Area',
    'value' => 'Total value',
];

/** The fixed facts of a post type ('site' or anything else = projects) */
function facts_fixed(string $type = 'project'): array
{
    return $type === 'site' ? SITE_FACTS : FACTS;
}

/** A fact's default label (Codigo Theme settings), else its English name. */
function facts_default_label(string $key, string $type = 'project'): string
{
    $option = ($type === 'site' ? 'facts_site_label_' : 'facts_label_').$key;
    // Read by name: labels saved before 0.12.1 point to the keys of field groups that no longer exist
    $label = trim((string) get_option('options_'.$option, ''));

    return $label !== '' ? $label : __(facts_fixed($type)[$key] ?? $key, 'sage');
}

/**
 * The rows the Facts block prints for a project or site, as [label, value] (plain text).
 *
 * @return array<int, array{label: string, value: string}>
 */
function facts_rows(int $post_id): array
{
    if (! $post_id) {
        return [];
    }
    $type = get_post_type($post_id) === 'site' ? 'site' : 'project';

    $rows = [];
    foreach (array_keys(facts_fixed($type)) as $key) {
        $value = trim((string) get_post_meta($post_id, $key, true));
        if ($value === '' && $type === 'site') {
            $value = facts_site_fallback($post_id, $key);
        }
        $show = (string) get_post_meta($post_id, $key.'_show', true);   // '' = never saved = shown
        if ($value === '' || $show === '0') {
            continue;
        }
        $label = trim((string) get_post_meta($post_id, $key.'_label', true));
        $rows[] = ['label' => $label !== '' ? $label : facts_default_label($key, $type), 'value' => $value];
    }

    $extra = function_exists('get_field') ? get_field('facts_extra', $post_id) : null;
    foreach (is_array($extra) ? $extra : [] as $row) {
        $label = trim((string) ($row['label'] ?? ''));
        $value = trim((string) ($row['value'] ?? ''));
        if ($label !== '' && $value !== '') {
            $rows[] = ['label' => $label, 'value' => $value];
        }
    }

    return $rows;
}

/** An empty site fact that can be worked out: Site = the site's title, Buildings in site = its published projects */
function facts_site_fallback(int $site_id, string $key): string
{
    if ($key === 'site_name') {
        return html_entity_decode(get_the_title($site_id), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    if ($key === 'buildings' && function_exists(__NAMESPACE__.'\\site_projects')) {
        $count = count(site_projects($site_id, 'publish'));

        return $count ? (string) $count : '';
    }

    return '';
}

// The label fields show the default label as placeholder ("empty = this")
add_action('acf/init', function () {
    foreach (['project' => 'project_details', 'site' => 'site_details'] as $type => $group) {
        foreach (array_keys(facts_fixed($type)) as $key) {
            add_filter("acf/load_field/key=field_{$group}_{$key}_label", function (array $field) use ($key, $type) {
                $field['placeholder'] = facts_default_label($key, $type);

                return $field;
            });
        }
    }
});
