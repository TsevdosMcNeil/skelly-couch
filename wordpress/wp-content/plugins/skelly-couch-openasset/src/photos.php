<?php

/**
 * Photos that changed in OpenAsset: S+C OpenAsset → Photos.
 *
 * When a photo is replaced in OpenAsset, the new file arrives as another photo of the Media Library; the old one stays
 * (guard.php) and pages go on showing it. Featured images follow by themselves (update.php). For the photos inside pages
 * an editor decides here: Replace changes the photo everywhere it is used. Each page keeps a revision from before.
 */

namespace SkellyCouch\OpenAsset;

/** On a kept photo: since when nobody uses it (time) */
const UNUSED = '_sc_openasset_unused';

/** Days a kept photo that nobody uses stays, so an older revision of a page can still be restored */
const UNUSED_DAYS = 30;

/** ACF photo fields, when ACF can't tell what a field is */
const PHOTO_FIELDS = '/(^|_)(image|photo|highlight)$/';

/**
 * Puts a photo in the place of another, everywhere the old one is used.
 *
 * @return string[] what couldn't be changed, and why (empty = all done)
 */
function replace_photo(int $old, int $new): array
{
    $left = [];
    foreach (photo_usage($old) as $post) {
        if ($post === 0) {
            foreach (PHOTO_OPTIONS as $option) {
                if ((int) get_option($option, 0) === $old) {
                    update_option($option, (string) $new);
                }
            }

            continue;
        }
        $title = plain(get_the_title($post));
        if (! current_user_can('edit_post', $post)) {
            $left[] = "“{$title}”: you can’t edit it";

            continue;
        }
        if (is_being_edited($post)) {
            $left[] = "“{$title}”: it’s open in the editor";

            continue;
        }

        foreach (PHOTO_META as $key) {
            if ((int) get_post_meta($post, $key, true) === $old) {
                update_post_meta($post, $key, (string) $new);
            }
        }
        $content = get_post($post)->post_content;
        $changed = replace_in_content($content, $old, $new);
        if ($changed !== $content) {
            wp_update_post(['ID' => $post, 'post_content' => wp_slash($changed)]);
        }
        if (content_uses_photo(get_post($post)->post_content, $old, photo_path($old))) {
            $left[] = "“{$title}”: one use has to be changed by hand";
        }
    }

    return $left;
}

/**
 * The content with the new photo: its id in the blocks' settings and classes, and the files' addresses, each size by the
 * same size of the new photo. Only the blocks that use the photo are written again.
 */
function replace_in_content(string $content, int $old, int $new): string
{
    // The pattern of WordPress's own parser, for the opening comments that have settings
    $blocks = '/(<!--\s+wp:(?<name>(?:[a-z][a-z0-9_-]*\/)?[a-z][a-z0-9_-]*)\s+)(?<attrs>{(?:(?:[^}]+|}+(?=})|(?!}\s+\/?-->).)*+)?})(\s+\/?-->)/s';
    $path = photo_path($old);
    $result = preg_replace_callback($blocks, function (array $match) use ($old, $new, $path): string {
        $settings = json_decode($match['attrs']);   // objects: {} and [] stay different
        if (! $settings instanceof \stdClass || ! replace_in_settings($settings, $match['name'], $old, $new, $path)) {
            return $match[0];
        }

        return $match[1].serialize_block_attributes($settings).$match[4];
    }, $content);
    if ($result === null) {
        return $content;
    }

    $result = (string) preg_replace('/\bwp-image-'.$old.'\b/', 'wp-image-'.$new, $result);
    $result = (string) preg_replace('/\bdata-id="'.$old.'"/', 'data-id="'.$new.'"', $result);

    return replace_files($result, $old, $new);
}

