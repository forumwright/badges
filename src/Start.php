<?php

namespace Forumwright\Badges;

use Forumwright\Extend\BaseExtender;
use Forumwright\Extensions\Extension;
use Illuminate\Contracts\Foundation\Application;

/** One Shelf for the whole page, so its parts don't each ask for the badges. */
final class Start extends BaseExtender
{
    public function register(Application $app, Extension $extension): void
    {
        $app->scoped(Shelf::class);
        $app->scoped(Beside::class); // see extend.php
    }
}
