<?php

/**
 * People (0.10.3; Figma: Practice, "People"; People.mov): team members (post type `member`, app/post-types.php) live
 * on the Practice page, in the People grid (Team block, style "Practice"), not on pages of their own.
 *
 * - `people_url($slug)`: /practice/?member=<slug>#people, the Practice page with that member's panel open (the grid
 *   opens it from `?member=`, components/people.js); without a slug, /practice/#people. The Practice page is found by
 *   its slug `practice` (filter `sc/people_page` to use another page).
 * - A member's permalink is that address, so every link to a member (Team rows on projects) goes to the grid.
 *   (0.10.6) Members have no pages of their own (post type not public, no rewrite rules, no query var: app/post-types.php);
 *   the old /people/<slug>/ rules are removed once (option `sc_people_rewrite`).
 * - `people_members()`: every published member for the grid, in the order dragged in the Team list.
 * - `member_projects($id)` (0.15.4): a member's projects with their roles; `project_team($id)`: a project's people.
 */

namespace App;

/** The page that holds the People grid (default: the page with the slug `practice`). */
function people_page(): ?\WP_Post
{
    return apply_filters('sc/people_page', get_page_by_path('practice')) ?: null;
}

/** That page's address. */
function people_page_url(): string
{
    $page = people_page();

    return $page ? (string) get_permalink($page) : home_url('/practice/');
}

/** The People grid on the Practice page, with a member's panel open when a slug is given. */
function people_url(string $slug = ''): string
{
    $url = people_page_url();

    return ($slug !== '' ? add_query_arg('member', $slug, $url) : $url).'#people';
}

/**
 * Members' links point to the People grid.
 */
add_filter('post_type_link', function (string $link, \WP_Post $post): string {
    return $post->post_type === 'member' && $post->post_status === 'publish' ? people_url($post->post_name) : $link;
}, 10, 2);

/**
 * Members no longer have /people/<slug>/ pages (0.10.6): rebuild the rewrite rules once so the old ones go.
 */
add_action('init', function (): void {
    if (get_option('sc_people_rewrite') !== '1') {
        flush_rewrite_rules(false);
        update_option('sc_people_rewrite', '1');
    }
}, 99);

/**
 * A member's "Key projects" (app/Fields/MemberProjects.php): project, roles on it, and whether it shows in their panel.
 * Members not saved since 0.15.4 have the old list of projects: no roles, all in the panel.
 *
 * @return array<int, array{project: int, roles: string[], panel: bool}>
 */
function member_projects(int $member): array
{
    if (! metadata_exists('post', $member, 'project_roles')) {
        $old = array_filter(array_map('intval', (array) get_post_meta($member, 'key_projects', true)));

        return array_values(array_map(fn ($id) => ['project' => $id, 'roles' => [], 'panel' => true], $old));
    }

    $rows = [];
    for ($i = 0, $count = (int) get_post_meta($member, 'project_roles', true); $i < $count; $i++) {
        $value = fn (string $field) => get_post_meta($member, "project_roles_{$i}_{$field}", true);
        if ((int) $value('project')) {
            $rows[] = [
                'project' => (int) $value('project'),
                'roles' => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $value('roles')) ?: []))),
                'panel' => (bool) $value('panel'),
            ];
        }
    }

    return $rows;
}

/**
 * The published members who worked on a project, in the Team list's dragged order: name, role on the project (their job
 * title when they have none) and their link on the Practice page.
 *
 * @return array<int, array{name: string, role: string, url: string}>
 */
