<?php

/**
 * Facts (0.8.6): the project page's details table, printed by the Facts block (app/Blocks/Facts.php) from the
 * project's "Project details" (app/Fields/ProjectDetails.php).
 *
 * - Fixed facts: Architect, Client, Completion Date (`year`), Value, Area. Each has its value (post meta `<key>`),
 *   an optional label for this project (`<key>_label`; empty = the site's default) and a "Show" tick (`<key>_show`;
 *   never saved = shown). A fact is printed when it is ticked and has a value.
 * - Default labels: Appearance → Codigo Theme settings → "Facts labels" (app/Fields/FactsLabels.php), else the
 *   English names below. The project's label fields show the default as their placeholder.
 * - Extra rows: the "Extra facts" repeater (label + value), printed after the fixed ones.
 */

namespace App;

/** Fixed facts in table order: meta key => default label */
const FACTS = [
    'architect' => 'Architect',
    'client' => 'Client',
    'year' => 'Completion Date',
    'value' => 'Value',
    'area' => 'Area',
];

/** A fact's label for the whole site (Codigo Theme settings), else its English name. */
function facts_default_label(string $key): string
{
    $label = function_exists('get_field') ? trim((string) get_field('facts_label_'.$key, 'option')) : '';

    return $label !== '' ? $label : __(FACTS[$key] ?? $key, 'sage');
}

/**
 * The rows the Facts block prints for a project, as [label, value] (plain text).
 *
 * @return array<int, array{label: string, value: string}>
 */
function facts_rows(int $post_id): array
{
    if (! $post_id) {
        return [];
    }

    $rows = [];
    foreach (array_keys(FACTS) as $key) {
        $value = trim((string) get_post_meta($post_id, $key, true));
        $show = (string) get_post_meta($post_id, $key.'_show', true);   // '' = never saved = shown
        if ($value === '' || $show === '0') {
            continue;
        }
        $label = trim((string) get_post_meta($post_id, $key.'_label', true));
        $rows[] = ['label' => $label !== '' ? $label : facts_default_label($key), 'value' => $value];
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

// A project's label fields show the site's default label as placeholder ("empty = this")
add_action('acf/init', function () {
    foreach (array_keys(FACTS) as $key) {
        add_filter('acf/load_field/key=field_project_details_'.$key.'_label', function (array $field) use ($key) {
            $field['placeholder'] = facts_default_label($key);

            return $field;
        });
    }
});
