<?php

/**
 * Seed: the News page (/news/, Figma "News") and twelve placeholder posts, so the featured rows, the grid and its
 * page numbers can be seen working.
 *
 *   docker compose run --rm wpcli eval-file wp-content/themes/codigo/scripts/seed-news-page.php
 *
 * Run seed-home.php (and seed-news.php) first: they make the four sample posts and import the images used here.
 *
 * What it does (safe to run again: it updates the same page and posts):
 * - twelve placeholder posts (marked with the meta key _sc_seed = news-5 … news-16), dated before the four sample
 *   posts, so the newest three (as in the Figma: "RIBA National Awards high five", "Appleby Blue…", "S + C Focus on
 *   Theatre") are the featured rows and the grid has thirteen cards: two pages of twelve. The first title is the
 *   Figma's; the others are placeholders too (lorem ipsum). Two of them choose their own image shape (square, 4:3).
 *   Images: wp-content/uploads/prototype/news/news-5.jpg … news-16.jpg when there (e.g. exported from the Figma
 *   cards), otherwise the images imported by seed-home.php, in turn;
 * - the page /news/ ("Blocks only" template): off-white Section with the Categories block in the "Filter" style,
 *   News featured, off-white Section with News grid;
 * - Codigo Theme settings → News → "News page": that page. If it was Settings → Reading → "Posts page", that is
 *   cleared (WordPress never shows the content of the Posts page).
 *
 * It skips the page if it is open in the editor. The core block markup is what WordPress 7.1's editor saves
 * (checked with wp.blocks.serialize in a new draft); only ids and URLs are filled in here.
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

require_once ABSPATH.'wp-admin/includes/image.php';
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/media.php';

/*
|--------------------------------------------------------------------------
| Images
|--------------------------------------------------------------------------
*/
$library = [];
foreach (['appleby.jpg', 'rhodes.jpg', 'farmiloe.jpg', 'vitsoe.jpg', 'notting-hill.jpg', 'people.jpg', 'news-1.jpg', 'news-2.jpg', 'news-3.jpg', 'alfriston.jpg'] as $file) {
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed_source', 'meta_value' => $file]);
    if ($found) {
        $library[] = (int) $found[0];
    }
}
if (! $library) {
    WP_CLI::error('No images from seed-home.php: run it first.');
}

/** An image of our own for a post (uploads/prototype/news/{key}.jpg), imported once; else one from the library. */
$image = function (string $key, int $i) use ($library): int {
    $file = WP_CONTENT_DIR."/uploads/prototype/news/{$key}.jpg";
    if (is_readable($file)) {
        $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed_source', 'meta_value' => "news/{$key}.jpg"]);
        if ($found) {
            return (int) $found[0];
        }
        $tmp = wp_tempnam("{$key}.jpg");
        copy($file, $tmp);
        $id = media_handle_sideload(['name' => "{$key}.jpg", 'tmp_name' => $tmp], 0, $key);
        if (! is_wp_error($id)) {
            update_post_meta($id, '_sc_seed_source', "news/{$key}.jpg");
            WP_CLI::log("Imported news/{$key}.jpg (#{$id})");

            return (int) $id;
        }
        @unlink($tmp);
        WP_CLI::warning("news/{$key}.jpg: ".$id->get_error_message());
    }

    return $library[$i % count($library)];
};

/*
|--------------------------------------------------------------------------
| Placeholder posts
|--------------------------------------------------------------------------
*/
$category = fn (string $name) => (int) (get_term_by('name', $name, 'category')->term_id ?? 0);
$awards = $category('Awards');
$newsCat = $category('News');
$thought = $category('Thought Piece');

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

$text = <<<'MARKUP'
<!-- wp:paragraph -->
<p>Curabitur euismod bibendum ultricies. Integer leo ante, aliquam sit amet rhoncus at, lacinia ac justo. Nulla mattis sapien a erat venenatis pharetra. In ultricies arcu quis fermentum hendrerit. Aliquam eget odio at lorem mollis rutrum. Mauris felis augue, sollicitudin nec dolor eu, tempor porttitor metus. Suspendisse in sollicitudin nibh.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>In faucibus risus eget turpis porta, ac eleifend magna feugiat. Donec tempus, felis a hendrerit dictum, magna velit cursus nulla, eget venenatis libero felis vel tortor. Mauris nec turpis sollicitudin, pharetra eros et, tempus urna. Duis sit amet sodales lorem.</p>
<!-- /wp:paragraph -->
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

$postContent = serialize_blocks(array_merge($blocks($header), [$section(['backgroundColor' => 'off-white'], $blocks($text))]));

$titles = [
    'Lorem Ipsum Dolar Sit Amet',
    'Consectetur Adipiscing Elit',
    'Sed Do Eiusmod Tempor Incididunt',
    'Ut Labore et Dolore Magna Aliqua',
    'Ut Enim ad Minim Veniam',
    'Quis Nostrud Exercitation Ullamco',
    'Laboris Nisi ut Aliquip ex Ea Commodo',
    'Duis Aute Irure Dolor in Reprehenderit',
    'Voluptate Velit Esse Cillum',
    'Excepteur Sint Occaecat Cupidatat',
    'Sunt in Culpa Qui Officia',
    'Deserunt Mollit Anim id Est Laborum',
];
$categories = [[$newsCat], [$awards], [$thought], [$newsCat, $thought], [$awards, $newsCat], [$thought], [$newsCat], [$awards], [$thought, $newsCat], [$newsCat], [$awards, $thought], [$thought]];
$shapes = [2 => '1/1', 5 => '4/3'];   // two posts choose their own image shape ("News list" box)

