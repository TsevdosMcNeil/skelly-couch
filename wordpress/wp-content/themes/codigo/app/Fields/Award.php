<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Award data (post type `award`, app/post-types.php). The award itself is the title ("RIBA South Award",
 * "World Architecture Festival, Completed Buildings: Retrofit").
 *
 * Shown by the Awards block (app/Blocks/Awards.php) on the linked project (or projects: usually one, more when a
 * project has several pages, e.g. two versions), newest year first, in the order set by
 * dragging in the admin list. "Archive" is for the Practice page (George: "a list of old awards they want to
 * mention, presented in one large list"); projects list every award, archived or not.
 */
class Award extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('award', [
            'title' => 'Award',
            'position' => 'acf_after_title',
            'style' => 'seamless',
        ]);

        $fields
            ->setLocation('post_type', '==', 'award');

        $fields
            ->addNumber('year', [
                'label' => 'Year',
                'required' => 1,
                'min' => 1900,
                'max' => 2100,
                'default_value' => (int) date('Y'),
                'wrapper' => ['width' => 25],
            ])
            ->addText('result', [
                'label' => 'Result',
                'instructions' => 'e.g. Winner, Shortlisted, Highly Commended, Project of the Year, Green Certificate',
                'required' => 1,
                'wrapper' => ['width' => 75],
            ])
            // Saved as a list of ids; awards saved before 0.7.6 hold a single id (both are read: Awards block,
            // award_project_name())
            ->addPostObject('project', [
                'label' => 'Project',
                'instructions' => 'The project’s page. The award shows in that project’s Awards block. Usually one; add more when the project has several pages.',
                'post_type' => ['project'],
                'allow_null' => 1,
                'multiple' => 1,
                'return_format' => 'id',
                'ui' => 1,
                'wrapper' => ['width' => 50],
            ])
            ->addText('project_name', [
                'label' => 'Project name (only if the project has no page)',
                'instructions' => 'Used on the Practice page when no project is chosen.',
                'wrapper' => ['width' => 50],
            ])
            ->addTrueFalse('archive', [
                'label' => 'Archive',
                'message' => 'Show in the Practice page’s Archive list instead of under its year',
                'ui' => 1,
            ]);

        return $fields->build();
    }
}
