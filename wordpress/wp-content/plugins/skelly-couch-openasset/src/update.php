<?php

/**
 * Fills the linked projects with OpenAsset's data: details, featured image, sectors and collaborator (awards:
 * awards.php; team members: team.php).
 *
 * OpenAsset's data goes first; then editors may change it here. So the last value received is remembered: a field follows
 * OpenAsset while it still holds that value, and one changed or emptied by an editor is left alone. Typing OpenAsset's
 * value again makes it follow again. The first update after linking a project replaces what was there.
 *
 * It runs after every sync, from S+C OpenAsset → Report ("Update now") and with `wp sc-openasset update [--dry-run]`.
 */

namespace SkellyCouch\OpenAsset;

/** On a project, award or team member: the last values received */
const LAST = '_sc_openasset_values';

/** Post meta => [its name in FIELDS, its ACF field key, how to write it] */
const DETAILS = [
    'subtitle' => ['Subtitle', 'field_project_hero_subtitle', null],
    'architect' => ['Architect', 'field_project_details_architect', null],
    'client' => ['Client', 'field_project_details_client', null],
    'year' => ['Completion Date', 'field_project_details_year', 'year'],
    'value' => ['Value', 'field_project_details_value', 'money'],
    'area' => ['Area', 'field_project_details_area', 'area'],
    'location' => ['Location', 'field_project_details_location', null],
];

/**
 * What to do with a value: change | same | kept (an editor changed it) | none (nothing to bring).
 *
 * @param  mixed  $last  the last value received (null = never)
 */
function decide(mixed $current, mixed $incoming, mixed $last): string
{
    return match (true) {
        $current === $incoming => 'same',
        $last === null => $incoming ? 'change' : 'none',
        $current === $last => 'change',
        default => $incoming ? 'kept' : 'none',
    };
}

/**
 * Updates one linked project, or only says what it would do.
 *
 * @return array<int, array{do: string, text: string}>  do: change | kept | check | wait
 */
function update_project(int $project, bool $write): array
{
    $record = records('project')[(string) get_post_meta($project, LINK, true)] ?? null;
    if (! $record || ! connector_active()) {
        return [];
    }
    // Saving an open editor would put its old values back over these, as if someone had typed them
    if ($write && is_being_edited($project)) {
        return [['do' => 'wait', 'text' => 'Open in the editor: it will be updated next time']];
    }

    $last = last_values($project);
    $lines = [];

    foreach (DETAILS as $key => [$label, $acf, $format]) {
        $incoming = record_value('project', $record['post'], FIELDS['project'][$label]);
        if ($incoming === null) {
            continue;
        }
        if ($format) {
            $incoming = (__NAMESPACE__.'\\'.$format)($incoming);
        } elseif ($key !== 'subtitle') {
            $incoming = str_replace("\n", ', ', $incoming);
        }
        $current = trim(str_replace("\r\n", "\n", (string) get_post_meta($project, $key, true)));
        $do = decide($current, $incoming, $last[$key] ?? null);
        $lines = [...$lines, ...change_line($do, $label, $current, $incoming)];
        if ($write && $do === 'change') {
            update_post_meta($project, $key, wp_slash($incoming));
            update_post_meta($project, "_{$key}", $acf);
        }
        $last[$key] = $do === 'kept' ? $last[$key] : $incoming;
    }

    $lines = [...$lines, ...update_photo($project, $record['post'], 'Featured image', $last, $write)];

    $sectors = record_sectors($record['post']);
    if ($sectors) {
        $current = project_terms($project, 'sector');
        // One undecided keyword: what is there may be right, so nothing is emptied
        $empties = ! $sectors['terms'] && $sectors['undecided'];
        $do = $empties ? 'none' : decide($current, $sectors['terms'], $last['sector'] ?? null);
        $names = fn (array $ids) => implode(', ', array_map(__NAMESPACE__.'\\sector_name', $ids));
        $lines = [...$lines, ...change_line($do, 'Sectors', $names($current), $names($sectors['terms']))];
        if ($write && $do === 'change') {
            wp_set_object_terms($project, $sectors['terms'], 'sector');
        }
        if (! $empties && $do !== 'kept') {
            $last['sector'] = $sectors['terms'];
        }
        foreach ($sectors['undecided'] as $name) {
            $lines[] = ['do' => 'check', 'text' => "Sector “{$name}”: choose its sector in S+C OpenAsset → Sectors"];
        }
    }

    // The Collaborator with the architect's name, if there is one and the project has none
    $architect = record_value('project', $record['post'], FIELDS['project']['Architect']);
    if ($architect && ! isset($last['collaborator']) && ! project_terms($project, 'architect')) {
        foreach (get_terms(['taxonomy' => 'architect', 'hide_empty' => false]) ?: [] as $term) {
            if ($term instanceof \WP_Term && simple($term->name) === simple($architect)) {
                $lines = [...$lines, ...change_line('change', 'Collaborator', '', plain($term->name))];
                if ($write) {
                    wp_set_object_terms($project, [$term->term_id], 'architect');
                }
                $last['collaborator'] = $term->term_id;
                break;
            }
        }
    }

    [$awardLines, $last['awards']] = update_awards($project, $record['post'], (array) ($last['awards'] ?? []), $write);

    if ($write) {
        update_post_meta($project, LAST, wp_slash($last));
    }

    return [...$lines, ...$awardLines];
}

