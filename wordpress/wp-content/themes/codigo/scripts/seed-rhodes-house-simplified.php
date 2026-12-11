<?php

/**
 * Seed: the project /work/rhodes-house-simplified/ (Figma "Project Page — Type B"), built from the blocks Rhodes
 * House uses, without Contents or Chapters.
 *
 *   docker compose run --rm wpcli eval-file wp-content/themes/codigo/scripts/seed-rhodes-house-simplified.php
 *
 * Needs the 0.7.6 patch (white Project Hero, Section padding, centred image, awards on several projects).
 * Run seed-home.php first: its images are the placeholders here (the real photos are added later in the editor).
 * It fills the project with the slug rhodes-house-simplified (it keeps its title) and stops if the project is open in
 * the editor. Safe to run again: it rewrites the same content.
 *
 * The page, top to bottom:
 * - Project Hero, white: name, subtitle, full-width photo;
 * - white Section: facts | lead (Grid split), two square photos (the left one with a "+" note), text;
 * - blue Section, 120 above and below (Dimensions → Padding): the staircase photo centred (Align center) with an
 *   aperture "+" showing a drawing;
 * - plaster Section, content centred: "Collaboration is key" quote;
 * - white Section, nothing below (Padding bottom 0): two paragraphs, the blue Side panel "+ Impact" with the Stats
 *   row (21% / 35% / 14), and the full-width courtyard photo (aperture "+") touching it;
 * - plaster Section: "Collective expertise, one outcome" quote;
 * - white Section: text, two square photos ("+" note | aperture "+"), text, "+ Back to all projects";
 * - Awards and Team. Related is automatic (end of every project).
 * Copy: the Figma's texts.
 *
 * It also links this project to Rhodes House's awards (an award can belong to several projects) and adds it to the
 * "Key projects" of Rhodes House's team members, so the Awards and Team bands show the same lists.
 *
 * The core block markup is what WordPress 7.1's editor saves (checked with wp.blocks.parse in a new draft: every
 * block valid); only ids, URLs and text are filled in here.
 */

if (! defined('WP_CLI') || ! WP_CLI) {
    exit;
}

/*
|--------------------------------------------------------------------------
| The project, unless it is open in the editor
|--------------------------------------------------------------------------
*/
$slug = 'rhodes-house-simplified';
$project = get_page_by_path($slug, OBJECT, 'project');
if (! $project) {
    WP_CLI::error("Project /work/{$slug}/ not found: create it first (any title), then run this again.");
}
$lock = (string) get_post_meta($project->ID, '_edit_lock', true);
$time = (int) explode(':', $lock)[0];
if ($time && time() - $time < 150) {
    WP_CLI::error("/work/{$slug}/ is open in the editor. Close it (or wait 2½ minutes) and run the seed again.");
}

/*
|--------------------------------------------------------------------------
| Placeholder images (from seed-home.php)
|--------------------------------------------------------------------------
*/
$image = function (string $file): array {
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sc_seed_source', 'meta_value' => $file]);
    if (! $found) {
        WP_CLI::error("Image {$file} from seed-home.php not found: run seed-home.php first.");
    }
    $id = (int) $found[0];

    return ['id' => $id, 'url' => (string) wp_get_attachment_image_url($id, 'full')];
};
$img = [
    'hero' => $image('rhodes.jpg'),
    'rotunda' => $image('alfriston.jpg'),
    'garden' => $image('appleby.jpg'),
    'staircase' => $image('farmiloe.jpg'),
    'drawing' => $image('hero-xray.jpg'),    // what the aperture windows show (in Figma: the architect's drawings)
    'courtyard' => $image('vitsoe.jpg'),
    'shower' => $image('people.jpg'),
    'bench' => $image('notting-hill.jpg'),
];

