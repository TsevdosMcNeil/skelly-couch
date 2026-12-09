<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;
use Log1x\AcfComposer\Builder;

/**
 * Building Phases: a list of phases (left) and, on the right, one phase at a time (Figma: Listed Building Phasing).
 * Each phase is a Phase block (title + any blocks, usually the exploded view as an Image with "Tag" comments).
 * Hovering, focusing or tapping a phase in the list crossfades to it. resources/js/components/phases.js.
 */
class Phases extends Block
{
    public $name = 'Building Phases';

    public $slug = 'phases';

    public $description = 'A list of phases next to an image: hovering a phase shows its own image and tags. Add one Phase block per phase.';

    public $category = 'skelly-couch';

    public $icon = 'images-alt2';

    public $keywords = ['phases', 'building', 'stages', 'tags', 'exploded view'];

    public $blockVersion = 3;

    public $apiVersion = 3;

    public $supports = [
        'align' => false,
        'anchor' => true,
        'jsx' => true,
        'color' => ['background' => true, 'text' => true, 'gradients' => false, 'link' => false],
    ];

    public $template = [
        ['acf/phase' => ['data' => ['title' => 'Phase 1', '_title' => 'field_phase_title']]],
        ['acf/phase' => ['data' => ['title' => 'Phase 2', '_title' => 'field_phase_title']]],
        ['acf/phase' => ['data' => ['title' => 'Phase 3', '_title' => 'field_phase_title']]],
    ];

    public function with(): array
    {
        return [
            'heading' => get_field('heading') ?: __('Building Phases', 'sage'),
            'fixedImage' => get_field('fixed_image') !== false && get_field('fixed_image') !== 0 && get_field('fixed_image') !== '0',
            'phases' => $this->phaseTitles(),
        ];
    }

    /** The titles of the Phase blocks inside, in order (front end; the editor shows the phases themselves). */
    private function phaseTitles(): array
    {
        if (! $this->instance instanceof \WP_Block) {
            return [];
        }

        $titles = [];
        foreach ($this->instance->inner_blocks as $i => $inner) {
            if ($inner->name === 'acf/phase') {
                $titles[] = ($inner->attributes['data']['title'] ?? '') ?: sprintf(__('Phase %d', 'sage'), $i + 1);
            }
        }

        return $titles;
    }

    public function fields(): array
    {
        $fields = Builder::make('phases');

        $fields->addText('heading', [
            'label' => 'Heading',
            'placeholder' => 'Building Phases',
            'instructions' => 'The list below it is built from the Phase blocks inside (their titles).',
        ])
            ->addTrueFalse('fixed_image', [
                'label' => 'Same image for every phase',
                'instructions' => 'On: the image stays still and only the tags change when another phase is chosen (use it when every phase has the same drawing). Off: each phase fades in with its own image.',
                'ui' => 1,
                'default_value' => 1,
            ]);

        return $fields->build();
    }
}
