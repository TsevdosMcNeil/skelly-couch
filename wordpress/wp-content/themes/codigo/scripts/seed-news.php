<?php

/**
 * Seed: the four sample News posts (made by seed-home.php) built from blocks, as in the Figma "News - Single Page".
 *
 *   docker compose run --rm wpcli eval-file wp-content/themes/codigo/scripts/seed-news.php
 *
 * Run seed-home.php first: it makes the posts, their categories and featured images, and imports the images used here.
 *
 * What it does (safe to run again: it rewrites the same four posts; the old content stays in Revisions):
 * - Post header (core Group variation: featured image, title, date, categories, slate band);
 * - an off-white Section: two paragraphs, two square images side by side (the left one with a growing "+" note, as in
 *   George's "ImageCommentHover"), a paragraph, "+ Back to all entries" (Plus link), a wide image. The text is a
 *   placeholder (lorem ipsum, as in the Figma);
 * - Related: post 1 picks Rhodes House (blue) and post 2 (off-white), as in the Figma; post 2 picks three cards
 *   (a carousel); posts 3 and 4 are left empty, so they show the automatic cards (same categories).
 *
 * It skips a post that is open in the editor (edit lock less than 2½ minutes old).
 * The core block markup matches what WordPress 7.1's editor saves (checked with wp.blocks.parse in a new draft);
 * only ids and URLs are filled in here.
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

/*
|--------------------------------------------------------------------------
| The posts and images made by seed-home.php
|--------------------------------------------------------------------------
*/
$post = function (string $key): int {
    $found = get_posts(['post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed', 'meta_value' => $key]);

    return $found ? (int) $found[0] : 0;
};
$image = function (string $file): int {
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed_source', 'meta_value' => $file]);
    if (! $found) {
        WP_CLI::error("Image {$file} not found: run seed-home.php first.");
    }

    return (int) $found[0];
};

$posts = [];
foreach (['news-1', 'news-2', 'news-3', 'news-4'] as $key) {
    $posts[$key] = $post($key) ?: WP_CLI::error("Post {$key} not found: run seed-home.php first.");
}

$rhodes = get_posts(['post_type' => 'project', 'post_status' => 'publish', 'numberposts' => 1, 'title' => 'Rhodes House', 'fields' => 'ids']);
$rhodes = $rhodes ? (int) $rhodes[0] : 0;
if (! $rhodes) {
    WP_CLI::warning('No published project "Rhodes House": post 1 and post 2 get News cards only.');
}

