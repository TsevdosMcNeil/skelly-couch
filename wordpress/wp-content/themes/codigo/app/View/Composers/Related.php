<?php

namespace App\View\Composers;

use Roots\Acorn\View\Composer;

/**
 * Data for partials/related: the Related section of the post being viewed (app/related.php), or null.
 */
class Related extends Composer
{
    protected static $views = [
        'partials.related',
    ];

    public function with(): array
    {
        return [
            'related' => \App\related((int) get_queried_object_id()),
        ];
    }
}
