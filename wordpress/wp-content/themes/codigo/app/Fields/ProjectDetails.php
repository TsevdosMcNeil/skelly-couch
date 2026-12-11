<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Project details for the Work page (app/work.php): Year and Location, shown in its list and used to sort it
 * ("Newest–Oldest", the Year and Location columns). Saved as post meta `year` and `location`.
 * Sector and Lead Architect are taxonomies (the Sectors and Architects boxes in the same sidebar); "Featured" is the
 * order set by dragging in the Projects list.
 *
 * The project page's own Facts table is typed separately and doesn't read these.
 */
class ProjectDetails extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('project_details', [
            'title' => 'Project details (Work page)',
            'position' => 'side',
        ]);

        $fields
            ->setLocation('post_type', '==', 'project');

        $fields
            ->addNumber('year', [
                'label' => 'Year',
                'instructions' => 'Completion year, e.g. 2023. Sorts the Work page’s list.',
                'min' => 1900,
                'max' => 2100,
            ])
            ->addText('location', [
                'label' => 'Location',
                'instructions' => 'e.g. Southwark, London',
            ]);

        return $fields->build();
    }
}
