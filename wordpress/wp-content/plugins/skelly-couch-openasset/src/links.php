<?php

/**
 * The link between a project (or team member) and its OpenAsset record, chosen by hand in the editor's "OpenAsset" box.
 * One record, one page.
 */

namespace SkellyCouch\OpenAsset;

/** The project or team member linked to a record (0 = none; the bin doesn't count). */
function linked_post(string $type, string $record, int $except = 0): int
{
    $found = $record === '' ? [] : get_posts([
        'post_type' => $type,
        'post_status' => ['publish', 'private', 'draft', 'pending', 'future'],
        'numberposts' => 1,
        'fields' => 'ids',
        'meta_key' => LINK,
        'meta_value' => $record,
        'exclude' => $except ? [$except] : [],
        'suppress_filters' => true,
    ]);

    return (int) ($found[0] ?? 0);
}

add_action('add_meta_boxes', function (string $type): void {
    if (isset(TYPES[$type])) {
        add_meta_box('sc-openasset', 'OpenAsset', __NAMESPACE__.'\\link_box', $type, 'side');
    }
});

function link_box(\WP_Post $post): void
{
    $current = (string) get_post_meta($post->ID, LINK, true);
    $records = records($post->post_type);

    if (! $records && $current === '') {
        echo '<p>'.esc_html(connector_active()
            ? 'OpenAsset hasn’t sent anything to the website yet.'
            : 'The OpenAsset plugin isn’t active.').'</p>';

        return;
    }

    wp_nonce_field('sc-openasset-link', 'sc_openasset_nonce');
    echo '<p><label for="sc-openasset-id">'.esc_html($post->post_type === 'member' ? 'Person in OpenAsset' : 'Project in OpenAsset').'</label></p>';
    echo '<select id="sc-openasset-id" name="sc_openasset_id" style="width:100%"><option value="">— Not linked —</option>';
    if ($current !== '' && ! isset($records[$current])) {
        printf('<option value="%s" selected>%s</option>', esc_attr($current), esc_html("#{$current} (OpenAsset doesn’t send it now)"));
    }
    foreach ($records as $id => $record) {
        $id = (string) $id;
        $other = linked_post($post->post_type, $id, $post->ID);
        $label = trim($record['code'].' '.$record['name']).($other ? ' (linked to “'.plain(get_the_title($other)).'”)' : '');
        printf('<option value="%s"%s%s>%s</option>', esc_attr($id), selected($id, $current, false), $other ? ' disabled' : '', esc_html($label));
    }
    echo '</select>';
    printf(
        '<p class="description">The next update fills %s from OpenAsset. The first time it replaces what is there; after that, what you change here stays.</p>',
        $post->post_type === 'member' ? 'Role, About, photo and Key projects' : 'Subtitle, Project details, Featured image, Sectors and Awards',
    );
}

add_action('save_post', function (int $id, \WP_Post $post): void {
    if (
        ! isset(TYPES[$post->post_type], $_POST['sc_openasset_id'], $_POST['sc_openasset_nonce'])
        || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        || (int) ($_POST['post_ID'] ?? 0) !== $id
        || ! wp_verify_nonce(sanitize_key($_POST['sc_openasset_nonce']), 'sc-openasset-link')
        || ! current_user_can('edit_post', $id)
    ) {
        return;
    }

    $record = preg_replace('/\D/', '', (string) wp_unslash($_POST['sc_openasset_id']));
    if ($record !== (string) get_post_meta($id, LINK, true)) {
        delete_post_meta($id, LAST);   // another record: its values are all new
    }
    if ($record === '') {
        delete_post_meta($id, LINK);
    } elseif (! linked_post($post->post_type, $record, $id)) {
        update_post_meta($id, LINK, $record);
    }
}, 10, 2);
