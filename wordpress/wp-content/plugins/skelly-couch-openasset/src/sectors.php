<?php

/**
 * Which sector of the website each OpenAsset "Sector" keyword is. Tools → OpenAsset sectors.
 *
 * OpenAsset has over 200 keywords there and mixes sectors, building codes ("D71 Education Facilities") and listings. The
 * table starts with the rules below; what is chosen on the page wins, and is kept by the keyword's id, so renaming it in
 * OpenAsset changes nothing. Sectors are never created here.
 */

namespace SkellyCouch\OpenAsset;

/** Saved choices: keyword id => sector id, 'ignore' or '' (not decided) */
const SECTOR_TABLE = 'sc_openasset_sectors';

/** OpenAsset's name (a pattern) => the website's sector, or [sector, sub-sector]; null = ignore. The first that fits. */
const SECTOR_RULES = [
    '/^D524\b/i' => ['Arts + Culture', 'Theatre'],
    '/^D\d/' => null,
    '/^Education - /i' => 'Education',
    '/^Residential - /i' => 'Residential',
    '/^(Flats|Private House)$/i' => 'Residential',
    '/^Infrastructure$/i' => 'Infrastructure + Industrial',
    '/^Research and Development$/i' => 'Research',
    '/^Workplaces?$/i' => 'Workplace',
    '/^(Type \(State or Private\)|State|Private|Grade .*Listed|Conservation Area)$/i' => null,
];

/**
 * OpenAsset's Sector keywords.
 *
 * @return array<string, string> id => name
 */
function sector_keywords(): array
{
    $data = get_option('openasset_data');
    $data = is_array($data) ? $data : [];
    $categories = array_filter((array) ($data['project-keyword-categories'] ?? []), fn ($c) => is_array($c) && simple((string) ($c['name'] ?? '')) === 'sector');
    $ids = array_map('strval', array_column($categories, 'id'));

    $keywords = [];
    foreach ((array) ($data['project-keywords'] ?? []) as $keyword) {
        if (is_array($keyword) && in_array((string) ($keyword['project_keyword_category_id'] ?? ''), $ids, true)) {
            $keywords[(string) $keyword['id']] = text((string) ($keyword['name'] ?? ''));
        }
    }

    return $keywords;
}

/** A keyword's sector: term id, 'ignore', or '' = nobody has decided. */
function keyword_sector(string $id, string $name): int|string
{
    $table = get_option(SECTOR_TABLE);
    if (is_array($table) && array_key_exists($id, $table)) {
        $choice = $table[$id];

        return is_numeric($choice) ? (term_exists((int) $choice, 'sector') ? (int) $choice : '') : $choice;
    }

    foreach (SECTOR_RULES as $pattern => $sector) {
        if (preg_match($pattern, $name)) {
            return $sector === null ? 'ignore' : (find_sector((array) $sector) ?: '');
        }
    }

    return find_sector([$name]) ?: '';
}

/** A sector by its name, or a sub-sector by [sector, sub-sector] (0 = none). */
function find_sector(array $path): int
{
    $parent = 0;
    foreach ($path as $name) {
        $found = 0;
        foreach (sector_terms() as $term) {
            if ($term->parent === $parent && simple($term->name) === simple($name)) {
                $found = $term->term_id;
            }
        }
        if (! $found) {
            return 0;
        }
        $parent = $found;
    }

    return $parent;
}

/** @return \WP_Term[] */
function sector_terms(): array
{
    $terms = taxonomy_exists('sector') ? get_terms(['taxonomy' => 'sector', 'hide_empty' => false]) : [];

    return is_array($terms) ? $terms : [];
}

/**
 * The sectors of a downloaded project, and its keywords nobody has decided on.
 *
 * @return array{terms: int[], undecided: string[]}|null  null = OpenAsset didn't send its keywords
 */
function record_sectors(int $record): ?array
{
    $ids = record_keywords($record);
    $names = sector_keywords();
    if ($ids === null || ! $names) {
        return null;
    }

    $terms = $undecided = [];
    foreach (array_intersect($ids, array_map('strval', array_keys($names))) as $id) {
        $sector = keyword_sector($id, $names[$id]);
        if (is_int($sector)) {
            $terms[] = $sector;
        } elseif ($sector === '') {
            $undecided[] = $names[$id];
        }
    }
    $terms = array_values(array_unique($terms));
    sort($terms);

    return ['terms' => $terms, 'undecided' => $undecided];
}

