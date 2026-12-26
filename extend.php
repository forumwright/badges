<?php

use Forumwright\Badges\Admin\BadgesAdmin;
use Forumwright\Badges\Admin\CourseBadgesAdmin;
use Forumwright\Badges\Admin\HistoryAdmin;
use Forumwright\Badges\Admin\MakeBadge;
use Forumwright\Badges\Admin\SettingsAdmin;
use Forumwright\Badges\BadgeNews;
use Forumwright\Badges\Beside;
use Forumwright\Badges\CourseBadges;
use Forumwright\Badges\Files;
use Forumwright\Badges\MembersData;
use Forumwright\Badges\Pages\GiveBadge;
use Forumwright\Badges\Pages\MakeForCourse;
use Forumwright\Badges\Rounds;
use Forumwright\Badges\Shelf;
use Forumwright\Badges\Start;
use Forumwright\Extend\Admin;
use Forumwright\Extend\Livewire;
use Forumwright\Extend\Locales;
use Forumwright\Extend\Menu;
use Forumwright\Extend\Notification;
use Forumwright\Extend\Permission;
use Forumwright\Extend\PersonalData;
use Forumwright\Extend\Routes;
use Forumwright\Extend\Schedule;
use Forumwright\Extend\Settings;
use Forumwright\Extend\View;
use Forumwright\Models\User;
use Forumwright\View\Slots;
use Illuminate\Console\Scheduling\Schedule as Scheduler;

$here = [
    new Start,

    (new Routes('web'))->file(__DIR__.'/routes.php'),

    (new View)
        ->namespace('badges', __DIR__.'/resources/views')
        ->slot('profile.tabs', 'badges::slots.tab')
        ->slot('thread.tools', 'badges::slots.tools')
        ->slot('settings.notifications.top', 'badges::slots.settings')
        ->slot('settings.erase.goes', 'badges::slots.erase-goes')
        ->slot('settings.erase.stays', 'badges::slots.erase-stays')
        ->slot('layout.footer', 'badges::slots.moment')
        ->slot('course.builder.tabs', 'badges::slots.course-tab', priority: 10)
        ->slot('pro::certificate.beside', 'badges::slots.beside-certificate')
        ->slot('course.finished', 'badges::slots.course-ring', priority: 10),

    (new Livewire)->component('forumwright-badges-give', GiveBadge::class)->component('forumwright-badges-course', MakeForCourse::class),

    (new Admin)->page(BadgesAdmin::class)->page(CourseBadgesAdmin::class)->page(HistoryAdmin::class)->page(SettingsAdmin::class)->page(MakeBadge::class),

    new Locales(__DIR__.'/resources/lang', 'badges'),

    (new Permission)
        ->add('badges.give', 'Give badges', 'By hand, with a few words on why. Also taking one back.', section: 'Looking after others')
        ->add('badges.course', 'Make a badge for their own courses', 'One for each course they’re an instructor of. Whoever finishes the course gets it.', section: 'Taking part')
        ->add('badges.manage', 'Make and change badges', 'Everything on the Badges page in the admin.', section: 'Running the site'),

    (new Settings)
        ->default('forumwright-badges.beside', 1)
        ->default('forumwright-badges.guests', true)
        ->default('forumwright-badges.menu', true)
        ->default('forumwright-badges.any', false)
        ->default('forumwright-badges.moment', true)
        ->default('forumwright-badges.course-pictures', true)
        ->default('forumwright-badges.since', null),

    (new PersonalData)->declare(MembersData::declare(...)),

    new MembersData,

    (new Schedule)->add(function (Scheduler $schedule) {
        $schedule->call(function (): void {
            Files::renew(); // first, so an email about a new badge has its picture
            app(Rounds::class)->run();
            app(CourseBadges::class)->catchUp();
            Files::sweep();
        })
            ->everyMinute()
            ->name('forumwright-badges')
            ->withoutOverlapping(3); // a run takes seconds; killed, it's free again after three minutes
    }),
];

// Places newer versions of Forumwright have. On an older one Badges does without them, and nothing mentions them: so it can be updated
// before Forumwright or after it.
if (Shelf::besideNames()) {
    $here[] = (new View)
        ->besideNames(fn (array $ids): array => app(Beside::class)->names($ids, auth()->user()))
        ->slot('layout.footer', 'badges::slots.card');
}
if (in_array('profile.under_head', Slots::NAMES, true)) {
    $here[] = (new View)->slot('profile.under_head', 'badges::slots.under-head');
}
if (in_array('course.band', Slots::NAMES, true)) {
    $here[] = (new View)->slot('course.band', 'badges::slots.course-band');
}
if (class_exists(Menu::class)) {
    $here[] = (new Menu)->link('badges::messages.title', route: 'badges.index', when: fn (?User $reader): bool => app(Shelf::class)->inMenu($reader));
}
if (Shelf::inBell()) {
    $here[] = (new Notification)->kind('earned', label: 'badges::messages.notify', help: 'badges::messages.notify_help', icon: 'medal', color: '#a85800', email: true, push: true, lines: BadgeNews::class);
}

return $here;
