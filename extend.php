<?php

use Forumwright\Badges\Admin\BadgesAdmin;
use Forumwright\Badges\Admin\MakeBadge;
use Forumwright\Badges\BadgeNews;
use Forumwright\Badges\Beside;
use Forumwright\Badges\Files;
use Forumwright\Badges\MembersData;
use Forumwright\Badges\Pages\GiveBadge;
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
        ->slot('layout.footer', 'badges::slots.moment'),

    (new Livewire)->component('forumwright-badges-give', GiveBadge::class),

    (new Admin)->page(BadgesAdmin::class)->page(MakeBadge::class),

    new Locales(__DIR__.'/resources/lang', 'badges'),

    (new Permission)
        ->add('badges.give', 'Give badges', 'By hand, with a few words on why. Also taking one back.', section: 'Looking after others')
        ->add('badges.manage', 'Make and change badges', 'Everything under Admin → Badges.', section: 'Running the site'),

    (new Settings)
        ->default('forumwright-badges.beside', 1)
        ->default('forumwright-badges.guests', true)
        ->default('forumwright-badges.menu', true)
        ->default('forumwright-badges.any', false)
        ->default('forumwright-badges.moment', true)
        ->default('forumwright-badges.since', null),

    (new PersonalData)->declare(MembersData::declare(...)),

    new MembersData,

    (new Schedule)->add(function (Scheduler $schedule) {
        $schedule->call(function (): void {
            Files::drawMail(); // first, so an email about a new badge has its picture
            app(Rounds::class)->run();
        })
            ->everyMinute()
            ->name('forumwright-badges')
            ->withoutOverlapping(3); // a run takes seconds; killed, it's free again after three minutes
    }),
];

// Four places Forumwright gets next: beside a name, under a profile's head, in the menu, and in the bell. Their classes and views are
// left out of the package (.gitattributes) until they've been tried on a Forumwright that has the places.
if (method_exists(View::class, 'besideNames') && class_exists(Beside::class)) {
    $here[] = (new View)->besideNames(fn (array $ids): array => app(Beside::class)->names($ids, auth()->user()));
    $here[] = (new View)->slot('profile.under_head', 'badges::slots.under-head')->slot('layout.footer', 'badges::slots.card');
}
if (class_exists(Menu::class) && class_exists(Beside::class)) {
    $here[] = (new Menu)->link('badges::messages.title', route: 'badges.index', when: fn (?User $reader): bool => app(Shelf::class)->inMenu($reader));
}
if (class_exists(Notification::class) && class_exists(BadgeNews::class)) {
    $here[] = (new Notification)->kind('earned', label: 'badges::messages.notify', help: 'badges::messages.notify_help', icon: 'medal', color: '#a85800', email: true, push: true, lines: BadgeNews::class);
}

return $here;