/*
|--------------------------------------------------------------------------
| Core blocks (markup as the editor saves it)
|--------------------------------------------------------------------------
*/
$json = fn (array $attrs) => $attrs ? ' '.wp_json_encode($attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';

/** A Paragraph; $attrs: fontSize, className, textColor, backgroundColor. */
$p = function (string $html, array $attrs = []) use ($json): string {
    $class = array_filter([
        $attrs['className'] ?? '',
        isset($attrs['textColor']) ? "has-{$attrs['textColor']}-color" : '',
        isset($attrs['backgroundColor']) ? "has-{$attrs['backgroundColor']}-background-color" : '',
        isset($attrs['textColor']) ? 'has-text-color' : '',
        isset($attrs['backgroundColor']) ? 'has-background' : '',
        isset($attrs['fontSize']) ? "has-{$attrs['fontSize']}-font-size" : '',
    ]);
    $classAttr = $class ? ' class="'.implode(' ', $class).'"' : '';

    return "<!-- wp:paragraph{$json($attrs)} -->\n<p{$classAttr}>{$html}</p>\n<!-- /wp:paragraph -->";
};

/**
 * An Image (full size, no link). $o: ratio ('1', '3/2'), align ('center', 'full'), margin0 (no margin above or
 * below), aperture / comments (the "+" effects, as the editor stores them).
 */
$image_block = function (array $im, array $o = []) use ($json): string {
    $attrs = ['id' => $im['id']];
    if (isset($o['ratio'])) {
        $attrs += ['aspectRatio' => $o['ratio'], 'scale' => 'cover'];
    }
    $attrs += ['sizeSlug' => 'full', 'linkDestination' => 'none'];
    if (isset($o['align'])) {
        $attrs['align'] = $o['align'];
    }
    if (! empty($o['margin0'])) {
        $attrs['style'] = ['spacing' => ['margin' => ['top' => '0', 'bottom' => '0']]];
    }
    foreach (['aperture', 'comments'] as $key) {
        if (isset($o[$key])) {
            $attrs[$key] = $o[$key];
        }
    }

    $class = 'wp-block-image'.(isset($o['align']) ? " align{$o['align']}" : '').' size-full';
    $style = ! empty($o['margin0']) ? ' style="margin-top:0;margin-bottom:0"' : '';
    $imgStyle = isset($o['ratio']) ? " style=\"aspect-ratio:{$o['ratio']};object-fit:cover\"" : '';
    $url = esc_url($im['url']);

    return "<!-- wp:image{$json($attrs)} -->\n<figure class=\"{$class}\"{$style}><img src=\"{$url}\" alt=\"\" class=\"wp-image-{$im['id']}\"{$imgStyle}/></figure>\n<!-- /wp:image -->";
};

/** The aperture "+": a window at x, y (% of the image) showing the drawing. */
$aperture = fn (float $x, float $y, int $size, string $plus) => [
    'trigger' => 'click', 'x' => $x, 'y' => $y, 'size' => $size, 'enabled' => true,
    'id' => $img['drawing']['id'], 'url' => $img['drawing']['url'], 'plus' => $plus,
];

/** A "+" note in the top-left corner (grows from the "+"). */
$note = [['x' => 0, 'y' => 0, 'anchor' => 'top-left', 'style' => 'grow', 'text' => 'Lorem ipsum dolor sit amet', 'plusInset' => 15, 'plusColor' => '#ffffff']];

/** Two columns of 770 at 1920. */
$pair = fn (string $left, string $right) => "<!-- wp:columns -->\n<div class=\"wp-block-columns\">"
    ."<!-- wp:column {\"width\":\"50%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:50%\">{$left}</div>\n<!-- /wp:column -->\n\n"
    ."<!-- wp:column {\"width\":\"50%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:50%\">{$right}</div>\n<!-- /wp:column -->"
    ."</div>\n<!-- /wp:columns -->";

/** Columns "Grid split": left | right half. */
$split = fn (string $left, string $right) => "<!-- wp:columns {\"className\":\"is-style-grid-split\"} -->\n<div class=\"wp-block-columns is-style-grid-split\">"
    ."<!-- wp:column -->\n<div class=\"wp-block-column\">{$left}</div>\n<!-- /wp:column -->\n\n"
    ."<!-- wp:column -->\n<div class=\"wp-block-column\">{$right}</div>\n<!-- /wp:column -->"
    ."</div>\n<!-- /wp:columns -->";

/** A quote band's content: title | quote, then the name (Large Body). */
$quote = fn (string $title, string $text, string $who) => $split(
    $p($title, ['fontSize' => 'lead']),
    "<!-- wp:quote {\"fontSize\":\"lead\"} -->\n<blockquote class=\"wp-block-quote has-lead-font-size\">{$p($text)}</blockquote>\n<!-- /wp:quote -->\n\n"
    ."<!-- wp:spacer {\"height\":\"5.2vw\"} -->\n<div style=\"height:5.2vw\" aria-hidden=\"true\" class=\"wp-block-spacer\"></div>\n<!-- /wp:spacer -->\n\n"
    .$p($who, ['fontSize' => 'lead']),
);

/** A "Stat (label box)": number (Headings, white, counts up) over its label in a white box with blue text. */
$stat = fn (string $number, string $label) => "<!-- wp:group {\"className\":\"is-stat-box\",\"layout\":{\"type\":\"flex\",\"orientation\":\"vertical\",\"justifyContent\":\"left\"}} -->\n<div class=\"wp-block-group is-stat-box\">"
    .$p($number, ['className' => 'is-style-count-up', 'textColor' => 'white', 'fontSize' => 'heading'])."\n\n"
    .$p($label, ['backgroundColor' => 'white', 'textColor' => 'blue'])
    ."</div>\n<!-- /wp:group -->";

$facts = '';
foreach ([['Architect', 'Stanton Williams'], ['Client', 'The Rhodes Trust'], ['Completion Date', '2023'], ['Value', '£38m'], ['Area', '5,300 m2 GIA']] as [$label, $value]) {
    $facts .= "<tr><td>{$label}</td><td>{$value}</td></tr>";
}

$workUrl = esc_url(get_post_type_archive_link('project') ?: home_url('/work/'));

$markup = [
    'intro' => implode("\n\n", [
        $split(
            "<!-- wp:table {\"hasFixedLayout\":false,\"className\":\"is-style-facts\"} -->\n<figure class=\"wp-block-table is-style-facts\"><table><tbody>{$facts}</tbody></table></figure>\n<!-- /wp:table -->",
            $p('Transformation of the Grade II*-listed Rhodes Trust headquarters into a world-class convening hub with an innovative environmental and energy strategy. Works included a garden pavilion, new landscaping, a courtyard extension with accommodation, conferencing spaces, and extensive upgrades to the services.', ['fontSize' => 'lead']),
        ),
        $pair(
            $image_block($img['rotunda'], ['ratio' => '1', 'comments' => $note]),
            $image_block($img['garden'], ['ratio' => '1']),
        ),
        $p('The project is the part refurbishment and extension of the Grade II*-listed Rhodes House, Oxford, for a new world-class convening hub designed to encourage the global exchange of ideas across all cultures and nationalities. Designed originally by Sir Herbert Baker and completed in 1929, Rhodes House is set within a landscaped garden.'),
    ]),
    'staircase' => $image_block($img['staircase'], ['ratio' => '3/2', 'align' => 'center', 'aperture' => $aperture(50, 50, 10, '#233f7c')]),
    'quote1' => $quote(
        'Collaboration is key',
        'The transformed Rhodes House accelerates the Trust’s ability to foster a vibrant and diverse community of oustanding Scholars and Fellows who are committed to building a better world. Its world class facilities provide an ideal place for gathering, learning, collaboration, and sharing.',
        'Elizabeth Kiss<br>CEO and Warden of the Rhodes Trust',
    ),
    'impact' => implode("\n\n", [
        $p('The project conserves, as well as enhances, existing listed and historic elements of the building through the development of an ambitious environmental and energy strategy that served both the refurbishment and the new-build.'),
        $p('The refurbishment and alteration works included: new foyer spaces in the entrance rotunda; a large open social and study space in the basement that benefit from two new lightwells; a large existing archive space refurbished to create the convening hall, new ensuite bedrooms within the main listed building. The existing east wing was returned to its former residential use for guest bedrooms.'),
        "<!-- wp:group {\"className\":\"is-style-side-panel\",\"backgroundColor\":\"blue\",\"textColor\":\"white\"} -->\n<div class=\"wp-block-group is-style-side-panel has-white-color has-blue-background-color has-text-color has-background\">"
            ."<!-- wp:heading {\"className\":\"is-style-plus-title\",\"fontSize\":\"lead\"} -->\n<h2 class=\"wp-block-heading is-style-plus-title has-lead-font-size\">Impact</h2>\n<!-- /wp:heading -->\n\n"
            ."<!-- wp:group {\"className\":\"is-stats-row\",\"layout\":{\"type\":\"flex\",\"flexWrap\":\"wrap\",\"verticalAlignment\":\"top\"}} -->\n<div class=\"wp-block-group is-stats-row\">"
            .implode("\n\n", [
                $stat('21%', 'Reduction in<br>fabric heat loss'),
                $stat('35%', 'Reduction in<br>carbon emissions'),
                $stat('14', 'Carbon reducing<br>strategies implemented'),
            ])
            ."</div>\n<!-- /wp:group -->"
            ."</div>\n<!-- /wp:group -->",
        $image_block($img['courtyard'], ['align' => 'full', 'margin0' => true, 'aperture' => $aperture(37, 63, 10, 'white')]),
    ]),
    'quote2' => $quote(
        'Collective expertise,<br>one outcome',
        'This project drew on expertise from across Skelly + Couch, leveraging our collective intelligence and broad collaboration to deliver a successful outcome.',
        'Mark Skelly<br>Founding Director of Skelly + Couch',
    ),
    'closing' => implode("\n\n", [
        $p('Two subterranean new build elements were added beneath the gardens: a sunken residential courtyard to the east, and a rooflit administration office to the west. A new above ground sculptural glazed pavilion was built within the West Garden, to provide a tranquil place for the Scholars and others to meet and exchange ideas, both formally and informally.'),
        $pair(
            $image_block($img['shower'], ['ratio' => '1', 'comments' => $note]),
            $image_block($img['bench'], ['ratio' => '1', 'aperture' => $aperture(83, 77, 15, '#233f7c')]),
        ),
        $p('The implementation of non-intrusive surveys to enhance understanding of the existing services, many dating from the beginning of the 20th century, help define the scope and phasing of upgrade works to be carried out. Having collected the information, Skelly &amp; Couch was able to develop an enabling and phasing strategy that will allow the building to carry on being used whilst the work is underway.'),
        "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button {\"className\":\"is-style-plus\"} -->\n<div class=\"wp-block-button is-style-plus\"><a class=\"wp-block-button__link wp-element-button\" href=\"{$workUrl}\">Back to all projects</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->",
    ]),
];

/*
|--------------------------------------------------------------------------
| The page
|--------------------------------------------------------------------------
*/
$blocks = fn (string $html) => array_values(array_filter(parse_blocks($html), fn ($b) => $b['blockName'] !== null));

/** An ACF block (ACF's stored format: name, data with field keys, mode), holding the given blocks. */
$acf = function (string $name, array $values, array $attrs, array $inner = []): array {
    $data = [];
    foreach (function_exists('acf_get_block_fields') ? acf_get_block_fields(['name' => $name]) : [] as $field) {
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
$section = fn (array $attrs, string $html) => $acf('acf/section', [], $attrs, $blocks($html));
$vw120 = '6.25vw';   // 120 at 1920

$page = [
    // Project Hero: its fields are post meta (set below), so the block holds only its colour
    [
        'blockName' => 'acf/project-hero',
        'attrs' => ['name' => 'acf/project-hero', 'mode' => 'preview', 'backgroundColor' => 'white'],
        'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [],
    ],
    $section(['backgroundColor' => 'white'], $markup['intro']),
    $section(['backgroundColor' => 'blue', 'style' => ['spacing' => ['padding' => ['top' => $vw120, 'bottom' => $vw120]]]], $markup['staircase']),
    $section(['backgroundColor' => 'plaster', 'alignContent' => 'center'], $markup['quote1']),
    $section(['backgroundColor' => 'white', 'style' => ['spacing' => ['padding' => ['bottom' => '0']]]], $markup['impact']),
    $section(['backgroundColor' => 'plaster', 'alignContent' => 'center'], $markup['quote2']),
    $section(['backgroundColor' => 'white'], $markup['closing']),
    $acf('acf/awards', [], []),
    $acf('acf/team', [], []),
];

$id = wp_update_post(wp_slash(['ID' => $project->ID, 'post_content' => serialize_blocks($page)]), true);
if (is_wp_error($id)) {
    WP_CLI::error($id->get_error_message());
}

// Project Hero fields (post meta)
$heroKeys = [];
foreach (function_exists('acf_get_block_fields') ? acf_get_block_fields(['name' => 'acf/project-hero']) : [] as $field) {
    $heroKeys[$field['name']] = $field['key'];
}
$setHero = function (string $name, $value) use ($heroKeys, $id) {
    isset($heroKeys[$name]) ? update_field($heroKeys[$name], $value, $id) : update_post_meta($id, $name, $value);
};
$setHero('subtitle', 'A Sustainable Transformation of<br>Oxford’s Iconic Landmark');
$setHero('hero_image', $img['hero']['id']);

WP_CLI::log("Content written to /work/{$slug}/ (#{$id}).");

/*
|--------------------------------------------------------------------------
| Same awards and team as Rhodes House
|--------------------------------------------------------------------------
*/
$rhodes = get_page_by_path('rhodes-house', OBJECT, 'project');
if (! $rhodes) {
    WP_CLI::warning('Rhodes House not found: awards and team not linked.');
} else {
    $awards = get_posts([
        'post_type' => 'award', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true,
        'meta_query' => ['relation' => 'OR',
            ['key' => 'project', 'value' => '"'.$rhodes->ID.'"', 'compare' => 'LIKE'],
            ['key' => 'project', 'value' => (string) $rhodes->ID],
        ],
    ]);
    foreach ($awards as $award) {
        $projects = function_exists('App\award_projects') ? \App\award_projects($award) : array_map('intval', (array) maybe_unserialize(get_post_meta($award, 'project', true)));
        if (! in_array($id, $projects, true)) {
            $projects[] = $id;
            update_field('project', array_map('strval', $projects), $award);
        }
    }
    WP_CLI::log(count($awards).' awards linked.');

    $members = get_posts([
        'post_type' => 'member', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true,
        'meta_query' => [['key' => 'key_projects', 'value' => '"'.$rhodes->ID.'"', 'compare' => 'LIKE']],
    ]);
    foreach ($members as $member) {
        $projects = array_values(array_filter(array_map('intval', (array) get_field('key_projects', $member, false))));
        if (! in_array($id, $projects, true)) {
            $projects[] = $id;
            update_field('key_projects', $projects, $member);
        }
    }
    WP_CLI::log(count($members).' team members linked.');
}

WP_CLI::success("Seeded /work/{$slug}/.");
