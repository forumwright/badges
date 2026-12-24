<?php

namespace Forumwright\Badges\Admin;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Forumwright\Admin\Hero;
use Forumwright\Badges\Badge;
use Forumwright\Badges\Files;
use Forumwright\Badges\Held;
use Forumwright\Badges\Rounds;
use Forumwright\Badges\Shelf;
use Forumwright\Badges\Starter;
use Forumwright\Models\User;
use Forumwright\Settings\Settings;
use Forumwright\View\Icons;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** Admin → Badges: all of them, what happened, and the settings. The first time, the twelve to pick from. */
final class BadgesAdmin extends Page
{
    use WithPagination;

    protected string $view = 'badges::admin.badges';

    protected static ?string $navigationLabel = 'Badges';

    protected static ?string $title = 'Badges';

    protected static ?string $slug = 'badges';

    protected static ?int $navigationSort = 66;

    #[Url(except: 'badges')]
    public string $tab = 'badges';

    /** History: a member or a badge. */
    #[Url(except: '')]
    public string $who = '';

    /** @var list<string> the first visit: which of the twelve */
    public array $picks = [];

    /** The first visit: count what people did before today. */
    public bool $before = true;

    /** @var array{beside: int, guests: bool, menu: bool, moment: bool} */
    public array $set = ['beside' => 1, 'guests' => true, 'menu' => true, 'moment' => true];

    public static function getNavigationIcon(): Htmlable
    {
        return Icons::svg('medal', 24);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('badges.manage') ?? false;
    }

    public function mount(Settings $settings): void
    {
        $this->tab = in_array($this->tab, ['badges', 'history', 'settings'], true) ? $this->tab : 'badges';
        $this->picks = array_keys(Starter::BADGES);
        foreach (array_keys($this->set) as $key) {
            $this->set[$key] = is_bool($this->set[$key]) ? (bool) $settings->get('forumwright-badges.'.$key) : (int) $settings->get('forumwright-badges.'.$key);
        }
        if ($this->tab === 'badges') {
            Badge::query()->get()->each(fn (Badge $b) => Files::draw($b, look: true)); // the site may have moved without its files
        }
    }

    public function show(string $tab): void
    {
        $this->tab = in_array($tab, ['badges', 'history', 'settings'], true) ? $tab : 'badges';
        $this->resetPage();
    }

    public function updatedWho(): void
    {
        $this->resetPage();
    }

    // ---- the first visit ------------------------------------------------------------------------------------------------

    public function pick(string $key): void
    {
        $this->picks = in_array($key, $this->picks, true) ? array_values(array_diff($this->picks, [$key])) : [...$this->picks, $key];
    }

    public function start(Settings $settings, Rounds $rounds): void
    {
        if ($this->picks === [] || Badge::query()->exists()) {
            return;
        }
        $settings->set('forumwright-badges.since', $this->before ? null : now()->toIso8601String());
        Starter::add($this->picks);
        Badge::query()->get()->each(fn (Badge $b) => Files::draw($b));
        Shelf::noteAny();
        $rounds->again();
        Notification::make()->title('Your badges are there.')->body('Members get what they’ve earned over the next minutes.')->success()->send();
    }

    // ---- one badge ------------------------------------------------------------------------------------------------------

    public function turn(int $id): void
    {
        $badge = Badge::query()->findOrFail($id);
        $badge->forceFill(['enabled' => ! $badge->enabled, 'to_check' => ! $badge->enabled && $badge->rule !== null])->save();
        Shelf::noteAny();
        Notification::make()->title($badge->enabled ? "{$badge->name} is on." : "{$badge->name} is off. Whoever has it keeps it for when it’s on again.")->success()->send();
    }

    public function up(int $id): void
    {
        $all = Badge::query()->orderBy('position')->orderBy('id')->get()->values();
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
        $badge = Badge::query()->findOrFail($id);
        $badge->delete();
        Files::remove($badge);
        Shelf::noteAny();
        Shelf::forgetCounts();
        Notification::make()->title("{$badge->name} is gone.")->success()->send();
    }

    public function save(Settings $settings): void
    {
        $settings->set('forumwright-badges.beside', max(0, min(3, (int) $this->set['beside'])));
        $settings->set('forumwright-badges.guests', (bool) $this->set['guests']);
        $settings->set('forumwright-badges.menu', (bool) $this->set['menu']);
        $settings->set('forumwright-badges.moment', (bool) $this->set['moment']);
        Notification::make()->title('Saved.')->success()->send();
    }

