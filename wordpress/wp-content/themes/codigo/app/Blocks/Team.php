<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;
use Log1x\AcfComposer\Builder;

/**
 * Team (Figma: Project Page Type A, component "R1 Team"): the team members who worked on this project — the members
 * (Team in the admin menu, post type `member`) whose "Key projects" include it — in the order dragged in the Team list
 * (menu order). Name at 338, role at 970, Large Body, rows 10 apart; the first row is active (black), the others
 * faded; the hovered or focused row becomes active and stays, and a drawn "+" fades in before its role while the
 * role slides right 36 (components/team.js, pcss/blocks/team.pcss).
 * Each row links to the member in the Practice page's People grid (`App\people_url()`:
 * /practice/?member=<slug>#people, which opens that member). The heading links to /practice/#people by default.
 * Its own coloured band like Awards (Color panel: background default plaster, text default black on light / white
 * on dark; 40 above, 120 below). Nothing shows on the page when no member has this project.
 *
 * Style "Practice" (0.10.3; Figma: Practice, People; People.mov; used on any page that isn't a project): the People
 * grid. Every published member (`App\people_members()`, app/people.php) as a square photo, five columns of 297 from
 * 180, 20 apart; "Leave a gap before" on a member leaves an empty square. No band or heading of its own (it sits in
 * the People chapter). A photo opens the member's blue panel beside it (634 × 614: from the photo's edge over the
 * next two columns and rows; to the right in columns 1–3, to the left in 4–5, upwards in the last row): name, role,
 * ×, About, Key Projects (links). It opens when the mouse stays on a photo for the "Hover delay" (Codigo
 * Theme settings → People, default 3 s; 0.10.5), also switching from an open panel to that person, or on a click /
 * tap, grows out of an 80 square at the photo's corner (clip-path, .38s cubic-bezier(.4, 0, .2, 1)) and
 * shrinks back on close (× or Esc only). While a panel is open or a photo
 * is hovered the other photos fade to .25. `?member=<slug>` opens that member on arrival. Behaviour:
 * components/people.js; CSS: pcss/blocks/people.pcss.
 */
class Team extends Block
{
    public $name = 'Team';

    public $description = 'Team members (Team in the admin menu): this project’s team (style “Project”), or the People grid of everyone (style “Practice”).';

    public $category = 'skelly-couch';

    public $icon = 'businessperson';

    public $keywords = ['team', 'people', 'members', 'engineers', 'staff'];

    public $post_types = ['project', 'page', 'wp_block'];   // wp_block: patterns (0.15.0)

    public $blockVersion = 3;

    public $apiVersion = 3;

    public $multiple = false;

    public $supports = [
        'align' => false,
        'anchor' => true,
        'mode' => false,
        'color' => ['background' => true, 'text' => true, 'gradients' => false, 'link' => false],
    ];

    public $mode = 'preview';

    /** "Project" (this project's team, the list band) and "Practice" (the People grid of every member). */
    public $styles = [
        ['name' => 'project', 'label' => 'Project', 'isDefault' => true],
        ['name' => 'practice', 'label' => 'Practice'],
    ];

    public function with(): array
    {
        $post_id = (int) ($this->post_id ?: \App\editing_post_id());

        // Practice layout: chosen, or anywhere that isn't a project or a pattern (a page has no team of its own)
        if ($this->getStyle() === 'practice' || ($post_id && ! in_array(get_post_type($post_id), ['project', 'wp_block'], true))) {
            $theme = \App\block_theme($this->block, '');

            return [
                'layout' => 'practice',
                'uid' => wp_unique_id('people-'),
                'theme' => $theme,
                'surface' => $theme !== '' ? \App\theme_surface($theme) : '',
                'members' => \App\people_members(),
                // Codigo Theme settings → People → Hover delay (seconds), in ms for components/people.js
                'hoverDelay' => (int) round(max(0, (float) \App\setting('people_hover_delay')) * 1000),
            ];
        }

        $theme = \App\block_theme($this->block, 'plaster');
        $link = get_field('heading_link');

        return [
            'layout' => 'project',
            'theme' => $theme,
            'surface' => \App\theme_surface($theme),
            'heading' => get_field('heading') ?: __('Team', 'sage'),
            'link' => [
                'url' => is_array($link) && ! empty($link['url']) ? $link['url'] : \App\people_url(),
                'target' => is_array($link) ? ($link['target'] ?? '') : '',
            ],
            'members' => $post_id ? $this->members($post_id) : [],
        ];
    }

    /**
     * The members whose "Key projects" include this project: name, role and their link on the Practice page.
     */
    private function members(int $project): array
    {
        $members = get_posts([
            'post_type' => 'member',
            'post_status' => 'publish',
            'numberposts' => -1,
            // "Key projects" is an ACF relationship: a serialized list of ids as strings
            'meta_query' => [['key' => 'key_projects', 'value' => '"'.$project.'"', 'compare' => 'LIKE']],
            'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
            // Our order exactly (the ordering plugin only sets menu_order, which is used here)
            'suppress_filters' => true,
        ]);

        return array_map(fn ($member) => [
            // get_the_title() returns HTML (& → &#038;); decode it, Blade escapes it again
            'name' => html_entity_decode(get_the_title($member), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'role' => (string) get_post_meta($member->ID, 'role', true),
            'url' => \App\people_url($member->post_name),
        ], $members);
    }

    public function fields(): array
    {
        $fields = Builder::make('team');

        $fields
            ->addText('heading', [
                'label' => 'Heading',
                'placeholder' => 'Team',
                'instructions' => 'Style “Project”. Empty = “Team”. The members come from Team in the admin menu (their “Key projects”).',
            ])
            ->addLink('heading_link', [
                'label' => 'Heading link',
                'instructions' => 'Style “Project”. Where the heading goes. Empty = the Practice page’s People grid (/practice/#people).',
                'return_format' => 'array',
            ]);

        return $fields->build();
    }
}
