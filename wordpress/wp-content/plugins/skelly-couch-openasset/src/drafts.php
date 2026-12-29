<?php

/**
 * Projects and people that OpenAsset sends and have no page here: S+C OpenAsset → New.
 *
 * "Create draft" makes the page, linked and filled: a project with the theme's layout (layout.php), a person with their
 * role, text and photo. Nothing is published. When a page with the same name exists, it is linked instead, never doubled.
 * Drafts can also be created by themselves after each sync (a tick on the page, off at first).
 */

namespace SkellyCouch\OpenAsset;

/** Setting: create drafts after each sync */
const AUTOMATIC = 'sc_openasset_automatic';

/** The records whose draft was created once: a deleted draft isn't created again by itself. [type => ids] */
const CREATED = 'sc_openasset_created';

/**
 * The records without a page.
 *
 * @return array<string, array{post: int, name: string, code: string, same: int, deleted: bool, photos: int, ready: bool}>
 *         same = the page with the same name, not linked (0 = none); ready = all its photos have arrived
 */
function new_records(string $type): array
{
    $created = array_map('strval', (array) (((array) get_option(CREATED, []))[$type] ?? []));
    $linked = $free = [];
    foreach (get_posts(['post_type' => $type, 'post_status' => ['publish', 'private', 'draft', 'pending', 'future'], 'numberposts' => -1, 'suppress_filters' => true]) as $post) {
        $record = (string) get_post_meta($post->ID, LINK, true);
        $record === '' ? $free[simple($post->post_title)] = $post->ID : $linked[$record] = true;
    }

    $new = [];
    foreach (array_diff_key(records($type), $linked) as $id => $record) {
        $photos = $type === 'project' ? count(record_photos($record['post'])) : 0;
        $new[$id] = $record + [
            'same' => $free[simple($record['name'])] ?? 0,
            'deleted' => in_array((string) $id, $created, true),
            'photos' => $photos + (get_post_meta($record['post'], '_thumbnail_id', true) ? 1 : 0),
            'ready' => ! get_post_meta($record['post'], '_oa_sync_partial', true),
        ];
    }

    return $new;
}

/** Creates a record's draft: linked, with its layout. update_all() fills the rest. */
function create_draft(string $type, string $id): int
{
    $record = records($type)[$id] ?? null;
    if (! $record || $record['name'] === '' || linked_post($type, $id)) {
        return 0;
    }

    $content = '';
    if ($type === 'project' && function_exists('App\\project_layout')) {
        $content = filled_layout(\App\project_layout(), $record['post']);
    }
    // After a sync there is no user, and WordPress would strip the layout's styles. The texts in it are escaped.
    $filtered = has_filter('content_save_pre', 'wp_filter_post_kses') !== false;
    if ($filtered) {
        kses_remove_filters();
    }
    $post = (int) wp_insert_post(wp_slash([
        'post_type' => $type,
        'post_title' => $record['name'],
        'post_status' => 'draft',
        'post_content' => $content,
        'meta_input' => [LINK => $id],
    ]));
    if ($filtered) {
        kses_init_filters();
    }
    if (! $post) {
        return 0;
    }
    if ($type === 'project' && function_exists('App\\project_hero_featured')) {
        \App\project_hero_featured($post);
    }

    $created = (array) get_option(CREATED, []);
    $created[$type] = array_values(array_unique([...(array) ($created[$type] ?? []), $id]));
    update_option(CREATED, $created, false);

    return $post;
}

/**
 * Creates the drafts of several records.
 *
 * @param  array<int, array{0: string, 1: string}>  $chosen  [type, id]
 * @return int[]  the new posts
 */
function create_drafts(array $chosen): array
{
    return array_values(array_filter(array_map(fn ($one) => create_draft($one[0], $one[1]), $chosen)));
}

/** @return array<int, array{0: string, 1: string}> what "Create all" and the automatic setting create */
function creatable(bool $automatic): array
{
    $chosen = [];
    foreach (array_keys(TYPES) as $type) {
        foreach (new_records($type) as $id => $record) {
            // By itself only when it's surely complete: its texts and photos are placed once
            $complete = $record['ready'] && $record['photos'] > 0;
            if (! $record['same'] && ! $record['deleted'] && (! $automatic || $complete)) {
                $chosen[] = [$type, (string) $id];
            }
        }
    }

    return $chosen;
}

/** @param  int[]  $posts */
function created_lines(array $posts): array
{
    return array_fill_keys($posts, [['do' => 'change', 'text' => 'New draft']]);
}

