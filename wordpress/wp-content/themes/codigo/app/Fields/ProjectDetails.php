<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Project details, under the project's content in the editor (the "Meta Boxes" pane; 0.8.6: there is room for a
 * row per fact). Saved as post meta and shown in two places:
 * - the project page's Facts block (app/facts.php, app/Blocks/Facts.php): Architect, Client, Completion Date, Value,
 *   Area, each with its own Label (empty = the default from Codigo Theme settings → "Facts labels") and a "Show"
 *   tick; then the Extra facts rows;
 * - the Work page (app/work.php): Completion Date (`year`) and Location in the list and for sorting; Architect is the
 *   list's Lead Architect (else the project's Collaborators).
 * Sector and Collaborators are taxonomies (their boxes in the sidebar); "Featured" is the order set by dragging in
 * the Projects list.
 */
class ProjectDetails extends Field
{
    /** Fixed facts: key => [field label, instructions] (default labels: App\FACTS) */
    private const FACTS = [
        'architect' => ['Architect', 'e.g. Stanton Williams'],
        'client' => ['Client', 'e.g. The Rhodes Trust'],
        'year' => ['Completion Date', 'The year, e.g. 2023. Also sorts the Work page.'],
        'value' => ['Value', 'As it should read, e.g. £38m'],
        'area' => ['Area', 'As it should read, e.g. 5,300 m² GIA'],
    ];

    public function fields(): array
    {
        $fields = Builder::make('project_details', [
            'title' => 'Project details',
            'position' => 'normal',
            'style' => 'default',
        ]);

        $fields
            ->setLocation('post_type', '==', 'project');

        foreach (self::FACTS as $key => [$label, $instructions]) {
            $value = ['label' => $label, 'instructions' => $instructions, 'wrapper' => ['width' => '50']];
            if ($key === 'year') {
                $fields->addNumber($key, $value + ['min' => 1900, 'max' => 2100]);
            } else {
                $fields->addText($key, $value);
            }
            $fields
                ->addText($key.'_label', [
                    'label' => 'Label',
                    'instructions' => 'Only for this project (empty = the default).',
                    'wrapper' => ['width' => '35'],
                ])
                ->addTrueFalse($key.'_show', [
                    'label' => 'Show in Facts',
                    'ui' => 1,
                    'default_value' => 1,
                    'wrapper' => ['width' => '15'],
                ]);
        }

        $fields
            ->addRepeater('facts_extra', [
                'label' => 'Extra facts',
                'instructions' => 'More rows for the Facts table, after the ones above (e.g. Structural engineer).',
                'layout' => 'table',
                'button_label' => 'Add a row',
            ])
                ->addText('label', ['label' => 'Label', 'wrapper' => ['width' => '35']])
                ->addText('value', ['label' => 'Value', 'wrapper' => ['width' => '65']])
            ->endRepeater()
            ->addText('location', [
                'label' => 'Location',
                'instructions' => 'Work page list only, e.g. Southwark, London.',
            ]);

        return $fields->build();
    }
}
