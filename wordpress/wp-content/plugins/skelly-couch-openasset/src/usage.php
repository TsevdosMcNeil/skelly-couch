<?php

/**
 * Where a photo is used on the website: featured images, hero images, the default image and any block in any content
 * (also its second pictures: aperture, reveal, map buildings, a chapter's highlight).
 */

namespace SkellyCouch\OpenAsset;

/** Post meta and options that hold a photo's id */
const PHOTO_META = ['_thumbnail_id', 'hero_image'];
const PHOTO_OPTIONS = ['options_default_image', 'site_icon'];

/**
 * The posts that use a photo; id 0 = a site setting. Drafts and the bin count: they can come back.
 *
 * @return int[]
 */
function photo_usage(int $photo): array
{
    global $wpdb;

    $not = "p.post_type NOT IN ('revision', 'attachment', '".implode("', '", THEIR_TYPES)."') AND p.post_status <> 'auto-draft'";
    $used = [];

    foreach (PHOTO_OPTIONS as $option) {
        if ((int) get_option($option, 0) === $photo) {
            $used[] = 0;
        }
    }

    $keys = implode(', ', array_fill(0, count(PHOTO_META), '%s'));
    $used = array_merge($used, $wpdb->get_col($wpdb->prepare(
        "SELECT DISTINCT p.ID FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
         WHERE m.meta_key IN ({$keys}) AND m.meta_value = %s AND {$not}",
        ...[...PHOTO_META, (string) $photo],
    )));

    // Contents that mention the id or the file, then a closer look at each
    $file = photo_path($photo);
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT p.ID, p.post_content FROM {$wpdb->posts} p WHERE (p.post_content LIKE %s OR p.post_content LIKE %s) AND {$not}",
        '%'.$wpdb->esc_like((string) $photo).'%',
        '%'.$wpdb->esc_like($file !== '' ? $file : (string) $photo).'%',
    ));
    foreach ($rows as $row) {
        if (content_uses_photo($row->post_content, $photo, $file)) {
            $used[] = $row->ID;
        }
    }

    return array_values(array_unique(array_map('intval', $used)));
}

/** The photo's file from the uploads folder, without size or extension: "2026/12/rhodes-house" ('' = no file). */
function photo_path(int $photo): string
{
    $file = (string) get_post_meta($photo, '_wp_attached_file', true);

    return (string) preg_replace('/(-scaled)?\.[a-z0-9]+$/i', '', $file);
}

/** Does this content use the photo, by its id (in any block's settings or HTML) or by its file's address? */
function content_uses_photo(string $content, int $photo, string $file = ''): bool
{
    if (preg_match('/\bwp-image-'.$photo.'\b/', $content)) {
        return true;
    }
    // The same name plus a size, "-scaled" or the extension: "photo-1" isn't "photo-12"
    if ($file !== '' && preg_match('#'.preg_quote($file, '#').'(-\d+x\d+|-scaled)?\.[a-z0-9]+#i', $content)) {
        return true;
    }

    foreach (parse_blocks($content) as $block) {
        if (block_uses_photo($block, $photo)) {
            return true;
        }
    }

    return false;
}

function block_uses_photo(array $block, int $photo): bool
{
    $isAcf = str_starts_with((string) ($block['blockName'] ?? ''), 'acf/');
    if (settings_use_photo((array) ($block['attrs'] ?? []), $photo, $isAcf)) {
        return true;
    }
    foreach ($block['innerBlocks'] ?? [] as $inner) {
        if (block_uses_photo($inner, $photo)) {
            return true;
        }
    }

    return false;
}

/**
 * A block's settings, at any depth. Core blocks keep photos under a name ending in "id" or "ids"; ACF blocks keep them in
 * `data` under the field's name, so there any field counts, unless ACF says it isn't a photo (a year can be the same
 * number). Posts and photos share one numbering in WordPress: another post's id is never mistaken for this photo, but a
 * query's, a category's or a user's can be.
 */
function settings_use_photo(array $settings, int $photo, bool $anyField): bool
{
    foreach ($settings as $key => $value) {
        if (is_array($value)) {
            $list = array_is_list($value) && preg_match('/ids$/i', (string) $key) === 1;
            if (($list && in_array($photo, array_map('intval', array_filter($value, 'is_numeric')), true)) || settings_use_photo($value, $photo, $anyField)) {
                return true;
            }
        } elseif (is_numeric($value) && (int) $value === $photo && ($anyField ? may_be_photo($settings, (string) $key) : preg_match('/(?<!query|term|category|tag|author|user)id$/i', (string) $key))) {
            return true;
        }
    }

    return false;
}

/** An ACF block's field: a photo, or one ACF doesn't know? */
function may_be_photo(array $data, string $key): bool
{
    $reference = $data["_{$key}"] ?? null;
    $field = is_string($reference) && function_exists('acf_get_field') ? acf_get_field($reference) : null;

    return ! $field || in_array($field['type'] ?? '', ['image', 'file', 'gallery'], true);
}
