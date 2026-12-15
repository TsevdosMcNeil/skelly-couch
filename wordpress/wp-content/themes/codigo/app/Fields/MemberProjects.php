<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Team member "Key projects" (0.10.4: moved out of the sidebar box, app/Fields/Member.php, into its own box under the
 * content, in the editor's "Meta Boxes" pane, where the relationship list has room; Pablo). Same field name
 * (`key_projects`, post meta), so the saved values stay; its key is now `field_member_projects_key_projects`.
 * Used by the Team block (project rows: members whose key projects include the project) and the People grid panel.
 */
class MemberProjects extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('member_projects', [
            'title' => 'Key projects',
            'position' => 'normal',
            'style' => 'default',
            'menu_order' => 10,
        ]);

        $fields
            ->setLocation('post_type', '==', 'member');

        $fields
            ->addRelationship('key_projects', [
                'label' => 'Key projects',
                'instructions' => 'Projects shown in this person’s panel on the Practice page (People), in this order. The person also appears in the Team list of these projects.',
                'post_type' => ['project'],
                'filters' => ['search'],
                'return_format' => 'id',
            ]);

        return $fields->build();
    }
}
