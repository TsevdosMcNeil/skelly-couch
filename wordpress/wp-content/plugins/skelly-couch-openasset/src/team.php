<?php

/**
 * Fills the linked team members with OpenAsset's data: role (job title), About, photo, and the projects they worked on
 * with their roles there. Same rule as projects (update.php): what an editor changes stays.
 *
 * The rows are the theme's "Key projects" (app/Fields/MemberProjects.php). A new row isn't ticked for the person's panel:
 * some people have more than 20 projects, so editors choose the ones to show there.
 *
 * The official plugin asks for ONE role per person and project, and for as many people per project as its "Maximum Roles"
 * setting says (20 at most). A second role can be typed by hand; that row's roles are the editor's from then on.
 */

namespace SkellyCouch\OpenAsset;

/** The repeater, and its ACF key (each field's key = this + _field) */
const ROWS = 'project_roles';
const ROWS_KEY = 'field_member_projects_project_roles';

/**
 * Updates one linked team member, or only says what it would do.
 *
 * @param  array  $teams  openasset_teams()
 * @return array<int, array{do: string, text: string}>
 */
function update_member(int $member, array $teams, bool $write): array
{
    $id = (string) get_post_meta($member, LINK, true);
    $record = records('member')[$id] ?? null;
    if (! $record || ! connector_active()) {
        return [];
    }
    if ($write && is_being_edited($member)) {
        return [['do' => 'wait', 'text' => 'Open in the editor: it will be updated next time']];
    }

    $last = last_values($member);
    $lines = [];

    $role = record_value('member', $record['post'], FIELDS['member']['Role']);
    if ($role !== null) {
        $role = str_replace("\n", ', ', $role);
        $current = trim((string) get_post_meta($member, 'role', true));
        $do = decide($current, $role, $last['role'] ?? null);
        $lines = [...$lines, ...change_line($do, 'Role', $current, $role)];
        if ($write && $do === 'change') {
            update_post_meta($member, 'role', wp_slash($role));
            update_post_meta($member, '_role', 'field_member_role');
        }
        $last['role'] = $do === 'kept' ? $last['role'] : $role;
    }

    $about = record_value('member', $record['post'], FIELDS['member']['About']);
    if ($about !== null) {
        $about = paragraphs($about);
        $current = trim(get_post($member)->post_content);
        $do = decide($current, $about, $last['about'] ?? null);
        $lines = [...$lines, ...change_line($do, 'About', text($current), text($about))];
        if ($write && $do === 'change') {
            wp_update_post(['ID' => $member, 'post_content' => wp_slash($about)]);
        }
        $last['about'] = $do === 'kept' ? $last['about'] : $about;
    }

    $lines = [...$lines, ...update_photo($member, $record['post'], 'Photo', $last, $write)];
    $lines = [...$lines, ...update_member_projects($member, $id, $teams, $last, $write)];

    if ($write) {
        update_post_meta($member, LAST, wp_slash($last));
    }

    return $lines;
}

/** Text as the block editor saves it: a paragraph per line. */
function paragraphs(string $text): string
{
    return implode("\n\n", array_map(
        fn ($line) => "<!-- wp:paragraph -->\n<p>".htmlspecialchars($line, ENT_NOQUOTES, 'UTF-8')."</p>\n<!-- /wp:paragraph -->",
        array_filter(explode("\n", $text), fn ($line) => $line !== ''),
    ));
}

/** @return array<int, array{do: string, text: string}> */
function update_member_projects(int $member, string $person, array $teams, array &$last, bool $write): array
{
    $incoming = $teams['people'][$person] ?? [];
    $before = $rows = member_rows($member);
    $known = (array) ($last['projects'] ?? []);
    $lines = $added = $removed = [];
    $name = fn (int $project) => plain(get_the_title($project));
    $inline = fn (string $roles) => str_replace("\n", ', ', $roles);

    foreach ($incoming as $project => $roles) {
        if (isset($rows[$project])) {
            $do = decide($rows[$project]['roles'], $roles, $known[$project] ?? null);
            $lines = [...$lines, ...change_line($do, 'Role on '.$name($project), $inline($rows[$project]['roles']), $inline($roles))];
            if ($do === 'change') {
                $rows[$project]['roles'] = $roles;
            }
            if ($do !== 'kept') {
                $known[$project] = $roles;
            }
        } elseif (! array_key_exists($project, $known)) {   // known but not here = an editor removed it
            $rows[$project] = ['roles' => $roles, 'panel' => false];
            $known[$project] = $roles;
            $added[] = $name($project).($roles === '' ? '' : " ({$inline($roles)})");
        }
    }

    // No longer on the project in OpenAsset: the row goes if it came from there and no editor has touched it
    foreach (array_diff_key($known, $incoming) as $project => $roles) {
        if (! in_array($project, $teams['complete'], true)) {
            continue;
        }
        if (isset($rows[$project]) && $rows[$project] === ['roles' => $roles, 'panel' => false]) {
            unset($rows[$project]);
            $removed[] = $name($project);
        }
        if (! isset($rows[$project])) {
            unset($known[$project]);
        }
    }

    if ($added) {
        $lines[] = ['do' => 'change', 'text' => 'Key projects, '.count($added).' more: '.implode(', ', $added)];
    }
    if ($removed) {
        $lines[] = ['do' => 'change', 'text' => 'Key projects, no longer in OpenAsset: '.implode(', ', $removed)];
    }
    if ($write && $rows !== $before) {
        save_member_rows($member, $rows);
    }
    $last['projects'] = $known;

    return $lines;
}

