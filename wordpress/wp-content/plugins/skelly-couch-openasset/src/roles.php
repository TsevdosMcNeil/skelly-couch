<?php

/**
 * Which project roles show on the website: S+C OpenAsset → Roles. All of them, until an editor hides one. Hiding only
 * affects the website: the roles stay in the team members' "Key projects".
 */

namespace SkellyCouch\OpenAsset;

/** The hidden roles, as simple() writes them */
const HIDDEN_ROLES = 'sc_openasset_hidden_roles';

/** @return string[] */
function hidden_roles(): array
{
    $hidden = get_option(HIDDEN_ROLES);

    return is_array($hidden) ? $hidden : [];
}

// The theme asks this for the Team block (App\project_team())
add_filter('sc/project_roles', fn (array $roles): array => array_values(array_filter(
    $roles,
    fn ($role) => ! in_array(simple((string) $role), hidden_roles(), true),
)));

/**
 * Every role in the team members' "Key projects" and in OpenAsset.
 *
 * @return array<string, array{name: string, uses: int}>
 */
function all_roles(): array
{
    $roles = [];
    $add = function (string $lines, int $uses) use (&$roles): void {
        foreach (array_filter(explode("\n", $lines)) as $role) {
            $key = simple($role);
            $roles[$key] = ['name' => $roles[$key]['name'] ?? $role, 'uses' => ($roles[$key]['uses'] ?? 0) + $uses];
        }
    };
    foreach (get_posts(['post_type' => 'member', 'post_status' => ['publish', 'private', 'draft', 'pending', 'future'], 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true]) as $member) {
        foreach (member_rows($member) as $row) {
            $add($row['roles'], 1);
        }
    }
    foreach (openasset_teams()['people'] as $projects) {
        foreach ($projects as $lines) {
            $add($lines, 0);
        }
    }
    uasort($roles, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

    return $roles;
}

function roles_page(): void
{
    $roles = all_roles();
    $hidden = hidden_roles();

    echo '<div class="wrap"><h1>Roles</h1>';
    if (isset($_GET['saved'])) {
        echo '<div class="notice notice-success is-dismissible"><p>Saved.</p></div>';
    }
    echo '<p>The roles shown next to each person in a project’s Team list. Someone whose roles are all hidden still appears, with their job title.</p>';
    if (! $roles) {
        echo '<p>There are no roles yet. They come from OpenAsset, or from “Key projects” in each team member.</p></div>';

        return;
    }

    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sc_openasset_roles">';
    wp_nonce_field('sc-openasset-roles');
    echo '<table class="widefat striped" style="max-width:700px"><thead><tr><th>Show</th><th>Role</th><th>Times used</th></tr></thead><tbody>';
    foreach ($roles as $key => $role) {
        printf(
            '<tr><td><input type="hidden" name="sc_roles[]" value="%1$s"><input type="checkbox" id="sc-role-%1$s" name="sc_show[]" value="%1$s"%2$s></td><td><label for="sc-role-%1$s">%3$s</label></td><td>%4$d</td></tr>',
            esc_attr((string) $key),
            checked(! in_array((string) $key, $hidden, true), true, false),
            esc_html($role['name']),
            $role['uses'],
        );
    }
    echo '</tbody></table>';
    submit_button('Save');
    echo '</form></div>';
}

add_action('admin_post_sc_openasset_roles', function (): void {
    if (! current_user_can('edit_others_posts')) {
        wp_die('You can’t change this.', 403);
    }
    check_admin_referer('sc-openasset-roles');

    $keys = fn (string $field) => array_filter(array_map(fn ($key) => is_scalar($key) ? simple((string) $key) : '', (array) wp_unslash($_POST[$field] ?? [])));
    $listed = $keys('sc_roles');
    // A hidden role that isn't in the list now stays hidden
    $hidden = array_merge(array_diff(hidden_roles(), $listed), array_diff($listed, $keys('sc_show')));
    update_option(HIDDEN_ROLES, array_values(array_unique($hidden)));
    wp_safe_redirect(admin_url('admin.php?page=sc-openasset-roles&saved=1'));
    exit;
});
