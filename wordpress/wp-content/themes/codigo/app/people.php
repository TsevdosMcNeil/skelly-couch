<?php

/**
 * People (0.10.3; Figma: Practice, "People"; People.mov): team members (post type `member`, app/post-types.php) live
 * on the Practice page, in the People grid (Team block, style "Practice"), not on pages of their own.
 *
 * - `people_url($slug)`: /practice/?member=<slug>#people, the Practice page with that member's panel open (the grid
 *   opens it from `?member=`, components/people.js); without a slug, /practice/#people. The Practice page is found by
 *   its slug `practice` (filter `sc/people_page` to use another page).
 * - A member's permalink is that address, so every link to a member (Team rows on projects, the editor's "View")
 *   goes to the grid; a visit to the old /people/<slug>/ address is redirected there (301).
 * - `people_members()`: every published member for the grid, in the order dragged in the Team list.
 */

namespace App;

/** The page that holds the People grid (default: the page with the slug `practice`). */
function people_page_url(): string
{
    $page = apply_filters('sc/people_page', get_page_by_path('practice'));

    return $page ? (string) get_permalink($page) : home_url('/practice/');
}

/** The People grid on the Practice page, with a member's panel open when a slug is given. */
function people_url(string $slug = ''): string
{
    $url = people_page_url();

    return ($slug !== '' ? add_query_arg('member', $slug, $url) : $url).'#people';
}

/**
 * Members' links point to the People grid.
 */
add_filter('post_type_link', function (string $link, \WP_Post $post): string {
    return $post->post_type === 'member' && $post->post_status === 'publish' ? people_url($post->post_name) : $link;
}, 10, 2);

/**
 * The old member pages (/people/<slug>/) redirect to the People grid with that member open.
 */
add_action('template_redirect', function (): void {
    if (is_singular('member')) {
        wp_safe_redirect(people_url((string) get_queried_object()->post_name), 301);
        exit;
    }
});

/**
 * Every published member for the People grid: slug, name, role, photo (featured image, square crop by CSS), About
 * (the editor content, rendered), key projects (name + link, published ones) and "Leave a gap before" (`gap_before`).
 *
 * @return array<int, array{id: int, slug: string, name: string, role: string, photo: int, about: string, projects: array<int, array{name: string, url: string}>, gap: bool}>
 */
function people_members(): array
{
    $members = get_posts([
        'post_type' => 'member',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
        // the order dragged in the Team list exactly (the ordering plugin only sets menu_order)
        'suppress_filters' => true,
    ]);

    return array_map(function (\WP_Post $member): array {
        $projects = [];
        foreach ((array) get_post_meta($member->ID, 'key_projects', true) as $id) {
            if ($id && get_post_status((int) $id) === 'publish') {
                $projects[] = [
                    'name' => html_entity_decode(get_the_title((int) $id), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => (string) get_permalink((int) $id),
                ];
            }
        }

        return [
            'id' => $member->ID,
            'slug' => $member->post_name,
            // get_the_title() returns HTML (& → &#038;); decode it, Blade escapes it again
            'name' => html_entity_decode(get_the_title($member), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'role' => (string) get_post_meta($member->ID, 'role', true),
            'photo' => (int) get_post_thumbnail_id($member),
            // the About text as the editor's blocks render it (paragraphs)
            'about' => trim($member->post_content) === '' ? '' : trim(apply_filters('the_content', $member->post_content)),
            'projects' => $projects,
            'gap' => (bool) get_post_meta($member->ID, 'gap_before', true),
        ];
    }, $members);
}
