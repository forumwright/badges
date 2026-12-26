<?php

namespace Forumwright\Badges\Admin;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Forumwright\Admin\Hero;
use Forumwright\Badges\Badge;
use Forumwright\Badges\Shelf;
use Forumwright\Settings\Settings;

/** Where badges show, and who sees them. */
final class SettingsAdmin extends Page
{
    use Places;

    private const ICON = 'cog';

    protected string $view = 'badges::admin.settings';

    protected static ?string $navigationLabel = 'Badge settings';

    protected static ?string $title = 'Badge settings';

    protected static ?string $slug = 'badges/settings';

    protected static ?int $navigationSort = 69;

    /** @var array{beside: int, guests: bool, menu: bool, moment: bool} */
    public array $set = ['beside' => 1, 'guests' => true, 'menu' => true, 'moment' => true];

    public static function shouldRegisterNavigation(): bool
    {
        return self::hasRow();
    }

    public function mount(Settings $settings): void
    {
        foreach (array_keys($this->set) as $key) {
            $this->set[$key] = is_bool($this->set[$key]) ? (bool) $settings->get('forumwright-badges.'.$key) : (int) $settings->get('forumwright-badges.'.$key);
        }
    }

    public function save(Settings $settings): void
    {
        $settings->set('forumwright-badges.beside', max(0, min(3, (int) $this->set['beside'])));
        $settings->set('forumwright-badges.guests', (bool) $this->set['guests']);
        $settings->set('forumwright-badges.menu', (bool) $this->set['menu']);
        $settings->set('forumwright-badges.moment', (bool) $this->set['moment']);
        Notification::make()->title('Saved.')->success()->send();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['like' => Badge::query()->where('enabled', true)->orderBy('position')->limit(3)->get(), 'hero' => $this->now()];
    }

    /** What's saved, not what somebody is trying out below. */
    private function now(): Hero
    {
        $settings = app(Settings::class);
        [$open, $moment] = [(bool) $settings->get('forumwright-badges.guests'), (bool) $settings->get('forumwright-badges.moment')];
        $rings = [['icon' => $open ? 'globe-alt' : 'lock-closed', 't' => $open ? 'open to everyone' : 'members only', 'c' => $open ? 'ok' : 'wait'], ['icon' => 'sparkles', 't' => $moment ? 'celebrated' : 'not celebrated', 'c' => $moment ? 'ok' : 'off']];
        if (Shelf::besideNames()) {
            $n = app(Shelf::class)->beside();
            array_unshift($rings, ['v' => $n, 't' => 'beside a name', 'c' => $n > 0 ? 'ok' : 'off']);
        }

        return $this->hero('Where your badges show', 'Who sees them, and what happens when somebody earns one.', null, $rings);
    }
}