/*
|--------------------------------------------------------------------------
| Block markup
|--------------------------------------------------------------------------
*/
$header = <<<'MARKUP'
<!-- wp:group {"className":"is-post-header","backgroundColor":"slate","textColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group is-post-header has-white-color has-slate-background-color has-text-color has-background"><!-- wp:post-featured-image {"sizeSlug":"full"} /-->

<!-- wp:group {"className":"post-header__text","layout":{"type":"default"}} -->
<div class="wp-block-group post-header__text"><!-- wp:post-title {"level":1,"fontSize":"heading"} /-->

<!-- wp:group {"className":"post-header__meta","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group post-header__meta"><!-- wp:post-date {"format":"d.m.y","metadata":{"bindings":{"datetime":{"source":"core/post-data","args":{"field":"date"}}}}} /-->

<!-- wp:post-terms {"term":"category","separator":" "} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
MARKUP;

$body = <<<'MARKUP'
<!-- wp:paragraph -->
<p>Curabitur euismod bibendum ultricies. Integer leo ante, aliquam sit amet rhoncus at, lacinia ac justo. Nulla mattis sapien a erat venenatis pharetra. In ultricies arcu quis fermentum hendrerit. Aliquam eget odio at lorem mollis rutrum. Mauris felis augue, sollicitudin nec dolor eu, tempor porttitor metus. Suspendisse in sollicitudin nibh.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>In faucibus risus eget turpis porta, ac eleifend magna feugiat. Donec tempus, felis a hendrerit dictum, magna velit cursus nulla, eget venenatis libero felis vel tortor. Mauris nec turpis sollicitudin, pharetra eros et, tempus urna. Duis sit amet sodales lorem. Integer varius libero nec sem ullamcorper porttitor. Integer ac dolor est. Praesent non tellus aliquam, non vehicula mi nisl et purus. Morbi massa orci, ultricies quis tortor nec, tincidunt suscipit purus.</p>
<!-- /wp:paragraph -->

<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:image {"id":900001,"aspectRatio":"1","scale":"cover","sizeSlug":"large","linkDestination":"none","comments":[{"x":0,"y":0,"anchor":"top-left","style":"grow","text":"Lorem ipsum dolar sit amet","plusInset":25}],"commentsDarken":0} -->
<figure class="wp-block-image size-large"><img src="https://seed.invalid/900001.jpg" alt="" class="wp-image-900001" style="aspect-ratio:1;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:image {"id":900002,"aspectRatio":"1","scale":"cover","sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="https://seed.invalid/900002.jpg" alt="" class="wp-image-900002" style="aspect-ratio:1;object-fit:cover"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:paragraph -->
<p>Curabitur euismod bibendum ultricies. Integer leo ante, aliquam sit amet rhoncus at, lacinia ac justo. Nulla mattis sapien a erat venenatis pharetra. In ultricies arcu quis fermentum hendrerit. Aliquam eget odio at lorem mollis rutrum. Mauris felis augue, sollicitudin nec dolor eu, tempor porttitor metus. Suspendisse in sollicitudin nibh.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-plus"} -->
<div class="wp-block-button is-style-plus"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/news">Back to all entries</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:image {"id":900003,"sizeSlug":"full","linkDestination":"none","align":"wide"} -->
<figure class="wp-block-image alignwide size-full"><img src="https://seed.invalid/900003.jpg" alt="" class="wp-image-900003"/></figure>
<!-- /wp:image -->
MARKUP;

/** Parsed blocks, without the empty "freeform" blocks between them. */
$blocks = fn (string $html) => array_values(array_filter(parse_blocks($html), fn ($b) => $b['blockName'] !== null));

/** An ACF Section block holding the given blocks (ACF's stored format: name, data with field keys, mode). */
$sectionFields = function_exists('acf_get_block_fields') ? acf_get_block_fields(['name' => 'acf/section']) : [];
$section = function (array $attrs, array $inner) use ($sectionFields): array {
    $data = [];
    foreach ($sectionFields as $field) {
        $data[$field['name']] = '';
        $data['_'.$field['name']] = $field['key'];
    }

    return [
        'blockName' => 'acf/section',
        'attrs' => ['name' => 'acf/section', 'data' => $data, 'mode' => 'preview'] + $attrs,
        'innerBlocks' => $inner,
        'innerHTML' => '',
        'innerContent' => array_fill(0, count($inner), null),
    ];
};

/*
|--------------------------------------------------------------------------
| Related fields (app/Fields/Related.php), by key
|--------------------------------------------------------------------------
*/
$keys = [];
$group = function_exists('acf_get_field_group') ? acf_get_field_group('group_related') : null;
foreach ($group ? acf_get_fields($group) : [] as $field) {
    $keys[$field['name']] = $field['key'];
    foreach ($field['sub_fields'] ?? [] as $sub) {
        $keys[$sub['name']] = $sub['key'];
    }
}
foreach (['related_show', 'related_items', 'related_post', 'related_colour'] as $name) {
    if (! isset($keys[$name])) {
        WP_CLI::error("Related field {$name} not found: is the patch applied and ACF active?");
    }
}
$card = fn (int $id, ?string $colour = null) => [$keys['related_post'] => $id, $keys['related_colour'] => $colour ?? ''];

/*
|--------------------------------------------------------------------------
| The posts: images (two squares, one wide) and Related cards
|--------------------------------------------------------------------------
*/
$plan = [
    'news-1' => [['rhodes.jpg', 'appleby.jpg', 'notting-hill.jpg'], array_filter([$rhodes ? $card($rhodes) : null, $card($posts['news-2'], 'off-white')])],
    'news-2' => [['appleby.jpg', 'people.jpg', 'vitsoe.jpg'], array_filter([$rhodes ? $card($rhodes) : null, $card($posts['news-1']), $card($posts['news-3'], 'off-white')])],
    'news-3' => [['farmiloe.jpg', 'rhodes.jpg', 'alfriston.jpg'], []],
    'news-4' => [['vitsoe.jpg', 'notting-hill.jpg', 'rhodes.jpg'], []],
];

foreach ($plan as $key => [$files, $cards]) {
    $id = $posts[$key];

    $lock = (string) get_post_meta($id, '_edit_lock', true);
    $time = (int) explode(':', $lock)[0];
    if ($time && time() - $time < 150) {
        WP_CLI::warning(get_the_title($id).' is open in the editor: skipped. Close it (or wait 2½ minutes) and run the seed again.');
        continue;
    }

    $replace = ['https://seed.invalid/link/news' => get_option('page_for_posts') ? get_permalink((int) get_option('page_for_posts')) : home_url('/news/')];
    foreach (array_values($files) as $i => $file) {
        $media = $image($file);
        $placeholder = (string) (900001 + $i);
        $replace['https://seed.invalid/'.$placeholder.'.jpg'] = wp_get_attachment_image_url($media, $i < 2 ? 'large' : 'full');
        $replace[$placeholder] = (string) $media;
    }

    $content = serialize_blocks(array_merge(
        $blocks($header),
        [$section(['backgroundColor' => 'off-white'], $blocks(strtr($body, $replace)))],
    ));

    $saved = wp_update_post(wp_slash(['ID' => $id, 'post_content' => $content]), true);
    if (is_wp_error($saved)) {
        WP_CLI::error(get_the_title($id).': '.$saved->get_error_message());
    }

    update_field($keys['related_show'], 1, $id);
    update_field($keys['related_items'], array_values($cards), $id);

    WP_CLI::log(sprintf('Updated post: %s (#%d), %s', get_the_title($id), $id, $cards ? count($cards).' related cards' : 'automatic related cards'));
}

WP_CLI::success('News posts seeded.');
