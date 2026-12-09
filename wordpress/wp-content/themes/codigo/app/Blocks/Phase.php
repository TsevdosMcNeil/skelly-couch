<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;
use Log1x\AcfComposer\Builder;

/**
 * Phase: one phase of a Building Phases block. Its title goes in the list; it holds any blocks, usually the
 * exploded view (an Image with "Tag" comments). Each phase can use the same drawing or its own.
 */
class Phase extends Block
{
    public $name = 'Phase';

    public $description = 'One phase of a Building Phases block: a title for the list, and the blocks shown for it.';

    public $category = 'skelly-couch';

    public $icon = 'format-image';

    public $keywords = ['phase', 'stage'];

    public $blockVersion = 3;

    public $apiVersion = 3;

    public $parent = ['acf/phases'];

    public $supports = [
        'align' => false,
        'jsx' => true,
    ];

    public $template = [
        'core/image' => ['sizeSlug' => 'full'],
    ];

    public function with(): array
    {
        return [
            'title' => get_field('title') ?: __('Phase', 'sage'),
        ];
    }

    public function fields(): array
    {
        $fields = Builder::make('phase');

        $fields->addText('title', [
            'label' => 'Title',
            'required' => true,
            'instructions' => 'Shown in the Building Phases list, e.g. "Phase 1".',
        ]);

        return $fields->build();
    }
}
