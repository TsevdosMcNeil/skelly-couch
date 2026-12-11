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
 * Each row links to the Practice page's team with that member chosen (/practice/?member=<slug>#team: the browser
 * scrolls to #team; the Practice page will open the member). The heading links to /practice/#team by default.
 * Its own coloured band like Awards (Color panel: background default plaster, text default black on light / white
 * on dark; 40 above, 120 below). Nothing shows on the page when no member has this project.
 */
class Team extends Block
{
    public $name = 'Team';

    public $description = 'The team members who worked on this project (Team in the admin menu, “Key projects”).';

    public $category = 'skelly-couch';

    public $icon = 'businessperson';

    public $keywords = ['team', 'people', 'members', 'engineers', 'staff'];

    public $post_types = ['project'];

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

    public function with(): array
    {
        $post_id = (int) ($this->post_id ?: \App\editing_post_id());
        $theme = \App\block_theme($this->block, 'plaster');
        $link = get_field('heading_link');

        return [
            'theme' => $theme,
            'surface' => \App\theme_surface($theme),
            'heading' => get_field('heading') ?: __('Team', 'sage'),
            'link' => [
                'url' => is_array($link) && ! empty($link['url']) ? $link['url'] : home_url('/practice/#team'),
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
            'url' => add_query_arg('member', $member->post_name, home_url('/practice/')).'#team',
        ], $members);
    }

    public function fields(): array
    {
        $fields = Builder::make('team');

        $fields
            ->addText('heading', [
                'label' => 'Heading',
                'placeholder' => 'Team',
                'instructions' => 'Empty = “Team”. The members come from Team in the admin menu (their “Key projects”).',
            ])
            ->addLink('heading_link', [
                'label' => 'Heading link',
                'instructions' => 'Where the heading goes. Empty = the Practice page’s team (/practice/#team).',
                'return_format' => 'array',
            ]);

        return $fields->build();
    }
}
