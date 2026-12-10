<?php

/**
 * Seed: the Contact page (/contact/, Figma "Contact"), built from blocks like the rest of the site.
 *
 *   docker compose run --rm wpcli eval-file wp-content/themes/codigo/scripts/seed-contact.php
 *
 * It fills the page /contact/ if it exists (it keeps its title), otherwise it creates it. Safe to run again: it
 * rewrites the same page. Run seed-home.php first (its images are the fallback below).
 *
 * The page ("Blocks only" template), top to bottom:
 * - white Section: "Get in touch" (Heading H1, style "Page title");
 * - off-white Section, minimum height 27.8vw (534 at 1920): three Paragraphs (style "Contact", Large Body), each a
 *   label and its email link;
 * - white Section "London": Heading (H2, Large Body); Columns "Grid split" (Body text | address linked to Google Maps,
 *   phone); Columns with the map and the photo (772 squares at 1920);
 * - off-white Section "Bristol": the same, then Columns (empty 29.2% | the photo in 70.8%: 1089 × 772 at 1920, as on
 *   Rhodes House).
 * Copy as in the Figma (the office texts are lorem ipsum; Bristol shows the London phone number there too).
 *
 * Images: wp-content/uploads/prototype/contact/map.png, london.jpg, bristol.jpg when there (exported from the Figma:
 * the map frame at 2×, the two photos' original fills), each imported once; otherwise images from seed-home.php.
 *
 * It skips the page if it is open in the editor. The core block markup is what WordPress 7.1's editor saves
 * (checked with wp.blocks.serialize in a new draft); only ids, URLs and links are filled in here.
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

require_once ABSPATH.'wp-admin/includes/image.php';
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/media.php';

/*
|--------------------------------------------------------------------------
| The page, unless it is open in the editor
|--------------------------------------------------------------------------
*/
$page = get_page_by_path('contact', OBJECT, 'page');
if ($page) {
    $lock = (string) get_post_meta($page->ID, '_edit_lock', true);
    $time = (int) explode(':', $lock)[0];
    if ($time && time() - $time < 150) {
        WP_CLI::error('/contact/ is open in the editor. Close it (or wait 2½ minutes) and run the seed again.');
    }
}

/*
|--------------------------------------------------------------------------
| Images
|--------------------------------------------------------------------------
*/
$library = [];
foreach (['notting-hill.jpg', 'farmiloe.jpg', 'rhodes.jpg', 'appleby.jpg'] as $file) {
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed_source', 'meta_value' => $file]);
    if ($found) {
        $library[] = (int) $found[0];
    }
}

/** uploads/prototype/contact/{file}, imported once; else an image from seed-home.php. */
$image = function (string $file, string $title, string $alt, int $i) use ($library): int {
    $key = "contact/{$file}";
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed_source', 'meta_value' => $key]);
    if ($found) {
        return (int) $found[0];
    }
    $path = WP_CONTENT_DIR."/uploads/prototype/{$key}";
    if (is_readable($path)) {
        $tmp = wp_tempnam($file);
        copy($path, $tmp);
        $id = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], 0, $title);
        if (! is_wp_error($id)) {
            update_post_meta($id, '_sc_seed_source', $key);
            update_post_meta($id, '_wp_attachment_image_alt', $alt);
            WP_CLI::log("Imported {$key} (#{$id})");

            return (int) $id;
        }
        @unlink($tmp);
        WP_CLI::warning("{$key}: ".$id->get_error_message());
    }
    if (! $library) {
        WP_CLI::error("No {$path} and no images from seed-home.php: add the file or run seed-home.php first.");
    }
    WP_CLI::warning("No {$path}: using an image from seed-home.php instead.");

    return $library[$i % count($library)];
};

$images = [
    'map' => $image('map.png', 'Map: Union Wharf, London', 'Map of Union Wharf on Wenlock Road, between Angel and Old Street', 0),
    'london' => $image('london.jpg', 'Union Wharf, London', 'Union Wharf on the Regent’s Canal', 1),
    'bristol' => $image('bristol.jpg', 'Programme, Bristol', 'Programme, 1 All Saints’ Street, Bristol', 2),
];

/*
|--------------------------------------------------------------------------
| Blocks
|--------------------------------------------------------------------------
*/
$maps = fn (string $query) => 'https://www.google.com/maps/search/?api=1&amp;query='.rawurlencode($query);   // & as the editor saves it
$email = fn (string $address) => '<a href="mailto:'.$address.'">'.$address.'</a>';
$phone = '<a href="tel:+442074247770">+44 (0) 20 7424 7770</a>';

/** A Paragraph in the "Contact" style, at Large Body. */
$contact = fn (string $html) => "<!-- wp:paragraph {\"className\":\"is-style-contact\",\"fontSize\":\"lead\"} -->\n<p class=\"is-style-contact has-lead-font-size\">{$html}</p>\n<!-- /wp:paragraph -->";

