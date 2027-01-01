<?php

namespace Forumwright\Badges;

use Forumwright\Courses\CourseFinished;
use Forumwright\Extend\BaseExtender;
use Forumwright\Extensions\Extension;
use Forumwright\Members\Gifts\Gifts;
use Illuminate\Contracts\Foundation\Application;

/** One Shelf for the whole page, so its parts don't each ask for the badges. A badge as something that comes with a purchase. And a course's badge for whoever has just finished it. */
final class Start extends BaseExtender
{
    public function register(Application $app, Extension $extension): void
    {
        $app->scoped(Shelf::class);
        $app->scoped(Beside::class);
    }

    public function boot(Application $app, Extension $extension): void
    {
        class_exists(Gifts::class) && $app->afterResolving(Gifts::class, fn (Gifts $gifts) => $gifts->add($app->make(BadgeGift::class)));
        $app['events']->listen(CourseFinished::class, function (CourseFinished $e) use ($app): void {
            try {
                $badge = $app->make(CourseBadges::class)->give($e->user, $e->course);
            } catch (\Throwable $x) {
                report($x); // the course is finished all the same, and the scheduled task gives them the badge
                rescue(fn () => CourseBadge::query()->where('course_id', $e->course->id)->update(['earlier' => 0]));

                return;
            }
            if ($badge !== null) {
                session()->forget('forumwright-badges.asked'); // the next page tells them, not the one in a minute
                $e->url ??= route('badges.finished', $e->course->slug); // a certificate goes first
            }
        });
    }
}
