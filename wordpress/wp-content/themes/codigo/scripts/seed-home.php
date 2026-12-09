<?php

/**
 * Seed: the homepage (/home/) built from blocks, as in the approved prototype, plus four sample News posts.
 *
 *   docker compose run --rm wpcli eval-file wp-content/themes/codigo/scripts/seed-home.php
 *
 * What it does (safe to run again: it updates the same page, posts and images):
 * - imports the prototype images from wp-content/uploads/prototype/ into the Media Library (once; found again by
 *   the meta key _sc_seed_source);
 * - creates the categories Awards, News and Thought Piece, and four sample posts (featured image, date, categories;
 *   the text is a placeholder), marked with the meta key _sc_seed;
 * - rewrites the content of the page /home/ (the old content stays in Revisions): Cover "Home hero" with Reveal,
 *   blue Section, Statements, News carousel in a slate Section, closing call to action;
 * - sets Settings → Reading → "Your homepage displays" to that page.
 *
 * It stops without changing anything if /home/ is open in the editor (edit lock less than 2½ minutes old).
 * The core block markup was generated with WordPress's own block serializer and checked against this site's editor
 * (WordPress 7.1: the Cover's image has data-object-fit="cover"), so it opens without "invalid block" warnings;
 * only ids and URLs are filled in here.
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

require_once ABSPATH.'wp-admin/includes/image.php';
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/media.php';
require_once ABSPATH.'wp-admin/includes/post.php';

$source = WP_CONTENT_DIR.'/uploads/prototype/';

/*
|--------------------------------------------------------------------------
| The home page, and the editor lock
|--------------------------------------------------------------------------
*/
$home = get_page_by_path('home', OBJECT, 'page');

if ($home) {
    $lock = (string) get_post_meta($home->ID, '_edit_lock', true);
    $time = (int) explode(':', $lock)[0];
    if ($time && time() - $time < 150) {
        WP_CLI::error('/home/ is open in the editor. Close it (or wait 2½ minutes) and run the seed again.');
    }
}

/*
|--------------------------------------------------------------------------
| Images (from the prototype)
|--------------------------------------------------------------------------
*/
$import = function (string $file, string $title, string $alt = '') use ($source): int {
    $found = get_posts([
        'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids',
        'meta_key' => '_sc_seed_source', 'meta_value' => $file,
    ]);
    if ($found) {
        return (int) $found[0];
    }
    if (! is_readable($source.$file)) {
        WP_CLI::error("Missing image: {$source}{$file}");
    }

    $tmp = wp_tempnam($file);
    copy($source.$file, $tmp);
    $id = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], 0, $title);
    if (is_wp_error($id)) {
        @unlink($tmp);
        WP_CLI::error("{$file}: ".$id->get_error_message());
    }
    update_post_meta($id, '_sc_seed_source', $file);
    update_post_meta($id, '_wp_attachment_image_alt', $alt);
    WP_CLI::log("Imported {$file} (#{$id})");

    return (int) $id;
};

$images = [];
foreach ([
    'alfriston' => ['alfriston.jpg', 'Alfriston School Swimming Pool', ''],
    'hero-xray' => ['hero-xray.jpg', 'Alfriston School Swimming Pool — x-ray', 'Alfriston School Swimming Pool, building services x-ray'],
    'appleby' => ['appleby.jpg', 'Appleby Blue Almshouse', 'Appleby Blue Almshouse'],
    'rhodes' => ['rhodes.jpg', 'Rhodes House', 'Rhodes House'],
    'farmiloe' => ['farmiloe.jpg', 'Farmiloe Building', 'Farmiloe Building'],
    'vitsoe' => ['vitsoe.jpg', 'Vitsœ', 'Vitsœ'],
    'notting-hill' => ['notting-hill.jpg', 'Notting Hill and Ealing School', 'Notting Hill and Ealing School'],
    'people' => ['people.jpg', 'Skelly + Couch engineers', 'Skelly + Couch engineers reviewing a material board'],
    'news-1' => ['news-1.jpg', 'News 1', ''],
    'news-2' => ['news-2.jpg', 'News 2', ''],
    'news-3' => ['news-3.jpg', 'News 3', ''],
] as $key => [$file, $title, $alt]) {
    $images[$key] = $import($file, $title, $alt);
}

