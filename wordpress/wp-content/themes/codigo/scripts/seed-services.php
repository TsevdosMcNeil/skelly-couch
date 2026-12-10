<?php

/**
 * Seed: the Services page (/services/, Figma "Services"), built from blocks like Rhodes House: an opening band, then
 * one Chapter per sector.
 *
 *   docker compose run --rm wpcli eval-file wp-content/themes/codigo/scripts/seed-services.php
 *
 * It fills the page /services/ if it exists (it keeps its title), otherwise it creates it. Safe to run again: it
 * rewrites the same page. Run seed-home.php first: its images are the placeholders here (the real ones are added
 * later in the editor).
 *
 * The page ("Blocks only" template), top to bottom:
 * - Contents, style "Page top": the big title (H1), the chapter list at the bottom left, the intro Paragraph beside
 *   it, and the full-width photo (Image style "Full screen") under the band;
 * - seven Chapters (white / off-white), "Show the page title on the left" off. Inside, one of three layouts as in the
 *   Figma: text, Columns (small image + caption | large image), "Plus on hover" link · text, Columns of two square
 *   images, link · text, Columns (empty | image), more text, link;
 * - plaster Section, 160 tall at 1920, content centred: "View projects" (Plus on hover → the projects page).
 * Copy: the Figma's titles and links, lorem ipsum for the text. Only Rhodes House exists, so the other project links
 * point to the projects page.
 *
 * It skips the page if it is open in the editor. The core block markup is what WordPress 7.1's editor saves
 * (checked with wp.blocks.serialize in a new draft); only ids, URLs and text are filled in here.
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

/*
|--------------------------------------------------------------------------
| The page, unless it is open in the editor
|--------------------------------------------------------------------------
*/
$page = get_page_by_path('services', OBJECT, 'page');
if ($page) {
    $lock = (string) get_post_meta($page->ID, '_edit_lock', true);
    $time = (int) explode(':', $lock)[0];
    if ($time && time() - $time < 150) {
        WP_CLI::error('/services/ is open in the editor. Close it (or wait 2½ minutes) and run the seed again.');
    }
}

/*
|--------------------------------------------------------------------------
| Placeholder images (from seed-home.php)
|--------------------------------------------------------------------------
*/
$library = [];
foreach (['notting-hill.jpg', 'rhodes.jpg', 'farmiloe.jpg', 'appleby.jpg', 'vitsoe.jpg', 'people.jpg', 'alfriston.jpg'] as $file) {
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed_source', 'meta_value' => $file]);
    if ($found) {
        $library[] = (int) $found[0];
    }
}
if (! $library) {
    WP_CLI::error('No images from seed-home.php: run it first.');
}
$next = 0;
/** The next placeholder image, in turn. */
$placeholder = function () use ($library, &$next): int {
    return $library[$next++ % count($library)];
};

/*
|--------------------------------------------------------------------------
| Blocks
|--------------------------------------------------------------------------
*/
$rhodes = get_page_by_path('rhodes-house', OBJECT, 'project');
$rhodesUrl = $rhodes ? get_permalink($rhodes) : home_url('/work/rhodes-house/');
$workUrl = get_post_type_archive_link('project') ?: home_url('/work/');

$lorem = [
    'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Duis non efficitur lorem. Proin pretium eu velit in consequat. Sed sollicitudin pellentesque suscipit. Praesent cursus diam elit, vel viverra lacus tempus at. Etiam ut sollicitudin quam. Sed et pharetra sem.',
    'Maecenas a tincidunt lacus, ut pellentesque mauris. Vestibulum arcu mi, ornare a finibus quis, vehicula dignissim lacus. Fusce id risus neque. Morbi vulputate elit non consectetur condimentum. Vestibulum at pellentesque velit, et maximus enim. Aliquam mollis varius ullamcorper.',
];

/** A Paragraph (Body, or another size). */
$p = fn (string $text, string $size = '') => $size
    ? "<!-- wp:paragraph {\"fontSize\":\"{$size}\"} -->\n<p class=\"has-{$size}-font-size\">{$text}</p>\n<!-- /wp:paragraph -->"
    : "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->";

/** An Image (full size, no link), cropped to $ratio, with an optional caption. */
$img = function (string $ratio, string $caption = '') use ($placeholder): string {
    $id = $placeholder();
    $url = esc_url(wp_get_attachment_image_url($id, 'full'));
    $alt = esc_attr((string) get_post_meta($id, '_wp_attachment_image_alt', true));
    $figcaption = $caption !== '' ? "<figcaption class=\"wp-element-caption\">{$caption}</figcaption>" : '';

    return "<!-- wp:image {\"id\":{$id},\"aspectRatio\":\"{$ratio}\",\"scale\":\"cover\",\"sizeSlug\":\"full\",\"linkDestination\":\"none\"} -->\n<figure class=\"wp-block-image size-full\"><img src=\"{$url}\" alt=\"{$alt}\" class=\"wp-image-{$id}\" style=\"aspect-ratio:{$ratio};object-fit:cover\"/>{$figcaption}</figure>\n<!-- /wp:image -->";
};

/** An Image in the style "Full screen" (one screen tall, cropped), full size, no link. */
$fullScreen = function () use ($placeholder): string {
    $id = $placeholder();
    $url = esc_url(wp_get_attachment_image_url($id, 'full'));
    $alt = esc_attr((string) get_post_meta($id, '_wp_attachment_image_alt', true));

    return "<!-- wp:image {\"id\":{$id},\"sizeSlug\":\"full\",\"linkDestination\":\"none\",\"className\":\"is-style-full-screen\"} -->\n<figure class=\"wp-block-image size-full is-style-full-screen\"><img src=\"{$url}\" alt=\"{$alt}\" class=\"wp-image-{$id}\"/></figure>\n<!-- /wp:image -->";
};