    // ---- what the page shows ----------------------------------------------------------------------------------------------

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $badges = Badge::query()->orderBy('position')->orderBy('id')->get();
        if ($badges->isEmpty()) {
            return ['screen' => 'first', 'hero' => $this->hero('Twelve badges are ready for you', 'Take the ones you like. Everything about them can be changed later.', ['off', 'Nothing yet'],
                [['v' => count($this->picks), 't' => 'picked', 'c' => 'wait', 'p' => (int) round(count($this->picks) / count(Starter::BADGES) * 100)], ['v' => 0, 't' => 'given', 'c' => 'off']])];
        }

        return match ($this->tab) {
            'history' => ['screen' => 'history', 'lines' => $this->history()],
            'settings' => ['screen' => 'settings', 'like' => Badge::query()->where('enabled', true)->orderBy('position')->limit(3)->get()],
            default => ['screen' => 'badges', 'badges' => $badges, 'counts' => app(Shelf::class)->counts(), 'hero' => $this->overview($badges->where('enabled', true)->count())],
        };
    }

    /** @param list<array<string, mixed>> $rings */
    private function hero(string $title, string $line, array $chip, array $rings): Hero
    {
        return new Hero(area: 'money', icon: Icons::svg('medal', 28), title: $title, line: $line, chip: $chip, rings: $rings); // the band's warm one
    }

    private function overview(int $on): Hero
    {
        $shelf = app(Shelf::class);
        [$done, $all] = $shelf->counted();
        $given = array_sum(array_map(array_sum(...), $shelf->counts()));
        $title = trans_choice('{1} One badge|[2,*] :count badges', $on, ['count' => $on]).', '.number_format($given).' given';
        $week = ['v' => Hero::short(Hero::count('forumwright-badges-week', DB::table('forumwright_badges_history')->where('what', '!=', 'taken')->where('created_at', '>=', now()->subWeek()))), 't' => 'given this week'];
        if (! app(Rounds::class)->whole() && Badge::query()->where('enabled', true)->whereNotNull('rule')->exists()) {
            $part = $all === 0 ? 100 : min(99, (int) floor($done / $all * 100));

            return $this->hero($title, 'Counting what people did before: '.number_format($done).' of '.number_format($all).' members so far.', ['wait', 'Counting'], [['v' => $part.'%', 'p' => $part, 't' => 'counted', 'c' => 'wait'], $week]);
        }
        $last = DB::table('forumwright_badges_history as h')->join('users as u', 'u.id', '=', 'h.user_id')->where('h.what', '!=', 'taken')->whereNull('u.anonymized_at')->orderByDesc('h.id')->first(['u.display_name', 'h.created_at']);
        $have = Hero::number(fn () => cache()->remember('forumwright-badges.have', 300, fn () => Held::query()->now()->distinct()->count('user_id')));
        $part = $all === 0 || $have === null ? null : min(100, (int) round($have / $all * 100));

        return $this->hero($title, $last === null ? 'Nobody has one yet.' : "The last one went to {$last->display_name}, ".Carbon::parse($last->created_at)->diffForHumans().'.', ['ok', 'On'],
            [['v' => $part === null ? null : $part.'%', 'p' => $part ?? 0, 't' => 'of members have one', 'c' => 'ok'], $week, ['v' => Badge::query()->where('enabled', true)->whereNull('rule')->count(), 't' => 'only by hand']]);
    }

    /** @return LengthAwarePaginator<int, \stdClass> */
    private function history(): LengthAwarePaginator
    {
        $like = addcslashes(mb_substr(trim(ltrim($this->who, '@')), 0, 40), '%_\\').'%';
        $lines = DB::table('forumwright_badges_history as h')->when(trim($this->who) !== '', fn ($q) => $q->where(fn ($q) => $q
            ->whereIn('h.user_id', User::query()->where('handle', 'like', strtolower($like))->orWhereLike('display_name', $like)->limit(200)->pluck('id'))
            ->orWhereIn('h.badge_id', Badge::query()->whereLike('name', $like)->pluck('id'))))->orderByDesc('h.id')->paginate(30);
        $people = User::query()->whereKey($lines->pluck('user_id')->merge($lines->pluck('by_id'))->filter()->unique()->all())->get(['id', 'handle', 'display_name', 'avatar_path', 'anonymized_at'])->keyBy('id');
        $badges = Badge::query()->whereKey($lines->pluck('badge_id')->unique()->all())->get()->keyBy('id');

        return $lines->through(function (\stdClass $l) use ($people, $badges): \stdClass {
            $l->badge = $badges[$l->badge_id];
            $l->member = $people[$l->user_id] ?? null;
            $by = $people[$l->by_id] ?? null;
            $l->by = $by === null || $by->anonymized_at !== null ? 'somebody who’s gone' : $by->display_name;

            return $l;
        });
    }
}