/*
|--------------------------------------------------------------------------
| News: categories and four sample posts
|--------------------------------------------------------------------------
*/
$category = function (string $name): int {
    $term = get_term_by('name', $name, 'category');
    if ($term) {
        return (int) $term->term_id;
    }
    $made = wp_insert_term($name, 'category');
    if (is_wp_error($made)) {
        WP_CLI::error("Category {$name}: ".$made->get_error_message());
    }

    return (int) $made['term_id'];
};
$awards = $category('Awards');
$newsCat = $category('News');
$thought = $category('Thought Piece');

$placeholder = "<!-- wp:paragraph -->\n<p>Placeholder article for the homepage News carousel. Replace this text with the real story.</p>\n<!-- /wp:paragraph -->";

foreach ([
    'news-1' => ['Skelly + Couch’s RIBA National Awards high five', '2026-06-24 10:00:00', [$awards, $newsCat], 'news-1'],
    'news-2' => ['Appleby Blue Wins RIBA Stirling Prize 2025 in a Major Triple Victory', '2026-06-12 10:00:00', [$awards, $newsCat, $thought], 'news-2'],
    'news-3' => ['S + C Focus on Theatre', '2026-05-02 10:00:00', [$thought], 'news-3'],
    'news-4' => ['Inside the Farmiloe Building', '2026-04-15 10:00:00', [$newsCat, $thought], 'farmiloe'],
] as $key => [$title, $date, $cats, $image]) {
    $existing = get_posts(['post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed', 'meta_value' => $key]);
    $postarr = [
        'post_type' => 'post',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_content' => $placeholder,
        'post_date' => $date,
        'post_date_gmt' => get_gmt_from_date($date),
        'post_category' => $cats,
    ];
    if ($existing) {
        $postarr['ID'] = (int) $existing[0];
    }
    $id = wp_insert_post(wp_slash($postarr), true);
    if (is_wp_error($id)) {
        WP_CLI::error("{$title}: ".$id->get_error_message());
    }
    update_post_meta($id, '_sc_seed', $key);
    set_post_thumbnail($id, $images[$image]);
    WP_CLI::log(($existing ? 'Updated' : 'Created')." post: {$title} (#{$id})");
}

/*
|--------------------------------------------------------------------------
| Homepage content
|--------------------------------------------------------------------------
*/
$markup = [];
$markup['hero'] = <<<'MARKUP'
<!-- wp:cover {"url":"https://seed.invalid/hero-xray.jpg","id":900002,"alt":"Alfriston School Swimming Pool, building services x-ray","dimRatio":0,"isDark":false,"className":"is-style-home-hero"} -->
<div class="wp-block-cover is-light is-style-home-hero"><img class="wp-block-cover__image-background wp-image-900002" alt="Alfriston School Swimming Pool, building services x-ray" src="https://seed.invalid/hero-xray.jpg" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"level":1,"fontSize":"display"} -->
<h1 class="wp-block-heading has-display-font-size">Bringing life to buildings and buildings to life</h1>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-project"} -->
<div class="wp-block-button is-style-project"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/alfriston">Alfriston Swimming Pool</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover -->
MARKUP;
$markup['intro'] = <<<'MARKUP'
<!-- wp:paragraph {"fontSize":"lead"} -->
<p class="has-lead-font-size">Skelly + Couch are multi-award-winning building environment and services engineers. Our engineering shapes interactions between people and the built environment in a way that allows them to coexist in harmony.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"fontSize":"lead"} -->
<p class="has-lead-font-size">While much of what we do is out of sight, it is our work that brings life to buildings, and buildings to life.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-more"} -->
<div class="wp-block-button is-style-more"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/work">Discover our Work</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
MARKUP;
$markup['statements'] = <<<'MARKUP'
<!-- wp:group {"align":"full","className":"is-statements","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull is-statements"><!-- wp:paragraph {"fontSize":"display"} -->
<p class="has-display-font-size">Skelly + Couch are</p>
<!-- /wp:paragraph -->

<!-- wp:cover {"url":"https://seed.invalid/appleby.jpg","id":900003,"alt":"Appleby Blue Almshouse","dimRatio":0,"className":"is-style-panel"} -->
<div class="wp-block-cover is-style-panel"><img class="wp-block-cover__image-background wp-image-900003" alt="Appleby Blue Almshouse" src="https://seed.invalid/appleby.jpg" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"fontSize":"display"} -->
<h2 class="wp-block-heading has-display-font-size">harmonising people with nature</h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-project"} -->
<div class="wp-block-button is-style-project"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/appleby">Appleby Blue Almshouse</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover -->

