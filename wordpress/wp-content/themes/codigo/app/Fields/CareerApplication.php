<?php

namespace App\Fields;

use Log1x\AcfComposer\Builder;
use Log1x\AcfComposer\Field;

/**
 * Career "Applications" box (0.11.0, editor sidebar): the address this career's "How to apply" link writes to.
 * Empty = the default in Codigo Theme settings → Careers (App\career_email(), app/careers.php). The link itself is any
 * link to #career-email in the page (the "How to apply" synced pattern has one).
 */
class CareerApplication extends Field
{
    public function fields(): array
    {
        $fields = Builder::make('career_application', [
            'title' => 'Applications',
            'position' => 'side',
            'style' => 'default',
        ]);

        $fields
            ->setLocation('post_type', '==', 'career');

        $default = (string) \App\setting('careers_email');

        $fields
            ->addEmail('application_email', [
                'label' => 'Application email',
                'instructions' => $default !== ''
                    ? sprintf('Where the “How to apply” link sends applications for this career. Empty: %s (Codigo Theme settings → Careers).', $default)
                    : 'Where the “How to apply” link sends applications for this career. Empty: the default in Codigo Theme settings → Careers (not set yet).',
                'placeholder' => $default,
            ]);

        return $fields->build();
    }
}