/** Changes the photo's id in a block's settings, only where it's surely a photo. True = something changed. */
function replace_in_settings(\stdClass $settings, string $block, int $old, int $new, string $path): bool
{
    $changed = false;
    $put = function (\stdClass $object, string $key) use ($old, $new, &$changed): void {
        $value = $object->{$key} ?? null;
        if ((is_int($value) || is_string($value)) && (string) $value === (string) $old) {
            $object->{$key} = is_string($value) ? (string) $new : $new;
            $changed = true;
        }
    };

    $block = (string) preg_replace('#^core/#', '', $block);
    if (in_array($block, ['image', 'cover', 'video', 'file'], true)) {
        $put($settings, 'id');
    }
    if ($block === 'media-text') {
        $put($settings, 'mediaId');
    }
    if ($block === 'gallery' && is_array($settings->ids ?? null)) {
        foreach ($settings->ids as $i => $id) {
            if ((int) $id === $old) {
                $settings->ids[$i] = $new;
                $changed = true;
            }
        }
    }
    if (str_starts_with($block, 'acf/') && ($settings->data ?? null) instanceof \stdClass) {
        foreach (array_keys(get_object_vars($settings->data)) as $key) {
            if (! str_starts_with((string) $key, '_') && is_photo_field((string) $key, (string) ($settings->data->{"_{$key}"} ?? ''))) {
                $put($settings->data, (string) $key);
            }
        }
    }

    // Second pictures (aperture, reveal, a comment's or building's photo): an id next to the address of the photo's file
    $walk = function (mixed $value) use (&$walk, $put, $path): void {
        if ($value instanceof \stdClass && $path !== '' && is_string($value->url ?? null) && str_contains($value->url, $path)) {
            $put($value, 'id');
        }
        if ($value instanceof \stdClass || is_array($value)) {
            foreach ((array) $value as $inner) {
                $walk($inner);
            }
        }
    };
    $walk($settings);

    return $changed;
}

/** Is this ACF field a photo? A year or a quantity can be the same number as a photo's id. */
function is_photo_field(string $name, string $key): bool
{
    $field = $key !== '' && function_exists('acf_get_field') ? acf_get_field($key) : null;

    return $field ? in_array($field['type'] ?? '', ['image', 'file'], true) : preg_match(PHOTO_FIELDS, $name) === 1;
}

/** Changes the addresses of a photo's files, whatever the server's name in front of them. */
function replace_files(string $content, int $old, int $new): string
{
    $path = photo_path($old);
    $file = (string) get_post_meta($new, '_wp_attached_file', true);
    if ($path === '' || $file === '') {
        return $content;
    }

    $folder = fn (string $file) => str_contains($file, '/') ? dirname($file).'/' : '';
    $sizes = fn (int $photo) => (array) ((wp_get_attachment_metadata($photo) ?: [])['sizes'] ?? []);
    $newSizes = $sizes($new);
    $files = [];
    foreach ($sizes($old) as $name => $size) {
        if (isset($size['file'], $newSizes[$name]['file'])) {
            $files[$folder($path).$size['file']] = $folder($file).$newSizes[$name]['file'];
        }
    }

    return (string) preg_replace_callback(
        '#(?<![\w-])'.preg_quote($path, '#').'(-\d+x\d+|-scaled)?\.[a-z0-9]+#i',
        fn (array $match) => $files[$match[0]] ?? $file,
        $content,
    );
}

/** The same picture downloaded again (a project taken off the website and put back)? */
function same_picture(int $a, int $b): bool
{
    $md5 = (string) get_post_meta($a, 'md5_at_upload', true);

    return $md5 !== '' && $md5 === (string) get_post_meta($b, 'md5_at_upload', true);
}

/** Another shape: a crop, an aperture or a "+" may need moving. */
function other_shape(int $a, int $b): bool
{
    $shape = function (int $photo): float {
        $data = wp_get_attachment_metadata($photo) ?: [];

        return empty($data['height']) ? 0.0 : $data['width'] / $data['height'];
    };

    return abs($shape($a) - $shape($b)) > 0.02;
}

// After the update that follows a sync: the photos the sync wanted to delete and nobody uses any more
add_action('openasset_clear_sync_context', function (): void {
    $deleted = [];
    foreach (kept_photos() as $photo => $info) {
        $since = (int) get_post_meta($photo, UNUSED, true);
        if ($info['used']) {
            delete_post_meta($photo, UNUSED);
        } elseif (! $since) {
            update_post_meta($photo, UNUSED, time());
        } elseif ($since < time() - UNUSED_DAYS * DAY_IN_SECONDS) {
            $file = wp_basename((string) get_attached_file($photo));
            if (wp_delete_attachment($photo, true)) {
                $deleted[] = ['do' => 'change', 'text' => "Old photo deleted, nobody used it: {$file}"];
            }
        }
    }
    if ($deleted) {
        log_run([0 => $deleted]);
    }
}, 30);