/**
 * Who worked on each linked project, from the projects' records and the people's.
 *
 * @return array{people: array<string, array<int, string>>, complete: int[]}  person => project => roles, one per line;
 *                                                                            complete = the projects whose list is whole
 */
function openasset_teams(): array
{
    $people = $complete = $projects = [];
    foreach (linked_posts('project') as $project) {
        $projects[(string) get_post_meta($project, LINK, true)] = $project;
    }
    $add = function (string $person, int $project, array $data) use (&$people): void {
        $all = array_filter(explode("\n", $people[$person][$project] ?? ''));
        foreach (is_array($data['roles']['rows'] ?? null) ? $data['roles']['rows'] : [] as $row) {
            $role = clean_role((string) ($row['project_role'] ?? ''));
            if ($role !== '' && ! in_array(simple($role), array_map(__NAMESPACE__.'\\simple', $all), true)) {
                $all[] = $role;
            }
        }
        $people[$person][$project] = implode("\n", $all);
    };

    $most = (int) connector_setting('data-options', 'number-of-roles') ?: 5;
    foreach (records('project') as $id => $record) {
        $data = get_post_meta($record['post'], 'openasset_data', true);
        if (! isset($projects[$id]) || ! is_array($data) || ! is_array($data['employees'] ?? null)) {
            continue;
        }
        foreach ($data['employees'] as $employee) {
            if (is_array($employee) && ! empty($employee['id'])) {
                $add((string) $employee['id'], $projects[$id], $employee);
            }
        }
        if (count($data['employees']) < $most) {
            $complete[] = $projects[$id];
        }
    }
    foreach (records('member') as $id => $record) {
        $data = get_post_meta($record['post'], 'openasset_data', true);
        foreach (is_array($data) && is_array($data['projects'] ?? null) ? $data['projects'] : [] as $project) {
            $linked = is_array($project) ? ($projects[(string) ($project['id'] ?? '')] ?? 0) : 0;
            if ($linked) {
                $add((string) $id, $linked, $project);
            }
        }
    }

    return ['people' => $people, 'complete' => $complete];
}

/** "Project Owner*" → "Project Owner" */
function clean_role(string $role): string
{
    return rtrim(str_replace("\n", ' ', text($role)), ' *');
}

/**
 * A member's rows; for members not saved since 0.15.4, their old list of projects.
 *
 * @return array<int, array{roles: string, panel: bool}> by project
 */
function member_rows(int $member): array
{
    $rows = [];
    if (! metadata_exists('post', $member, ROWS)) {
        foreach (array_filter(array_map('intval', (array) get_post_meta($member, 'key_projects', true))) as $project) {
            $rows[$project] = ['roles' => '', 'panel' => true];
        }

        return $rows;
    }
    for ($i = 0, $count = (int) get_post_meta($member, ROWS, true); $i < $count; $i++) {
        $project = (int) get_post_meta($member, ROWS."_{$i}_project", true);
        if ($project) {
            $rows[$project] = [
                'roles' => text((string) get_post_meta($member, ROWS."_{$i}_roles", true)),
                'panel' => (bool) get_post_meta($member, ROWS."_{$i}_panel", true),
            ];
        }
    }

    return $rows;
}

/** Saves the rows as ACF does. */
function save_member_rows(int $member, array $rows): void
{
    $old = metadata_exists('post', $member, ROWS) ? (int) get_post_meta($member, ROWS, true) : 0;
    $i = 0;
    foreach ($rows as $project => $row) {
        foreach (['project' => (string) $project, 'roles' => $row['roles'], 'panel' => $row['panel'] ? '1' : '0'] as $field => $value) {
            update_post_meta($member, ROWS."_{$i}_{$field}", wp_slash($value));
            update_post_meta($member, '_'.ROWS."_{$i}_{$field}", ROWS_KEY."_{$field}");
        }
        $i++;
    }
    for (; $i < $old; $i++) {
        foreach (['project', 'roles', 'panel'] as $field) {
            delete_post_meta($member, ROWS."_{$i}_{$field}");
            delete_post_meta($member, '_'.ROWS."_{$i}_{$field}");
        }
    }
    update_post_meta($member, ROWS, (string) count($rows));
    update_post_meta($member, '_'.ROWS, ROWS_KEY);
}
