<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Team member "Key projects" (0.10.4: moved out of the sidebar box, app/Fields/Member.php, into its own box under the
 * content, in the editor's "Meta Boxes" pane, where the list has room; Pablo).
 * (0.15.4) A row per project (`project_roles`), with the person's role or roles on it and whether it shows in their
 * panel; it was a plain list of projects (`key_projects`), which is still read for members not saved since
 * (`App\member_projects()`, app/people.php). OpenAsset fills the rows of linked members.
 * Used by the Team block (a project's people, with their role on it) and the People grid panel.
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
            ->addRepeater('project_roles', [
                'label' => 'Key projects',
                'instructions' => 'The person appears in the Team list of these projects, with their role on each (no role = their job title). The ticked ones also show in their panel on the Practice page (People), in this order.',
                'layout' => 'table',
                'button_label' => 'Add a project',
            ])
                ->addPostObject('project', [
                    'label' => 'Project',
                    'post_type' => ['project'],
                    'required' => 1,
                    'return_format' => 'id',
                    'wrapper' => ['width' => '40'],
                ])
                ->addTextarea('roles', [
                    'label' => 'Role on the project',
                    'instructions' => 'One per line',
                    'rows' => 2,
                    'new_lines' => '',
                    'wrapper' => ['width' => '40'],
                ])
                ->addTrueFalse('panel', [
                    'label' => 'Show in the person’s panel',
                    'ui' => 1,
                    'default_value' => 1,
                    'wrapper' => ['width' => '20'],
                ])
            ->endRepeater();

        return $fields->build();
    }
}
