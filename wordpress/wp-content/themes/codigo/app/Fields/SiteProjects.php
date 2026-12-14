<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Projects on this site (0.9.0), under the site's content: the projects whose "Site" is this site. Adding a project
 * here sets its Site (taking it off any other site); removing one clears it. Nothing is stored on the site itself:
 * the projects hold the link (app/sites.php).
 */
class SiteProjects extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('site_projects', [
            'title' => 'Projects on this site',
            'position' => 'normal',
        ]);

        $fields
            ->setLocation('post_type', '==', 'site');

        $fields
            ->addRelationship('site_projects', [
                'label' => 'Projects',
                'instructions' => 'The same link as each project’s “Site” field: change it here or there. A project can be on one site only, so adding it here takes it off any other site.',
                'post_type' => ['project'],
                'filters' => ['search'],
                'return_format' => 'id',
            ]);

        return $fields->build();
    }
}