/**
 * The featured image = the record's main photo in OpenAsset. None received = nothing happens (a download can fail).
 *
 * @return array<int, array{do: string, text: string}>
 */
function update_photo(int $post, int $record, string $label, array &$last, bool $write): array
{
    $incoming = (int) get_post_meta($record, '_thumbnail_id', true);
    if (! $incoming || ! is_openasset_photo($incoming)) {
        return [];
    }
    $current = (int) get_post_meta($post, '_thumbnail_id', true);
    // An older copy of the same OpenAsset photo follows too
    $follows = $current && get_post_meta($current, 'openasset_file_id', true) === get_post_meta($incoming, 'openasset_file_id', true);
    $do = $current !== $incoming && $follows ? 'change' : decide($current, $incoming, $last['photo'] ?? null);
    if ($write && $do === 'change') {
        update_post_meta($post, '_thumbnail_id', (string) $incoming);
    }
    $last['photo'] = $do === 'kept' ? $last['photo'] : $incoming;
    $file = fn (int $photo) => $photo ? wp_basename((string) get_attached_file($photo)) : '';

    return change_line($do, $label, $file($current), $file($incoming));
}

/** @return array<int, array{do: string, text: string}> */
function change_line(string $do, string $label, string $current, string $incoming): array
{
    $show = fn (string $value) => $value === '' ? 'empty' : '“'.wp_html_excerpt(str_replace("\n", ' ', $value), 80, '…').'”';

    return match ($do) {
        'change' => [['do' => 'change', 'text' => "{$label}: {$show($current)} → {$show($incoming)}"]],
        'kept' => [['do' => 'kept', 'text' => "{$label}: stays {$show($current)}, changed by an editor (OpenAsset: {$show($incoming)})"]],
        default => [],
    };
}

function last_values(int $post): array
{
    $last = get_post_meta($post, LAST, true);

    return is_array($last) ? $last : [];
}

/** @return int[] sorted */
function project_terms(int $project, string $taxonomy): array
{
    $terms = taxonomy_exists($taxonomy) ? wp_get_object_terms($project, $taxonomy, ['fields' => 'ids']) : [];
    $terms = is_array($terms) ? array_map('intval', $terms) : [];
    sort($terms);

    return $terms;
}

/** Does someone have it open? (WordPress renews this mark while the editor is open; after 150 seconds it's old.) */
function is_being_edited(int $post): bool
{
    $since = (int) strtok((string) get_post_meta($post, '_edit_lock', true), ':');

    return $since > time() - 150;
}

/** @return int[] the projects (or team members) linked to a record that OpenAsset sends now */
function linked_posts(string $type): array
{
    $records = records($type);
    $ids = get_posts(['post_type' => $type, 'post_status' => ['publish', 'private', 'draft', 'pending', 'future'], 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => LINK, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true]);

    return array_values(array_filter($ids, fn ($id) => isset($records[(string) get_post_meta($id, LINK, true)])));
}

/** @return array<int, array<int, array{do: string, text: string}>> by project or team member */
function update_all(bool $write): array
{
    $done = [];
    foreach (linked_posts('project') as $project) {
        $done[$project] = update_project($project, $write);
    }
    $teams = openasset_teams();
    foreach (linked_posts('member') as $member) {
        $done[$member] = update_member($member, $teams, $write);
    }

    return $done;
}

// After every sync (the OpenAsset plugin schedules this a few seconds after it ends)
add_action('openasset_clear_sync_context', function (): void {
    $new = get_option(AUTOMATIC) ? create_drafts(creatable(true)) : [];
    log_run(created_lines($new), update_all(true));
}, 20);

add_action('admin_post_sc_openasset_update', function (): void {
    if (! current_user_can('edit_others_posts')) {
        wp_die('You can’t do this.', 403);
    }
    check_admin_referer('sc-openasset-update');
    $done = update_all(true);
    log_run($done);
    $lines = array_merge(...array_values($done));
    $count = fn (string $do) => count(array_filter($lines, fn ($line) => $line['do'] === $do));
    wp_safe_redirect(admin_url('admin.php?page=sc-openasset&changed='.$count('change').'&waiting='.$count('wait')));
    exit;
});

if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('sc-openasset update', function (array $args, array $options): void {
        $dry = isset($options['dry-run']);
        $done = update_all(! $dry);
        if (! $dry) {
            log_run($done);
        }
        foreach ($done as $project => $lines) {
            \WP_CLI::line("\n".plain(get_the_title($project))." (#{$project})");
            foreach ($lines ?: [['do' => '', 'text' => 'Up to date']] as $line) {
                \WP_CLI::line(str_pad('  '.$line['do'], 10).$line['text']);
            }
        }
        \WP_CLI::success($dry ? 'Nothing was changed.' : 'Done.');
    }, [
        'shortdesc' => 'Fills the linked projects and team members with what OpenAsset has sent. Doesn’t connect to OpenAsset.',
        'synopsis' => [['type' => 'flag', 'name' => 'dry-run', 'optional' => true, 'description' => 'Only say what would change.']],
    ]);
}
