<?php

/**
 * Photos in use are never deleted by a sync.
 *
 * The OpenAsset plugin deletes a photo from the Media Library when OpenAsset no longer lists it, when it is replaced (the
 * new one gets a new id), when the project leaves the website, and also when OpenAsset simply doesn't answer. Any page
 * using it would lose the picture. Here a photo from OpenAsset that is used on the website is kept, and marked so the
 * report shows it. Photos nobody uses are deleted as usual.
 */

namespace SkellyCouch\OpenAsset;

/** On a photo: when a sync wanted to delete it (time) */
const KEPT = '_sc_openasset_kept';

add_filter('pre_delete_attachment', function ($delete, \WP_Post $photo) {
    if ($delete !== null || ! is_openasset_photo($photo->ID) || deleted_by_a_person($photo->ID) || ! photo_usage($photo->ID)) {
        return $delete;
    }
    update_post_meta($photo->ID, KEPT, time());

    return false;   // anything but null stops WordPress; false = "not deleted"
}, 10, 2);

// The next sync lists the photo again: it was a failure, nothing to review
add_action('attachment_updated', function (int $photo): void {
    if (is_sync_running()) {
        delete_post_meta($photo, KEPT);
    }
});

function is_openasset_photo(int $photo): bool
{
    return (string) get_post_meta($photo, 'openasset_file_id', true) !== '';
}

function is_sync_running(): bool
{
    return doing_action('openasset_process_queue_item');
}

/** Someone deleting a photo by hand in the Media Library is asked by WordPress first, and may. Uninstalling isn't that. */
function deleted_by_a_person(int $photo): bool
{
    return ! is_sync_running()
        && ! wp_doing_cron()
        && ! defined('WP_UNINSTALL_PLUGIN')
        && ! (defined('WP_CLI') && WP_CLI)
        && current_user_can('delete_post', $photo);
}

/**
 * The photos kept against a sync. With `used` empty, nobody uses them any more: the sync won't come back for them, so
 * photos.php deletes them after a while.
 *
 * @return array<int, array{since: int, used: int[], newer: int}>  by photo; `newer` = the photo that replaces it (0 = none)
 */
function kept_photos(): array
{
    $kept = [];
    foreach (get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => KEPT, 'orderby' => 'ID', 'order' => 'ASC']) as $photo) {
        $kept[$photo] = ['since' => (int) get_post_meta($photo, KEPT, true), 'used' => photo_usage($photo), 'newer' => newer_photo($photo)];
    }

    return $kept;
}

/** The latest photo of the same OpenAsset file, if it isn't this one (0 = none). */
function newer_photo(int $photo): int
{
    $same = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'any',
        'numberposts' => 1,
        'fields' => 'ids',
        'orderby' => 'ID',
        'order' => 'DESC',
        'meta_key' => 'openasset_file_id',
        'meta_value' => (string) get_post_meta($photo, 'openasset_file_id', true),
    ]);
    $latest = (int) ($same[0] ?? 0);

    return $latest > $photo ? $latest : 0;
}
