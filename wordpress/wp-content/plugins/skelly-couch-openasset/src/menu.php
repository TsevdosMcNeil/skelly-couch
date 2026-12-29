<?php

/**
 * Our menu, under the official plugin's, and the warnings when that one isn't working.
 */

namespace SkellyCouch\OpenAsset;

add_action('admin_menu', function (): void {
    add_menu_page('OpenAsset report', 'S+C OpenAsset', 'edit_others_posts', 'sc-openasset', __NAMESPACE__.'\\report_page', 'dashicons-update', 31);
    add_submenu_page('sc-openasset', 'OpenAsset report', 'Report', 'edit_others_posts', 'sc-openasset', __NAMESPACE__.'\\report_page');
    add_submenu_page('sc-openasset', 'New in OpenAsset', 'New', 'edit_others_posts', 'sc-openasset-new', __NAMESPACE__.'\\new_page');
    add_submenu_page('sc-openasset', 'OpenAsset photos', 'Photos', 'edit_others_posts', 'sc-openasset-photos', __NAMESPACE__.'\\photos_page');
    add_submenu_page('sc-openasset', 'OpenAsset sectors', 'Sectors', 'manage_categories', 'sc-openasset-sectors', __NAMESPACE__.'\\sectors_page');
    add_submenu_page('sc-openasset', 'OpenAsset roles', 'Roles', 'edit_others_posts', 'sc-openasset-roles', __NAMESPACE__.'\\roles_page');
    add_submenu_page('sc-openasset', 'OpenAsset log', 'Log', 'edit_others_posts', 'sc-openasset-log', __NAMESPACE__.'\\log_page');
});

// Shown where projects, team and plugins are managed
add_action('admin_notices', function (): void {
    $screen = get_current_screen();
    $ours = str_starts_with((string) ($_GET['page'] ?? ''), 'sc-openasset');
    if (! $screen || (! $ours && ! in_array($screen->id, ['dashboard', 'plugins', 'edit-project', 'edit-member'], true))) {
        return;
    }
    $warning = connector_warning($screen->id === 'plugins');
    if ($warning !== '') {
        echo '<div class="notice notice-warning"><p><strong>Skelly + Couch – OpenAsset:</strong> '.wp_kses($warning, ['a' => ['href' => []]]).'</p></div>';
    }
});

/** What stops the official plugin from working ('' = nothing, or nothing this person can do). */
function connector_warning(bool $inPlugins): string
{
    $result = 'so projects and team members aren’t being updated from OpenAsset.';

    if (! connector_active()) {
        if (! current_user_can('activate_plugins')) {
            return '';
        }
        $installed = file_exists(WP_PLUGIN_DIR.'/openasset/openasset.php');

        return 'the official OpenAsset plugin '.($installed ? 'isn’t active' : 'isn’t installed').", {$result} ".($inPlugins
            ? ($installed ? 'Activate “OpenAsset” in this list.' : 'Install and activate “OpenAsset”.')
            : '<a href="'.esc_url(admin_url('plugins.php')).'">Go to Plugins</a>');
    }

    if (! connector_ready() && current_user_can('edit_others_posts')) {
        // Its setup page only opens for administrators
        return "the official OpenAsset plugin isn’t connected yet, {$result} It needs the OpenAsset licence: ".(current_user_can('manage_options')
            ? '<a href="'.esc_url(admin_url('admin.php?page=openasset#/setup')).'">finish its setup</a>'
            : 'ask an administrator to finish its setup.');
    }

    return '';
}
