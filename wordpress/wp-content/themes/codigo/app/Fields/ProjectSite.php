<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Site (0.9.0), in the project editor's sidebar: the site (campus) the project is on, one at most. Post meta `site`
 * (the site's id). The site's "Projects on this site" list shows the same link from the other side and stays in step
 * with it (app/sites.php).
 */
class ProjectSite extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('project_site', [
            'title' => 'Site',
            'position' => 'side',
        ]);

        $fields
            ->setLocation('post_type', '==', 'project');

        $fields
            ->addPostObject('site', [
                'label' => 'Site',
                'instructions' => 'The campus this project is on, if any (Work page → View → Sites, and the site’s page).',
                'post_type' => ['site'],
                'allow_null' => 1,
                'multiple' => 0,
                'return_format' => 'id',
                'ui' => 1,
            ]);

        return $fields->build();
    }
}