foreach ($titles as $i => $title) {
    $key = 'news-'.($i + 5);
    $date = date('Y-m-d H:i:s', strtotime('2026-03-30 10:00:00') - $i * 9 * DAY_IN_SECONDS);   // before the sample posts
    $existing = get_posts(['post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed', 'meta_value' => $key]);

    $postarr = [
        'post_type' => 'post',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_content' => $postContent,
        'post_date' => $date,
        'post_date_gmt' => get_gmt_from_date($date),
        'post_category' => array_filter($categories[$i]),
    ];
    if ($existing) {
        $postarr['ID'] = (int) $existing[0];
    }
    $id = wp_insert_post(wp_slash($postarr), true);
    if (is_wp_error($id)) {
        WP_CLI::error("{$title}: ".$id->get_error_message());
    }
    update_post_meta($id, '_sc_seed', $key);
    set_post_thumbnail($id, $image($key, $i));
    if (isset($shapes[$i])) {
        update_post_meta($id, 'list_shape', $shapes[$i]);
        update_post_meta($id, '_list_shape', 'field_news_list_list_shape');
    }
    WP_CLI::log(($existing ? 'Updated' : 'Created')." post: {$title} (#{$id})");
}

/*
|--------------------------------------------------------------------------
| The News page
|--------------------------------------------------------------------------
*/
$filter = '<!-- wp:categories {"className":"is-style-filter"} /-->';

$featured = <<<'MARKUP'
<!-- wp:query {"queryId":1,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"scNews":"featured"},"className":"is-news-featured"} -->
<div class="wp-block-query is-news-featured"><!-- wp:post-template -->
<!-- wp:post-featured-image {"sizeSlug":"large"} /-->

<!-- wp:group {"className":"news-featured__text","layout":{"type":"default"}} -->
<div class="wp-block-group news-featured__text"><!-- wp:post-title {"isLink":true,"fontSize":"heading"} /-->

<!-- wp:group {"className":"news-meta","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group news-meta"><!-- wp:post-date {"format":"d.m.y","metadata":{"bindings":{"datetime":{"source":"core/post-data","args":{"field":"date"}}}}} /-->

<!-- wp:post-terms {"term":"category","separator":" "} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
MARKUP;

$grid = <<<'MARKUP'
<!-- wp:query {"queryId":2,"query":{"perPage":12,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"scNews":"grid"},"className":"is-news-grid"} -->
<div class="wp-block-query is-news-grid"><!-- wp:post-template -->
<!-- wp:post-featured-image {"sizeSlug":"large"} /-->

<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"lead"} /-->

<!-- wp:group {"className":"news-meta","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group news-meta"><!-- wp:post-date {"format":"d.m.y","metadata":{"bindings":{"datetime":{"source":"core/post-data","args":{"field":"date"}}}}} /-->

<!-- wp:post-terms {"term":"category","separator":" "} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template -->

<!-- wp:group {"className":"news-pages","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group news-pages"><!-- wp:paragraph {"fontSize":"lead"} -->
<p class="has-lead-font-size">Pages</p>
<!-- /wp:paragraph -->

<!-- wp:query-pagination {"showLabel":false,"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<!-- wp:query-pagination-numbers /-->
<!-- /wp:query-pagination --></div>
<!-- /wp:group --></div>
<!-- /wp:query -->
MARKUP;

$content = serialize_blocks(array_merge(
    [$section(['backgroundColor' => 'off-white'], $blocks($filter))],
    $blocks($featured),
    [$section(['backgroundColor' => 'off-white'], $blocks($grid))],
));

$page = get_page_by_path('news', OBJECT, 'page');
$skip = false;
if ($page) {
    $lock = (string) get_post_meta($page->ID, '_edit_lock', true);
    $time = (int) explode(':', $lock)[0];
    if ($time && time() - $time < 150) {
        WP_CLI::warning('/news/ is open in the editor: page skipped. Close it (or wait 2½ minutes) and run the seed again.');
        $skip = true;
    }
}

if (! $skip) {
    $pagearr = [
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $page ? $page->post_title : 'News',
        'post_name' => 'news',
        'post_content' => $content,
    ];
    if ($page) {
        $pagearr['ID'] = $page->ID;
    }
    $pageId = wp_insert_post(wp_slash($pagearr), true);
    if (is_wp_error($pageId)) {
        WP_CLI::error('News page: '.$pageId->get_error_message());
    }
    update_post_meta($pageId, '_wp_page_template', 'template-blocks.blade.php');
    WP_CLI::log(($page ? 'Updated' : 'Created')." page /news/ (#{$pageId})");

    if ((int) get_option('page_for_posts') === (int) $pageId) {
        update_option('page_for_posts', 0);
        WP_CLI::log('Settings → Reading → Posts page cleared (it was /news/).');
    }
    if (function_exists('update_field')) {
        update_field('news_page', $pageId, 'option');
    }
}

WP_CLI::success('News page and placeholder posts seeded.');
