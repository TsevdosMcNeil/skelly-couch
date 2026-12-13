<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Project details, in the project editor's sidebar. Saved as post meta (`architect`, `client`, `year`, `value`,
 * `area`, `location`) and shown in two places:
 * - the project page's details table: the Project facts block (app/Blocks/ProjectFacts.php) prints Architect,
 *   Client, Completion Date, Value and Area (0.8.5; it replaces the typed Facts table);
 * - the Work page (app/work.php): Year and Location in the list, Year for "Newest–Oldest"; Architect is the list's
 *   Lead Architect (else the project's Collaborators).
 * Sector and Collaborators are taxonomies (their own boxes in the same sidebar); "Featured" is the order set by
 * dragging in the Projects list.
 */
class ProjectDetails extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('project_details', [
            'title' => 'Project details',
            'position' => 'side',
        ]);

        $fields
            ->setLocation('post_type', '==', 'project');

        $fields
            ->addText('architect', [
                'label' => 'Architect',
                'instructions' => 'e.g. Stanton Williams',
            ])
            ->addText('client', [
                'label' => 'Client',
                'instructions' => 'e.g. The Rhodes Trust',
            ])
            ->addNumber('year', [
                'label' => 'Completion Date',
                'instructions' => 'The year, e.g. 2023. Also sorts the Work page.',
                'min' => 1900,
                'max' => 2100,
            ])
            ->addText('value', [
                'label' => 'Value',
                'instructions' => 'As it should read, e.g. £38m',
            ])
            ->addText('area', [
                'label' => 'Area',
                'instructions' => 'As it should read, e.g. 5,300 m² GIA',
            ])
            ->addText('location', [
                'label' => 'Location',
                'instructions' => 'e.g. Southwark, London (Work page list)',
            ]);

        return $fields->build();
    }
}