/** Columns; each column is [width or '', inner markup]. */
$columns = function (array $cols): string {
    $html = array_map(function ($col) {
        [$width, $inner] = $col;
        return $width
            ? "<!-- wp:column {\"width\":\"{$width}\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:{$width}\">{$inner}</div>\n<!-- /wp:column -->"
            : "<!-- wp:column -->\n<div class=\"wp-block-column\">{$inner}</div>\n<!-- /wp:column -->";
    }, $cols);

    return "<!-- wp:columns -->\n<div class=\"wp-block-columns\">".implode("\n\n", $html)."</div>\n<!-- /wp:columns -->";
};

/** A "Plus on hover" link. */
$more = fn (string $text, string $url) => "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button {\"className\":\"is-style-plus-hover\"} -->\n<div class=\"wp-block-button is-style-plus-hover\"><a class=\"wp-block-button__link wp-element-button\" href=\"".esc_url($url)."\">{$text}</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";

/** The three chapter layouts of the Figma. */
$layouts = [
    'feature' => fn ($link) => implode("\n\n", [
        $p($lorem[0]), $p($lorem[1]), $p($lorem[0]),
        $columns([['29.2%', $img('1', 'Rhodes House')], ['70.8%', $img('3/2')]]),
        $link,
    ]),
    'pair' => fn ($link) => implode("\n\n", [
        $p($lorem[0]), $p($lorem[1]), $p($lorem[0]),
        $columns([['', $img('1')], ['', $img('1')]]),
        $link,
    ]),
    'single' => fn ($link) => implode("\n\n", [
        $p($lorem[0]),
        $columns([['29.2%', ''], ['70.8%', $img('1089/772')]]),
        $p($lorem[1]), $p($lorem[0]),
        $link,
    ]),
];

$chapters = [
    ['Holistic Environmental Design', 'feature', 'Find out how our M&amp;E expertise helped to transform Rhodes House', $rhodesUrl],
    ['Building Services Engineering', 'pair', 'Find out how our Public Health expertise applied to Appleby House', $workUrl],
    ['Building Physics + Environmental Modelling', 'single', 'Leading Performance Specification design knowledge helped when working with Alfriston School', $workUrl],
    ['Decarbonisation + Masterplanning', 'feature', 'Discover our Acoustics work at Notting Hill School', $workUrl],
    ['Building Information Modelling', 'pair', 'Sustainable Design Consulting made the difference to the Kai Yong Building’s BREEAM status', $workUrl],
    ['Technical Advisory Services', 'single', 'Leading Performance Specification design knowledge helped when working with Alfriston School', $workUrl],
    ['Research + Development', 'feature', 'Find out how our M&amp;E expertise helped to transform Rhodes House', $rhodesUrl],
];

/** Parsed blocks, without the empty "freeform" blocks between them. */
$blocks = fn (string $html) => array_values(array_filter(parse_blocks($html), fn ($b) => $b['blockName'] !== null));

/** An ACF block (ACF's stored format: name, data with field keys, mode) holding the given blocks. */
$acf = function (string $name, array $values, array $attrs, array $inner): array {
    $data = [];
    $fields = function_exists('acf_get_block_fields') ? acf_get_block_fields(['name' => $name]) : [];
    foreach ($fields as $field) {
        $data[$field['name']] = $values[$field['name']] ?? '';
        $data['_'.$field['name']] = $field['key'];
    }

    return [
        'blockName' => $name,
        'attrs' => ['name' => $name, 'data' => $data, 'mode' => 'preview'] + $attrs,
        'innerBlocks' => $inner,
        'innerHTML' => '',
        'innerContent' => array_fill(0, count($inner), null),
    ];
};

$page_blocks = [];

// Opening band: Contents "Page top"
$page_blocks[] = $acf('acf/contents',
    ['heading' => 'Our wide expertise covers all aspects of Building Physics and Environmental Services'],
    ['className' => 'is-style-page-top'],
    $blocks(implode("\n\n", [
        $p('We work on projects of any scale, and will tailor our teams and approach depending on your needs and budget. Discover more about our professional services below.', 'lead'),
        $fullScreen(),
    ])),
);

// Sectors
foreach ($chapters as $i => [$title, $layout, $linkText, $url]) {
    $page_blocks[] = $acf('acf/chapter',
        ['title' => $title, 'show_page_title' => '0'],
        ['backgroundColor' => $i % 2 ? 'off-white' : 'white'],
        $blocks($layouts[$layout]($more($linkText, $url))),
    );
}

// "View projects"
$page_blocks[] = $acf('acf/section', [],
    ['backgroundColor' => 'plaster', 'alignContent' => 'center', 'style' => ['dimensions' => ['minHeight' => '8.33vw']]],
    $blocks($more('View projects', $workUrl)),
);

$content = serialize_blocks($page_blocks);

/*
|--------------------------------------------------------------------------
| Save
|--------------------------------------------------------------------------
*/
$pagearr = [
    'post_type' => 'page',
    'post_status' => 'publish',
    'post_title' => $page ? $page->post_title : 'Services',
    'post_name' => 'services',
    'post_content' => $content,
];
if ($page) {
    $pagearr['ID'] = $page->ID;
}
$pageId = wp_insert_post(wp_slash($pagearr), true);
if (is_wp_error($pageId)) {
    WP_CLI::error('Services page: '.$pageId->get_error_message());
}
update_post_meta($pageId, '_wp_page_template', 'template-blocks.blade.php');

WP_CLI::success(($page ? 'Updated' : 'Created')." page /services/ (#{$pageId}).");
