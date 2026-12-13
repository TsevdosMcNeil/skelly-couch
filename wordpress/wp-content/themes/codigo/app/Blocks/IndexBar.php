<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;
use Log1x\AcfComposer\Builder;

/**
 * Index bar (Figma: Project Page — Grid / List, top; recording ProjectIndexfilters.mov): "View · Sort · Filter" at
 * Large Body on the S+C mark's line, at 970 / 1128 / 1287. Hovering a word (or clicking it) opens the three lists
 * together, Body, under their words; the one in use is black, the others faded. They open and close as in the Figma
 * prototype (one edge wiping down, 0.365s); the bar is sticky, and the projects are pushed down by the edge instead
 * of being covered (George). Filter: choosing a sector adds "+" after it,
 * fades the others and opens a fourth column at 1525 with "Clear" and the sector's sub-sectors (any number can be
 * chosen); the chosen sector again shows everything.
 *
 * Each choice is a link to the Work page with that state in the address (app/work.php); components/work-index.js
 * follows them without reloading the page and does the opening and the push.
 * Put it first on the Work page, straight in the page (not in a Section), above Project grid and Project list.
 * CSS: resources/css/pcss/blocks/work.pcss.
 */
class IndexBar extends Block
{
    public $name = 'Index bar';

    public $description = 'View · Sort · Filter for the Work page’s Project grid and Project list.';

    public $category = 'skelly-couch';

    public $icon = 'filter';

    public $keywords = ['work', 'projects', 'filter', 'sort', 'view', 'index', 'sector'];

    public $post_types = ['page'];

    public $blockVersion = 3;

    public $apiVersion = 3;

    public $multiple = false;

    public $supports = [
        'align' => false,
        'anchor' => false,
        'mode' => false,
    ];

    public $mode = 'preview';

    public function with(): array
    {
        $views = array_values(array_intersect(array_keys(\App\WORK_VIEWS), (array) (get_field('views') ?: [])));
        $sorts = array_values(array_intersect(array_keys(\App\WORK_SORTS), (array) (get_field('sorts') ?: [])));

        return [
            // None ticked (or never saved): all of them
            'menus' => \App\work_menus($views ?: array_keys(\App\WORK_VIEWS), $sorts ?: array_keys(\App\WORK_SORTS)),
        ];
    }

    public function fields(): array
    {
        $fields = Builder::make('index_bar');

        $fields
            ->addCheckbox('views', [
                'label' => 'Views',
                'instructions' => 'The choices under “View”. None ticked = all. Sites and Collaborations will be added here when they are built.',
                'choices' => \App\WORK_VIEWS,
                'layout' => 'horizontal',
                'return_format' => 'value',
            ])
            ->addCheckbox('sorts', [
                'label' => 'Sort',
                'instructions' => 'The choices under “Sort”. None ticked = all. (The list’s column titles always sort.)',
                'choices' => \App\WORK_SORTS,
                'layout' => 'horizontal',
                'return_format' => 'value',
            ]);

        return $fields->build();
    }
}
