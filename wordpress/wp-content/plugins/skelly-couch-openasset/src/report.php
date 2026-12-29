<?php

/**
 * The report: what the sync found, what the next update will change and what needs a person. It only reads; its "Update
 * now" button runs the update (update.php).
 * S+C OpenAsset → Report, or `wp sc-openasset report`.
 */

namespace SkellyCouch\OpenAsset;

/**
 * The OpenAsset fields the website uses: what it is for => the field's name in OpenAsset (or names, the first found).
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

    foreach ($names as $name) {
        foreach ((array) $fields as $field) {
            if (is_array($field) && simple((string) ($field['name'] ?? '')) === simple($name)) {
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

    $sections[] = ['title' => 'Next update', 'lines' => update_lines($line)];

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

    if (! connector_ready()) {
        $lines[] = ['Its setup isn’t finished: it needs the OpenAsset licence', true];

        return $lines;
    }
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
    if (connector_setting('general-settings', 'employee-show') !== 'yes') {
        $lines[] = ['People aren’t being synced', true];
    }
    if (connector_setting('general-settings', 'role-show') !== 'yes') {
        $lines[] = ['Roles aren’t being synced: projects get no team from OpenAsset', true];
    } elseif ((int) connector_setting('data-options', 'number-of-roles') < 20) {
        $lines[] = ['“Maximum Roles” is under 20: choose 20, or people may be missing from projects', true];
    }
    if (defined('OPENASSET_ENCRYPTION_KEY') && OPENASSET_ENCRYPTION_KEY === 'OPENASSET-Encryption-2024') {
        $lines[] = ['The token is encrypted with the plugin’s public key: define OPENASSET_ENCRYPTION_KEY on this server', true];
    }

    return $lines;
}

function update_lines(callable $line): array
{
    $lines = [];
    foreach (update_all(false) as $project => $changes) {
        $title = plain(get_the_title($project));
        foreach ($changes as $change) {
            $lines[] = $line("{$title} – {$change['text']}", $change['do'] === 'check', $project);
        }
    }

    return $lines ?: [$line(linked_posts('project') || linked_posts('member') ? 'Nothing to change: what is linked is up to date' : 'Nothing is linked')];
}

function kept_lines(callable $line): array
{
    $lines = [];
    foreach (kept_photos() as $photo => $info) {
        if (! $info['used']) {
            $lines[] = $line(sprintf('%s (#%d) isn’t used any more: it will be deleted '.UNUSED_DAYS.' days after the first sync that finds it unused', wp_basename((string) get_attached_file($photo)), $photo), false, $photo);

            continue;
        }
        $where = array_map(fn ($id) => $id ? '“'.plain(get_the_title($id)).'”' : 'the site’s settings', $info['used']);
        $lines[] = $line(sprintf(
            '%s (#%d), used in %s: %s',
            wp_basename((string) get_attached_file($photo)),
            $photo,
            implode(', ', $where),
            $info['newer'] ? "OpenAsset has a newer version (#{$info['newer']}): S+C OpenAsset → Photos" : 'OpenAsset didn’t send it in the last sync (withdrawn, or the sync failed)',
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

    $new = array_diff_key($records, $linked);
    foreach ($free as $post) {
        $title = plain(get_the_title($post));
        $same = array_filter($new, fn ($record) => simple($record['name']) === simple($title));
        $lines[] = $same
            ? $line("“{$title}” isn’t linked, and OpenAsset has one with the same name: link it in S+C OpenAsset → New", true, $post->ID)
            : $line("“{$title}” isn’t linked", false, $post->ID);
        $new = array_diff_key($new, $same);
    }
    foreach ($new as $record) {
        $lines[] = $line('New in OpenAsset: '.trim("{$record['code']} {$record['name']}").' (S+C OpenAsset → New)');
    }

    return $lines;
}

function report_page(): void
{
    echo '<div class="wrap"><h1>OpenAsset report</h1>';
    if (isset($_GET['changed'])) {
        $waiting = absint($_GET['waiting'] ?? 0);
        printf('<div class="notice notice-success is-dismissible"><p>%d changes made.%s</p></div>', absint($_GET['changed']), $waiting ? " {$waiting} open in the editor will be updated next time." : '');
    }
    echo '<p>Opening this page changes nothing. Linked projects and team members are updated after every sync; “Update now” does it with what OpenAsset sent last. Nothing is ever changed in OpenAsset.</p>';
    if (connector_active() && (linked_posts('project') || linked_posts('member'))) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sc_openasset_update">';
        wp_nonce_field('sc-openasset-update');
        submit_button('Update now', 'primary', 'submit', false);
        echo '</form>';
    }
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