/*
|--------------------------------------------------------------------------
| The page
|--------------------------------------------------------------------------
*/
function photos_page(): void
{
    $newer = $gone = [];
    foreach (kept_photos() as $photo => $info) {
        if ($info['used']) {
            $info['newer'] ? $newer[$photo] = $info : $gone[$photo] = $info;
        }
    }

    echo '<div class="wrap"><h1>Photos</h1>';
    $result = get_transient('sc_openasset_replaced_'.get_current_user_id());
    if (is_array($result)) {
        delete_transient('sc_openasset_replaced_'.get_current_user_id());
        printf('<div class="notice notice-%s is-dismissible"><p>%s</p>', $result['left'] ? 'warning' : 'success', esc_html($result['done'] === 1 ? '1 photo replaced.' : "{$result['done']} photos replaced."));
        foreach ($result['left'] as $line) {
            echo '<p>Not changed: '.esc_html($line).'</p>';
        }
        echo '</div>';
    }
    echo '<p>Photos used in pages that OpenAsset has changed or no longer sends. Pages keep the old photo until you replace it. Featured images of linked projects change by themselves.</p>';

    echo '<h2>A newer version exists</h2>';
    if ($newer) {
        if (count($newer) > 1) {
            replace_button(0, 'Replace all ('.count($newer).')', 'primary');
        }
        photos_table($newer);
    } else {
        echo '<p>None.</p>';
    }

    echo '<h2>No longer sent by OpenAsset</h2>';
    if ($gone) {
        echo '<p>Taken off, or the last sync failed. The pages still show them: choose another photo in the page if it shouldn’t be there.</p>';
        photos_table($gone);
    } else {
        echo '<p>None.</p>';
    }
    echo '</div>';
}

function photos_table(array $photos): void
{
    $picture = fn (int $photo) => '<a href="'.esc_url((string) wp_get_attachment_url($photo)).'" target="_blank" rel="noopener">'
        .wp_get_attachment_image($photo, 'medium', false, ['style' => 'width:180px;height:auto;display:block']).'</a><small>'.esc_html(wp_basename((string) get_attached_file($photo))).'</small>';

    echo '<table class="widefat striped" style="max-width:1100px;margin-top:12px"><thead><tr><th>On the website</th><th>In OpenAsset</th><th>Used in</th><th></th></tr></thead><tbody>';
    foreach ($photos as $photo => $info) {
        $where = array_map(function (int $post): string {
            $link = $post ? get_edit_post_link($post) : '';
            $name = esc_html($post ? plain(get_the_title($post)) : 'Codigo Theme settings');

            return $link ? '<a href="'.esc_url($link).'">'.$name.'</a>' : $name;
        }, $info['used']);
        echo '<tr><td>'.$picture($photo).'</td><td>'.($info['newer'] ? $picture($info['newer']) : '—').'</td><td>'.implode('<br>', $where).'</td><td>';
        if ($info['newer']) {
            if (same_picture($photo, $info['newer'])) {
                echo '<p>The same picture, downloaded again.</p>';
            } elseif (other_shape($photo, $info['newer'])) {
                echo '<p>It has another shape: check the page afterwards.</p>';
            }
            replace_button($photo, 'Replace');
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}

/** @param  int  $photo  0 = all */
function replace_button(int $photo, string $label, string $type = 'secondary'): void
{
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sc_openasset_replace"><input type="hidden" name="photo" value="'.esc_attr((string) $photo).'">';
    wp_nonce_field('sc-openasset-replace', '_wpnonce', false);
    submit_button($label, $type, 'submit', false, ['id' => "sc-replace-{$photo}"]);
    echo '</form>';
}

add_action('admin_post_sc_openasset_replace', function (): void {
    if (! current_user_can('edit_others_posts')) {
        wp_die('You can’t do this.', 403);
    }
    check_admin_referer('sc-openasset-replace');

    $chosen = absint($_POST['photo'] ?? 0);
    $done = 0;
    $left = $replaced = [];
    foreach (kept_photos() as $photo => $info) {
        if (! $info['newer'] || ! $info['used'] || ($chosen && $chosen !== $photo)) {
            continue;
        }
        $problems = replace_photo($photo, $info['newer']);
        $file = fn (int $photo) => wp_basename((string) get_attached_file($photo));
        foreach (array_diff($info['used'], photo_usage($photo)) as $post) {
            $replaced[$post][] = ['do' => 'change', 'text' => "Photo replaced: {$file($photo)} → {$file($info['newer'])}"];
        }
        $left = [...$left, ...$problems];
        $done += $problems ? 0 : 1;
    }
    if ($replaced) {
        log_run($replaced);
    }
    set_transient('sc_openasset_replaced_'.get_current_user_id(), ['done' => $done, 'left' => array_values(array_unique($left))], 300);
    wp_safe_redirect(admin_url('admin.php?page=sc-openasset-photos'));
    exit;
});