/*
|--------------------------------------------------------------------------
| The page
|--------------------------------------------------------------------------
*/
function new_page(): void
{
    echo '<div class="wrap"><h1>New in OpenAsset</h1>';
    if (isset($_GET['created'])) {
        $created = absint($_GET['created']);
        $text = isset($_GET['linked']) ? absint($_GET['linked']).' linked. The next update fills them.' : ($created === 1 ? '1 draft created.' : "{$created} drafts created.");
        echo '<div class="notice notice-success is-dismissible"><p>'.esc_html($text).'</p></div>';
    }
    echo '<p>Projects and people that OpenAsset sends and have no page here. A draft gets everything from OpenAsset; publishing it is up to you.</p>';
    if (function_exists('App\\project_layout') && \App\project_layout() === '') {
        echo '<div class="notice notice-warning inline"><p>No layout is chosen in Appearance → Codigo Theme settings → Projects: new projects would start without texts and photos in the page.</p></div>';
    }

    $new = array_combine(array_keys(TYPES), array_map(__NAMESPACE__.'\\new_records', array_keys(TYPES)));
    $all = count(creatable(false));
    if ($all > 1) {
        new_button('create', '', '', "Create all ({$all})", 'primary');
    }
    $same = count(array_filter(array_merge(...array_map('array_values', array_values($new))), fn ($record) => $record['same']));
    if ($same > 1) {
        new_button('link', '', '', "Link all with the same name ({$same})");
    }

    foreach (['project' => 'Projects', 'member' => 'Team'] as $type => $title) {
        echo '<h2>'.$title.'</h2>';
        if (! $new[$type]) {
            echo '<p>None.</p>';

            continue;
        }
        echo '<table class="widefat striped" style="max-width:1000px"><tbody>';
        foreach ($new[$type] as $id => $record) {
            $notes = [];
            if ($record['same']) {
                $notes[] = 'There is a page with this name: <a href="'.esc_url((string) get_edit_post_link($record['same'])).'">'.esc_html(plain(get_the_title($record['same']))).'</a>. Linking it replaces its data with OpenAsset’s.';
            }
            if ($record['deleted']) {
                $notes[] = 'Its page was deleted here.';
            }
            if (! $record['ready']) {
                $notes[] = 'Some photos haven’t arrived yet: better after the next sync.';
            }
            if (! $record['photos']) {
                $notes[] = 'No photos.';
            }
            echo '<tr><td style="width:35%"><strong>'.esc_html(trim("{$record['code']} {$record['name']}")).'</strong></td><td>'
                .($type === 'project' && $record['photos'] ? (int) $record['photos'].' photos. ' : '').implode(' ', $notes).'</td><td style="width:140px">';
            $record['same'] ? new_button('link', $type, (string) $id, 'Link') : new_button('create', $type, (string) $id, 'Create draft');
            echo '</td></tr>';
        }
        echo '</tbody></table>';
    }

    echo '<h2>Automatic</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sc_openasset_new"><input type="hidden" name="do" value="automatic">';
    wp_nonce_field('sc-openasset-new', '_wpnonce', false);
    echo '<p><label><input type="checkbox" name="automatic" value="1"'.checked((bool) get_option(AUTOMATIC), true, false).'> Create the drafts by themselves after each sync</label></p>'
        .'<p class="description">Not those with a page of the same name, deleted here before, or without photos: they wait in this list.</p>';
    submit_button('Save', 'secondary', 'submit', false, ['id' => 'sc-automatic']);
    echo '</form></div>';
}

/** @param  string  $id  '' = all */
function new_button(string $do, string $type, string $id, string $label, string $style = 'secondary'): void
{
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="display:inline-block;margin:0 8px 0 0"><input type="hidden" name="action" value="sc_openasset_new">'
        .'<input type="hidden" name="do" value="'.esc_attr($do).'"><input type="hidden" name="type" value="'.esc_attr($type).'"><input type="hidden" name="record" value="'.esc_attr($id).'">';
    wp_nonce_field('sc-openasset-new', '_wpnonce', false);
    submit_button($label, $style, 'submit', false, ['id' => trim("sc-{$do}-{$type}-{$id}", '-')]);
    echo '</form>';
}

add_action('admin_post_sc_openasset_new', function (): void {
    if (! current_user_can('edit_others_posts')) {
        wp_die('You can’t do this.', 403);
    }
    check_admin_referer('sc-openasset-new');

    $page = admin_url('admin.php?page=sc-openasset-new');
    $do = sanitize_key($_POST['do'] ?? '');
    $type = sanitize_key($_POST['type'] ?? '');
    $id = preg_replace('/\D/', '', (string) wp_unslash($_POST['record'] ?? ''));
    $one = isset(TYPES[$type]) && $id !== '';

    if ($do === 'automatic') {
        update_option(AUTOMATIC, empty($_POST['automatic']) ? '' : '1');
    } elseif ($do === 'link') {
        $linked = 0;
        foreach ($one ? [$type] : array_keys(TYPES) as $each) {
            foreach (new_records($each) as $record => $info) {
                if ($info['same'] && (! $one || (string) $record === $id) && current_user_can('edit_post', $info['same'])) {
                    delete_post_meta($info['same'], LAST);
                    update_post_meta($info['same'], LINK, (string) $record);
                    $linked++;
                }
            }
        }
        $page .= "&created=0&linked={$linked}";
    } elseif ($do === 'create') {
        $posts = create_drafts($one ? [[$type, $id]] : creatable(false));
        log_run(created_lines($posts), update_all(true));
        $page .= '&created='.count($posts);
    }
    wp_safe_redirect($page);
    exit;
});
