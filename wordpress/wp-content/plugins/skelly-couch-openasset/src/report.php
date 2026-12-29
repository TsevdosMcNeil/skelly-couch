<?php

/**
 * The report: what the sync will find and what needs a person. It only reads.
 * Tools → OpenAsset report, or `wp sc-openasset report`.
 */

namespace SkellyCouch\OpenAsset;

/**
 * The OpenAsset fields the website will use: what it is for => the field's name in OpenAsset (or names, the first found).
 * They are looked up by name, because the ids differ in each OpenAsset account.
 */
const FIELDS = [
    'project' => [
        'Subtitle' => ['Subtitle'],
        'Architect' => ['Architect'],
        'Client' => ['Client Organisation'],
        'Completion Date' => ['Practical Completion'],
        'Value' => ['Construction Value'],
        'Area' => ['Floor Area GIA [m2]'],
        'Location' => ['Town'],
        'Introduction' => ['Overview', 'Project Description', 'Description'],
        'Context' => ['Context and Targets'],
        'Passive design' => ['Passive Design'],
        'Active design' => ['Active Design'],
        'Conclusion' => ['Conclusion'],
        'Quote' => ['Press Quotes'],
        'Awards' => ['Awards'],
    ],
    'member' => [
        'Role' => ['Title', 'Job Title'],
        'About' => ['Small Bio'],
    ],
];

/** The field with one of these names (['id', 'name', 'rest_code', …]), or null. */
function openasset_field(string $type, array $names): ?array
{
    $data = get_option('openasset_data');
    $fields = is_array($data) ? ($data['fields'][$type === 'member' ? 'employee' : 'project'] ?? []) : [];
    $simple = fn (string $name) => preg_replace('/[^a-z0-9]+/', '', strtolower($name));

    foreach ($names as $name) {
        foreach ((array) $fields as $field) {
            if (is_array($field) && $simple((string) ($field['name'] ?? '')) === $simple($name)) {
                return $field;
            }
        }
    }

    return null;
}

/**
 * @return array<int, array{title: string, lines: array<int, array{text: string, warn: bool, url: string}>}>
 */
function report(): array
{
    $line = fn (string $text, bool $warn = false, int $post = 0) => ['text' => $text, 'warn' => $warn, 'url' => $post ? (string) get_edit_post_link($post, 'raw') : ''];

    if (! connector_active()) {
        return [['title' => 'OpenAsset plugin', 'lines' => [$line('It isn’t active: there is nothing to report.', true)]]];
    }

    $sections = [
        ['title' => 'OpenAsset plugin', 'lines' => array_map(fn ($l) => $line(...$l), settings_lines())],
        ['title' => 'Photos kept', 'lines' => kept_lines($line)],
    ];

    foreach (['project' => 'Projects', 'member' => 'Team'] as $type => $title) {
        $sections[] = ['title' => $title, 'lines' => link_lines($type, $line)];
    }

    foreach (['project' => 'Project fields', 'member' => 'Team fields'] as $type => $title) {
        if (! records($type)) {
            continue;
        }
        $lines = [];
        foreach (FIELDS[$type] as $use => $names) {
            $field = openasset_field($type, $names);
            $lines[] = $field
                ? $line("{$use}: “{$field['name']}”")
                : $line("{$use}: no field called “".implode('” or “', $names).'” in OpenAsset', true);
        }
        $sections[] = ['title' => $title, 'lines' => $lines];
    }

    return $sections;
}

/** @return array<int, array{0: string, 1?: bool}> */
function settings_lines(): array
{
    global $wpdb;

    $lines = [['Version '.OPENASSET_VERSION]];

    $table = $wpdb->prefix.'openasset_sync_logs';
    $last = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table
        ? $wpdb->get_row("SELECT sync_started, status, errors_count FROM {$table} ORDER BY id DESC LIMIT 1")
        : null;
    $lines[] = $last
        ? ["Last sync: {$last->sync_started} UTC, {$last->status}, {$last->errors_count} errors", $last->status !== 'completed']
        : ['No sync yet'];

    if (connector_setting('general-settings', 'project-show') !== 'yes') {
        $lines[] = ['Projects aren’t being synced', true];

        return $lines;
    }
    if (connector_setting('data-options', 'project-images-tagged-show-on-website') !== 'no') {
        $lines[] = ['It only downloads photos ticked “Show on Website”: with no such field on files in OpenAsset, none arrive', true];
    }
    $max = (int) connector_setting('data-options', 'maximum-images-per-project');
    if ($max < 7) {
        $lines[] = ["At most {$max} photos per project: a new project needs 7 (the hero and six places)", true];
    }
    if ((string) connector_setting('general-settings', 'image-size-sync') !== '3000') {
        $lines[] = ['Photos of 2000 px: choose 3000, the hero is as wide as the screen', true];
    }
    if (defined('OPENASSET_ENCRYPTION_KEY') && OPENASSET_ENCRYPTION_KEY === 'OPENASSET-Encryption-2024') {
        $lines[] = ['The token is encrypted with the plugin’s public key: define OPENASSET_ENCRYPTION_KEY on this server', true];
    }

    return $lines;
}