function project_team(int $project): array
{
    $team = [];
    foreach (people_posts() as $member) {
        foreach (member_projects($member->ID) as $row) {
            if ($row['project'] !== $project) {
                continue;
            }
            // Which roles show is chosen in S+C OpenAsset → Roles (our OpenAsset plugin)
            $roles = (array) apply_filters('sc/project_roles', $row['roles'], $project, $member->ID);
            $team[] = [
                // get_the_title() returns HTML (& → &#038;); decode it, Blade escapes it again
                'name' => html_entity_decode(get_the_title($member), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'role' => implode(', ', $roles) ?: (string) get_post_meta($member->ID, 'role', true),
                'url' => people_url($member->post_name),
            ];
            break;
        }
    }

    return $team;
}

/** @return \WP_Post[] the published members, in the order dragged in the Team list */
function people_posts(): array
{
    return get_posts([
        'post_type' => 'member',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
        // the order dragged in the Team list exactly (the ordering plugin only sets menu_order)
        'suppress_filters' => true,
    ]);
}

// The editor shows the old list of projects as rows until the member is saved
add_filter('acf/load_value/key=field_member_projects_project_roles', function ($value, $post_id) {
    if (! is_numeric($post_id) || metadata_exists('post', (int) $post_id, 'project_roles')) {
        return $value;
    }

    return array_map(fn ($row) => [
        'field_member_projects_project_roles_project' => $row['project'],
        'field_member_projects_project_roles_roles' => '',
        'field_member_projects_project_roles_panel' => 1,
    ], member_projects((int) $post_id)) ?: $value;
}, 10, 2);

/**
 * Every published member for the People grid: slug, name, role, photo (featured image, square crop by CSS), About
 * (the editor content, rendered), key projects (name + link; published and ticked for the panel) and "Leave a gap before" (`gap_before`).
 *
 * @return array<int, array{id: int, slug: string, name: string, role: string, photo: int, about: string, projects: array<int, array{name: string, url: string}>, gap: bool}>
 */
function people_members(): array
{
    return array_map(function (\WP_Post $member): array {
        $projects = [];
        foreach (member_projects($member->ID) as ['project' => $id, 'panel' => $panel]) {
            if ($panel && get_post_status($id) === 'publish') {
                $projects[] = [
                    'name' => html_entity_decode(get_the_title($id), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => (string) get_permalink($id),
                ];
            }
        }

        return [
            'id' => $member->ID,
            'slug' => $member->post_name,
            // get_the_title() returns HTML (& → &#038;); decode it, Blade escapes it again
            'name' => html_entity_decode(get_the_title($member), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'role' => (string) get_post_meta($member->ID, 'role', true),
            'photo' => (int) get_post_thumbnail_id($member),
            // the About text as the editor's blocks render it (paragraphs)
            'about' => trim($member->post_content) === '' ? '' : trim(apply_filters('the_content', $member->post_content)),
            'projects' => $projects,
            'gap' => (bool) get_post_meta($member->ID, 'gap_before', true),
        ];
    }, people_posts());
}

/*
|--------------------------------------------------------------------------
| Editing members (0.10.4, Pablo: "make editing easier")
|--------------------------------------------------------------------------
*/

/**
 * The member editor: a large title (Name) and the About text in a centred column the size of a readable text
 * (the canvas has no page layout for members, so the title was Body size against the left edge). Added to the
 * editor canvas's styles for members only (WordPress scopes them to the canvas).
 */
add_filter('block_editor_settings_all', function (array $settings, $context): array {
    if (($context->post->post_type ?? '') !== 'member') {
        return $settings;
    }
    $settings['styles'][] = ['css' => <<<'CSS'
.is-root-container, .editor-post-title { box-sizing: border-box; max-width: 760px; margin-left: auto !important; margin-right: auto !important; padding-left: 24px; padding-right: 24px; }
.editor-post-title { margin-top: 64px !important; margin-bottom: 32px !important; padding-top: 8px; padding-bottom: 12px; border-bottom: 1px solid #ddd; font-size: 40px !important; line-height: 1.15 !important; font-weight: 400; }
.is-root-container { padding-bottom: 64px; font-size: 18px; line-height: 1.5; }
.is-root-container > * + * { margin-top: 1em !important; }
CSS];

    return $settings;
}, 10, 2);

/**
 * The Team list (Team in the admin menu): a "Photo" column (the featured image, 60 square) before the name.
 */
add_filter('manage_member_posts_columns', function (array $columns): array {
    $out = [];
    foreach ($columns as $key => $label) {
        if ($key === 'title') {
            $out['member_photo'] = __('Photo', 'sage');
        }
        $out[$key] = $label;
    }

    return $out;
});

add_action('manage_member_posts_custom_column', function (string $column, int $post_id): void {
    if ($column !== 'member_photo') {
        return;
    }
    $photo = get_post_thumbnail_id($post_id);
    echo $photo
        ? wp_get_attachment_image($photo, 'thumbnail', false, ['style' => 'display:block;width:60px;height:60px;object-fit:cover;', 'alt' => ''])
        : '<span aria-hidden="true" style="display:block;width:60px;height:60px;background:#f0f0f1;"></span>';
}, 10, 2);

add_action('admin_head-edit.php', function (): void {
    if ((get_current_screen()->post_type ?? '') === 'member') {
        echo '<style>.post-type-member .column-member_photo { width: 76px; }</style>';
    }
});