/** @return string[]|null */
function record_keywords(int $record): ?array
{
    $data = get_post_meta($record, 'openasset_data', true);
    if (! is_array($data) || ! is_array($data['projectKeywords'] ?? null)) {
        return null;
    }

    return array_map(fn ($keyword) => (string) (is_array($keyword) ? ($keyword['id'] ?? '') : $keyword), $data['projectKeywords']);
}

/** "Arts + Culture › Theatre" */
function sector_name(int $id): string
{
    $term = get_term($id, 'sector');
    if (! $term instanceof \WP_Term) {
        return "#{$id}";
    }

    return ($term->parent ? sector_name($term->parent).' › ' : '').html_entity_decode($term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

add_action('admin_menu', function (): void {
    add_management_page('OpenAsset sectors', 'OpenAsset sectors', 'manage_categories', 'sc-openasset-sectors', __NAMESPACE__.'\\sectors_page');
});

function sectors_page(): void
{
    $keywords = sector_keywords();
    $used = array_fill_keys(array_map('strval', array_keys($keywords)), 0);
    foreach (records('project') as $record) {
        foreach (array_unique(record_keywords($record['post']) ?? []) as $id) {
            if (isset($used[$id])) {
                $used[$id]++;
            }
        }
    }
    // The most used first, then by name
    uksort($keywords, fn ($a, $b) => ($used[$b] <=> $used[$a]) ?: strnatcasecmp($keywords[$a], $keywords[$b]));

    $sectors = [];
    foreach (sector_terms() as $term) {
        $sectors[$term->term_id] = sector_name($term->term_id);
    }
    asort($sectors, SORT_NATURAL | SORT_FLAG_CASE);

    echo '<div class="wrap"><h1>OpenAsset sectors</h1>';
    if (isset($_GET['saved'])) {
        echo '<div class="notice notice-success is-dismissible"><p>Saved. Projects follow it on the next update.</p></div>';
    }
    echo '<p>Which sector of the website each OpenAsset “Sector” keyword is. New sectors are added in Projects → Sectors.</p>';
    if (! $keywords) {
        echo '<p>OpenAsset hasn’t sent its keywords to the website yet.</p></div>';

        return;
    }

    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="sc_openasset_sectors">';
    wp_nonce_field('sc-openasset-sectors');
    echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>OpenAsset keyword</th><th>Downloaded projects</th><th>Sector of the website</th></tr></thead><tbody>';
    foreach ($keywords as $id => $name) {
        $id = (string) $id;
        $choice = (string) keyword_sector($id, $name);
        printf('<tr><td><label for="sc-sector-%1$s">%2$s</label></td><td>%3$d</td><td><select id="sc-sector-%1$s" name="sc_sector[%1$s]">', esc_attr($id), esc_html($name), $used[$id]);
        foreach (['' => '— Not decided —', 'ignore' => 'Ignore: not a sector'] + $sectors as $value => $label) {
            printf('<option value="%s"%s>%s</option>', esc_attr((string) $value), selected((string) $value, $choice, false), esc_html($label));
        }
        echo '</select></td></tr>';
    }
    echo '</tbody></table>';
    submit_button('Save');
    echo '</form></div>';
}

add_action('admin_post_sc_openasset_sectors', function (): void {
    if (! current_user_can('manage_categories')) {
        wp_die('You can’t change this.', 403);
    }
    check_admin_referer('sc-openasset-sectors');

    $table = (array) get_option(SECTOR_TABLE, []);
    foreach ((array) wp_unslash($_POST['sc_sector'] ?? []) as $id => $choice) {
        $choice = is_scalar($choice) ? (string) $choice : '';
        $table[(string) absint($id)] = ctype_digit($choice) ? (int) $choice : ($choice === 'ignore' ? 'ignore' : '');
    }
    update_option(SECTOR_TABLE, $table, false);
    wp_safe_redirect(admin_url('tools.php?page=sc-openasset-sectors&saved=1'));
    exit;
});