function kept_lines(callable $line): array
{
    $lines = [];
    foreach (kept_photos() as $photo => $info) {
        if (! $info['used']) {
            $lines[] = $line(sprintf('%s (#%d) isn’t used any more: it can be deleted from the Media Library', wp_basename((string) get_attached_file($photo)), $photo), false, $photo);

            continue;
        }
        $where = array_map(fn ($id) => $id ? '“'.plain(get_the_title($id)).'”' : 'the site’s settings', $info['used']);
        $lines[] = $line(sprintf(
            '%s (#%d), used in %s: %s',
            wp_basename((string) get_attached_file($photo)),
            $photo,
            implode(', ', $where),
            $info['newer'] ? "OpenAsset has a newer version (#{$info['newer']})" : 'OpenAsset didn’t send it in the last sync (withdrawn, or the sync failed)',
        ), true, $photo);
    }

    return $lines ?: [$line('None: no sync has tried to delete a photo in use')];
}

function link_lines(string $type, callable $line): array
{
    $records = records($type);
    $lines = [$line(count($records).' sent by OpenAsset')];
    $linked = [];

    $posts = get_posts(['post_type' => $type, 'post_status' => ['publish', 'private', 'draft', 'pending', 'future'], 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true]);
    $free = [];
    foreach ($posts as $post) {
        $record = (string) get_post_meta($post->ID, LINK, true);
        $title = plain(get_the_title($post));
        if ($record === '') {
            $free[] = $post;
        } elseif (isset($records[$record])) {
            $linked[$record] = $post->ID;
            $lines[] = $line("“{$title}” is linked to ".trim("{$records[$record]['code']} {$records[$record]['name']}"), false, $post->ID);
        } else {
            $linked[$record] = $post->ID;
            $lines[] = $line("“{$title}” is linked to #{$record}, which OpenAsset doesn’t send now: withdrawn?", true, $post->ID);
        }
    }

    $simple = fn (string $name) => preg_replace('/[^a-z0-9]+/', '', strtolower(remove_accents($name)));
    $new = array_diff_key($records, $linked);
    foreach ($free as $post) {
        $title = plain(get_the_title($post));
        $same = array_filter($new, fn ($record) => $simple($record['name']) === $simple($title));
        $lines[] = $same
            ? $line("“{$title}” isn’t linked, and OpenAsset has one with the same name: link it in its editor", true, $post->ID)
            : $line("“{$title}” isn’t linked", false, $post->ID);
        $new = array_diff_key($new, $same);
    }
    foreach ($new as $record) {
        $lines[] = $line('New in OpenAsset: '.trim("{$record['code']} {$record['name']}"));
    }

    return $lines;
}

add_action('admin_menu', function (): void {
    add_management_page('OpenAsset report', 'OpenAsset report', 'edit_others_posts', 'sc-openasset', __NAMESPACE__.'\\report_page');
});

function report_page(): void
{
    echo '<div class="wrap"><h1>OpenAsset report</h1><p>This page only reads: it changes nothing here or in OpenAsset.</p>';
    foreach (report() as $section) {
        echo '<h2>'.esc_html($section['title']).'</h2><ul style="list-style:disc;padding-left:20px">';
        foreach ($section['lines'] as $line) {
            $text = $line['url'] ? '<a href="'.esc_url($line['url']).'">'.esc_html($line['text']).'</a>' : esc_html($line['text']);
            echo '<li>'.($line['warn'] ? '<strong>To check:</strong> ' : '').$text.'</li>';
        }
        echo '</ul>';
    }
    echo '</div>';
}

if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('sc-openasset report', function (): void {
        foreach (report() as $section) {
            \WP_CLI::line("\n".$section['title']);
            foreach ($section['lines'] as $line) {
                \WP_CLI::line(($line['warn'] ? '  ! ' : '  - ').$line['text']);
            }
        }
    }, ['shortdesc' => 'What the OpenAsset sync finds and what needs a person. Changes nothing.']);
}