<!-- wp:cover {"url":"https://seed.invalid/rhodes.jpg","id":900004,"alt":"Rhodes House","dimRatio":0,"className":"is-style-panel"} -->
<div class="wp-block-cover is-style-panel"><img class="wp-block-cover__image-background wp-image-900004" alt="Rhodes House" src="https://seed.invalid/rhodes.jpg" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"fontSize":"display"} -->
<h2 class="wp-block-heading has-display-font-size">thinking against the grain</h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-project"} -->
<div class="wp-block-button is-style-project"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/rhodes">Rhodes House</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover -->

<!-- wp:cover {"url":"https://seed.invalid/farmiloe.jpg","id":900005,"alt":"Farmiloe Building","dimRatio":0,"className":"is-style-panel"} -->
<div class="wp-block-cover is-style-panel"><img class="wp-block-cover__image-background wp-image-900005" alt="Farmiloe Building" src="https://seed.invalid/farmiloe.jpg" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"fontSize":"display"} -->
<h2 class="wp-block-heading has-display-font-size">united in curiosity</h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-project"} -->
<div class="wp-block-button is-style-project"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/farmiloe">Farmiloe Building</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover -->

<!-- wp:cover {"url":"https://seed.invalid/vitsoe.jpg","id":900006,"alt":"Vitsœ","dimRatio":0,"className":"is-style-panel"} -->
<div class="wp-block-cover is-style-panel"><img class="wp-block-cover__image-background wp-image-900006" alt="Vitsœ" src="https://seed.invalid/vitsoe.jpg" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"fontSize":"display"} -->
<h2 class="wp-block-heading has-display-font-size">applying collective intelligence</h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-project"} -->
<div class="wp-block-button is-style-project"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/vitsoe">Vitsœ</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover -->

<!-- wp:cover {"url":"https://seed.invalid/notting-hill.jpg","id":900007,"alt":"Notting Hill and Ealing School","dimRatio":0,"className":"is-style-panel"} -->
<div class="wp-block-cover is-style-panel"><img class="wp-block-cover__image-background wp-image-900007" alt="Notting Hill and Ealing School" src="https://seed.invalid/notting-hill.jpg" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"fontSize":"display"} -->
<h2 class="wp-block-heading has-display-font-size">collaborating with clarity</h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-project"} -->
<div class="wp-block-button is-style-project"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/notting-hill">Notting Hill and Ealing School</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover -->

