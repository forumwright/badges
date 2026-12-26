<?php

namespace Forumwright\Badges\Admin;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Forumwright\Admin\Hero;
use Forumwright\Badges\Badge;
use Forumwright\Badges\CourseBadge;
use Forumwright\Badges\Files;
use Forumwright\Badges\Held;
use Forumwright\Badges\Rounds;
use Forumwright\Badges\Shelf;
use Forumwright\Badges\Starter;
use Forumwright\Settings\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** All badges. The first time, the twelve to pick from. */
final class BadgesAdmin extends Page
{
    use Places;

    private const ICON = 'medal';

    protected string $view = 'badges::admin.badges';

    protected static ?string $navigationLabel = 'Badges';

    protected static ?string $title = 'Badges';

    protected static ?string $slug = 'badges';

    protected static ?int $navigationSort = 66;

    /** @var list<string> the first visit: which of the twelve */
    public array $picks = [];

    /** The first visit: count what people did before today. */
    public bool $before = true;

    /** The place in the menu is lit on "Make one" too, and on an older Forumwright on all of our pages: there it's the only one. */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return array_map(fn (string $page): string => $page::getRouteName(), [self::class, MakeBadge::class, ...self::hasRow() ? [] : [CourseBadgesAdmin::class, HistoryAdmin::class, SettingsAdmin::class]]);
    }

    public function mount(): void
    {
        // Until 1.1 the history and the settings were tabs of this page.
        $to = match (request()->query('tab')) {
            'history' => HistoryAdmin::getUrl(is_string($who = request()->query('who')) && $who !== '' ? ['who' => $who] : []),
            'settings' => SettingsAdmin::getUrl(),
            default => null,
        };
        if ($to !== null) {
            $this->redirect($to);

            return;
        }
        $this->picks = array_keys(Starter::BADGES);
        Badge::query()->withExists('course')->get()->each(fn (Badge $b) => Files::draw($b, look: true)); // the site may have moved without its files
    }

    // ---- the first visit ------------------------------------------------------------------------------------------------

    public function pick(string $key): void
    {
        $this->picks = in_array($key, $this->picks, true) ? array_values(array_diff($this->picks, [$key])) : [...$this->picks, $key];
    }

    public function start(Settings $settings, Rounds $rounds): void
    {
        if ($this->picks === [] || Badge::query()->teams()->exists()) {
            return;
        }
        $settings->set('forumwright-badges.since', $this->before ? null : now()->toIso8601String());
        Starter::add($this->picks);
        Badge::query()->withExists('course')->get()->each(fn (Badge $b) => Files::draw($b));
        Shelf::noteAny();
        $rounds->again();
        Notification::make()->title('Your badges are there.')->body('Members get what they’ve earned over the next minutes.')->success()->send();
    }

    // ---- one badge ------------------------------------------------------------------------------------------------------

    public function turn(int $id): void
    {
        $badge = Badge::query()->teams()->findOrFail($id);
        $badge->forceFill(['enabled' => ! $badge->enabled, 'to_check' => ! $badge->enabled && $badge->rule !== null])->save();
        Shelf::noteAny();
        Notification::make()->title($badge->enabled ? "{$badge->name} is on." : "{$badge->name} is off. Whoever has it keeps it for when it’s on again.")->success()->send();
    }

    public function up(int $id): void
    {
        $all = Badge::query()->teams()->orderBy('position')->orderBy('id')->get()->values();
        $at = $all->search(fn (Badge $b) => $b->id === $id);
        if ($at) {
            $order = $all->all();
            [$order[$at - 1], $order[$at]] = [$order[$at], $order[$at - 1]];
            foreach ($order as $i => $badge) {
                $badge->position !== $i + 1 && $badge->forceFill(['position' => $i + 1])->save();
            }
        }
    }

    public function delete(int $id): void
    {
        $badge = Badge::query()->teams()->findOrFail($id);
        $badge->delete();
        Files::remove($badge);
        Shelf::noteAny();
        Shelf::forgetCounts();
        Notification::make()->title("{$badge->name} is gone.")->success()->send();
    }

    // ---- what the page shows ----------------------------------------------------------------------------------------------

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $badges = Badge::query()->teams()->orderBy('position')->orderBy('id')->get();
        if ($badges->isEmpty()) {
            return ['screen' => 'first', 'hero' => $this->hero('Twelve badges are ready for you', 'Take the ones you like. Everything about them can be changed later.', ['off', 'Nothing yet'],
                [['v' => count($this->picks), 't' => 'picked', 'c' => 'wait', 'p' => (int) round(count($this->picks) / count(Starter::BADGES) * 100)], ['v' => 0, 't' => 'given', 'c' => 'off']])];
        }

        return ['screen' => 'badges', 'badges' => $badges, 'counts' => app(Shelf::class)->counts(), 'hero' => $this->overview($badges->where('enabled', true)->count())];
    }

    private function overview(int $on): Hero
    {
        $shelf = app(Shelf::class);
        [$done, $all] = $shelf->counted();
        $courses = CourseBadge::query()->whereNotNull('badge_id')->select('badge_id'); // they have a page of their own
        $given = array_sum(array_map(array_sum(...), array_diff_key($shelf->counts(), $courses->clone()->pluck('badge_id', 'badge_id')->all())));
        $title = trans_choice('{1} One badge|[2,*] :count badges', $on, ['count' => $on]).', '.number_format($given).' given';
        $week = ['v' => Hero::short(Hero::count('forumwright-badges-week', DB::table('forumwright_badges_history')->where('what', '!=', 'taken')->whereNotIn('badge_id', $courses->clone())->where('created_at', '>=', now()->subWeek()))), 't' => 'given this week'];
        if (! app(Rounds::class)->whole() && Badge::query()->where('enabled', true)->whereNotNull('rule')->exists()) {
            $part = $all === 0 ? 100 : min(99, (int) floor($done / $all * 100));

            return $this->hero($title, 'Counting what people did before: '.number_format($done).' of '.number_format($all).' members so far.', ['wait', 'Counting'], [['v' => $part.'%', 'p' => $part, 't' => 'counted', 'c' => 'wait'], $week]);
        }
        $last = DB::table('forumwright_badges_history as h')->join('users as u', 'u.id', '=', 'h.user_id')->where('h.what', '!=', 'taken')->whereNotIn('h.badge_id', $courses->clone())->whereNull('u.anonymized_at')->orderByDesc('h.id')->first(['u.display_name', 'h.created_at']);
        $have = Hero::number(fn () => cache()->remember('forumwright-badges.have', 300, fn () => Held::query()->now()->whereNotIn('badge_id', $courses->clone())->distinct()->count('user_id')));
        $part = $all === 0 || $have === null ? null : min(100, (int) round($have / $all * 100));

        return $this->hero($title, $last === null ? 'Nobody has one yet.' : "The last one went to {$last->display_name}, ".Carbon::parse($last->created_at)->diffForHumans().'.', ['ok', 'On'],
            [['v' => $part === null ? null : $part.'%', 'p' => $part ?? 0, 't' => 'of members have one', 'c' => 'ok'], $week, ['v' => Badge::query()->where('enabled', true)->whereNull('rule')->count(), 't' => 'only by hand']]);
    }
}