/** An Image (full size, no link); $ratio crops it, as in the Figma. */
$img = function (string $key, string $ratio = '') use ($images): string {
    $id = $images[$key];
    $url = esc_url(wp_get_attachment_image_url($id, 'full'));
    $alt = esc_attr((string) get_post_meta($id, '_wp_attachment_image_alt', true));
    if ($ratio === '') {
        return "<!-- wp:image {\"id\":{$id},\"sizeSlug\":\"full\",\"linkDestination\":\"none\"} -->\n<figure class=\"wp-block-image size-full\"><img src=\"{$url}\" alt=\"{$alt}\" class=\"wp-image-{$id}\"/></figure>\n<!-- /wp:image -->";
    }

    return "<!-- wp:image {\"id\":{$id},\"aspectRatio\":\"{$ratio}\",\"scale\":\"cover\",\"sizeSlug\":\"full\",\"linkDestination\":\"none\"} -->\n<figure class=\"wp-block-image size-full\"><img src=\"{$url}\" alt=\"{$alt}\" class=\"wp-image-{$id}\" style=\"aspect-ratio:{$ratio};object-fit:cover\"/></figure>\n<!-- /wp:image -->";
};

/** An office: H2, Grid split (Body text | Contact paragraphs), then the images row. */
$office = function (string $name, string $text, array $details, string $images): string {
    $right = implode("\n\n", $details);

    return <<<MARKUP
<!-- wp:heading {"fontSize":"lead"} -->
<h2 class="wp-block-heading has-lead-font-size">{$name}</h2>
<!-- /wp:heading -->

<!-- wp:columns {"className":"is-style-grid-split"} -->
<div class="wp-block-columns is-style-grid-split"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph -->
<p>{$text}</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">{$right}</div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

{$images}
MARKUP;
};

$markup = [];

$markup['title'] = <<<'MARKUP'
<!-- wp:heading {"level":1,"className":"is-style-page-title"} -->
<h1 class="wp-block-heading is-style-page-title">Get in touch</h1>
<!-- /wp:heading -->
MARKUP;

$markup['emails'] = implode("\n\n", [
    $contact('For general information<br>'.$email('admin@skellyandcouch.com')),
    $contact('For new projects<br>'.$email('newprojects@skellyandcouch.com')),
    $contact('For press enquiries<br>'.$email('press@skellyandcouch.com')),
]);

$markup['london'] = $office(
    'London',
    'Our London offices are based in Union Wharf, near to Old Street and Angel tube stations. Proin pretium eu velit in consequat. Sed sollicitudin pellentesque suscipit. Praesent cursus diam elit, vel viverra lacus tempus at. Etiam ut sollicitudin quam. Sed et pharetra sem.',
    [
        $contact('<a href="'.$maps('Skelly & Couch, 6-9 Union Wharf, 23 Wenlock Road, London N1 7SB').'">Skelly &amp; Couch Ltd.<br>6 – 9 Union Wharf<br>23 Wenlock Road<br>N1 7SB</a>'),
        $contact($phone),
    ],
    "<!-- wp:columns -->\n<div class=\"wp-block-columns\"><!-- wp:column -->\n<div class=\"wp-block-column\">".$img('map')."</div>\n<!-- /wp:column -->\n\n<!-- wp:column -->\n<div class=\"wp-block-column\">".$img('london', '1')."</div>\n<!-- /wp:column --></div>\n<!-- /wp:columns -->",
);

$markup['bristol'] = $office(
    'Bristol',
    'Our Bristol office is located in the centre of Bristol. Proin pretium eu velit in consequat. Sed sollicitudin pellentesque suscipit. Praesent cursus diam elit, vel viverra lacus tempus at. Etiam ut sollicitudin quam. Sed et pharetra sem.',
    [
        $contact('<a href="'.$maps('East Programme, 1 All Saints Street, Bristol BS1 2NB').'">3rd Floor<br>East Programme<br>1 All Saints’ St<br>BS1 2NB</a>'),
        $contact($phone.'<br>'.$email('bristol@skellyandcouch.com')),
    ],
    "<!-- wp:columns -->\n<div class=\"wp-block-columns\"><!-- wp:column {\"width\":\"29.2%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:29.2%\"></div>\n<!-- /wp:column -->\n\n<!-- wp:column {\"width\":\"70.8%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:70.8%\">".$img('bristol', '1089/772')."</div>\n<!-- /wp:column --></div>\n<!-- /wp:columns -->",
);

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

$content = serialize_blocks([
    $section(['backgroundColor' => 'white'], $blocks($markup['title'])),
    $section(['backgroundColor' => 'off-white', 'style' => ['dimensions' => ['minHeight' => '27.8vw']]], $blocks($markup['emails'])),
    $section(['backgroundColor' => 'white'], $blocks($markup['london'])),
    $section(['backgroundColor' => 'off-white'], $blocks($markup['bristol'])),
]);

/*
|--------------------------------------------------------------------------
| Save
|--------------------------------------------------------------------------
*/
$pagearr = [
    'post_type' => 'page',
    'post_status' => 'publish',
    'post_title' => $page ? $page->post_title : 'Contact',
    'post_name' => 'contact',
    'post_content' => $content,
];
if ($page) {
    $pagearr['ID'] = $page->ID;
}
$pageId = wp_insert_post(wp_slash($pagearr), true);
if (is_wp_error($pageId)) {
    WP_CLI::error('Contact page: '.$pageId->get_error_message());
}
update_post_meta($pageId, '_wp_page_template', 'template-blocks.blade.php');

WP_CLI::success(($page ? 'Updated' : 'Created')." page /contact/ (#{$pageId}).");