<!-- wp:cover {"url":"https://seed.invalid/people.jpg","id":900008,"alt":"Skelly + Couch engineers reviewing a material board","dimRatio":0,"className":"is-style-panel"} -->
<div class="wp-block-cover is-style-panel"><img class="wp-block-cover__image-background wp-image-900008" alt="Skelly + Couch engineers reviewing a material board" src="https://seed.invalid/people.jpg" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:heading {"fontSize":"display"} -->
<h2 class="wp-block-heading has-display-font-size">a hotbed for growth</h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-project"} -->
<div class="wp-block-button is-style-project"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/people">People</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></div>
<!-- /wp:cover --></div>
<!-- /wp:group -->
MARKUP;
$markup['news'] = <<<'MARKUP'
<!-- wp:query {"queryId":1,"query":{"perPage":6,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"is-news"} -->
<div class="wp-block-query is-news"><!-- wp:group {"className":"news-head","layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"bottom"}} -->
<div class="wp-block-group news-head"><!-- wp:heading {"fontSize":"lead"} -->
<h2 class="wp-block-heading has-lead-font-size">News</h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-more"} -->
<div class="wp-block-button is-style-more"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/news">Read more</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:post-template -->
<!-- wp:post-featured-image {"aspectRatio":"1","sizeSlug":"large"} /-->

<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"lead"} /-->

<!-- wp:group {"className":"news-meta","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group news-meta"><!-- wp:post-date {"format":"d.m.y"} /-->

<!-- wp:post-terms {"term":"category","separator":" "} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
MARKUP;
$markup['cta'] = <<<'MARKUP'
<!-- wp:paragraph {"fontSize":"heading"} -->
<p class="has-heading-font-size">Our partnerships are enduring,<br>and constantly evolving.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-cta"} -->
<div class="wp-block-button is-style-cta"><a class="wp-block-button__link wp-element-button" href="https://seed.invalid/link/contact">Contact us to get started.</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
MARKUP;

// Fill in the images (ids, URLs) and links
$order = ['alfriston', 'hero-xray', 'appleby', 'rhodes', 'farmiloe', 'vitsoe', 'notting-hill', 'people'];
$project = function (string $title): string {
    $found = get_posts(['post_type' => 'project', 'post_status' => 'publish', 'numberposts' => 1, 'title' => $title, 'fields' => 'ids']);

    return $found ? get_permalink($found[0]) : home_url('/work/');
};
$replace = [
    'https://seed.invalid/link/work' => home_url('/work/'),
    'https://seed.invalid/link/news' => get_option('page_for_posts') ? get_permalink((int) get_option('page_for_posts')) : home_url('/news/'),
    'https://seed.invalid/link/contact' => home_url('/contact/'),
    'https://seed.invalid/link/alfriston' => $project('Alfriston Swimming Pool'),
    'https://seed.invalid/link/appleby' => $project('Appleby Blue Almshouse'),
    'https://seed.invalid/link/rhodes' => $project('Rhodes House'),
    'https://seed.invalid/link/farmiloe' => $project('Farmiloe Building'),
    'https://seed.invalid/link/vitsoe' => $project('Vitsœ'),
    'https://seed.invalid/link/notting-hill' => $project('Notting Hill and Ealing School'),
    'https://seed.invalid/link/people' => home_url('/practice/'),
];
foreach ($order as $i => $key) {
    $replace['https://seed.invalid/'.$key.'.jpg'] = wp_get_attachment_image_url($images[$key], 'full');
    $replace[(string) (900001 + $i)] = (string) $images[$key];
}
$markup = array_map(fn ($html) => strtr($html, $replace), $markup);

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

// Hero: Reveal on (the "before" photo, the window over the middle gable, the intro)
$hero = $blocks($markup['hero']);
$hero[0]['attrs']['reveal'] = [
    'enabled' => true,
    'id' => $images['alfriston'],
    'url' => wp_get_attachment_image_url($images['alfriston'], 'full'),
    'x' => 47, 'y' => 45.8, 'size' => 8.5,
    'mark' => true, 'trigger' => 'load', 'intro' => true, 'lift' => 4,
];

$content = serialize_blocks(array_merge(
    $hero,
    [$section(['backgroundColor' => 'blue', 'style' => ['dimensions' => ['minHeight' => '75vh']]], $blocks($markup['intro']))],
    $blocks($markup['statements']),
    [$section(['backgroundColor' => 'slate', 'anchor' => 'news'], $blocks($markup['news']))],
    [$section(['backgroundColor' => 'off-white', 'anchor' => 'contact', 'alignContent' => 'center', 'style' => ['dimensions' => ['minHeight' => '75vh']]], $blocks($markup['cta']))],
));

$page = [
    'post_type' => 'page',
    'post_status' => 'publish',
    'post_title' => 'Home',
    'post_name' => 'home',
    'post_content' => $content,
];
if ($home) {
    $page['ID'] = $home->ID;
    $page['post_title'] = $home->post_title;
}
$homeId = wp_insert_post(wp_slash($page), true);
if (is_wp_error($homeId)) {
    WP_CLI::error('Home: '.$homeId->get_error_message());
}
WP_CLI::log(($home ? 'Updated' : 'Created')." page /home/ (#{$homeId})");

update_option('show_on_front', 'page');
update_option('page_on_front', $homeId);
WP_CLI::success('Homepage seeded and set as the front page (Settings → Reading).');
