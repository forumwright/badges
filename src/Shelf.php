<?php

namespace Forumwright\Badges;

use Forumwright\Extend\Notification;
use Forumwright\Extend\View;
use Forumwright\Members\Mutes;
use Forumwright\Models\User;
use Forumwright\Notifications\Tell;
use Forumwright\Settings\Settings;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** Everything pages ask about badges: who has which, and how far somebody is. One of these per request. */
final class Shelf
{
    /** @var Collection<int, Badge>|null */
    private ?Collection $badges = null;

    /** @var array<int, list<int>> */
    private array $blocked = [];

    /** @var \WeakMap<User, Collection<int, Held>> the tab and the card on a profile get the same member, and share one question */
    private \WeakMap $shown;

    public function __construct(private readonly ConnectionInterface $db, private readonly Settings $settings, private readonly Mutes $mutes)
    {
        $this->shown = new \WeakMap;
    }

    /** @return Collection<int, Badge> the ones that are turned on, by id, in the owner's order */
    public function badges(): Collection
    {
        return $this->badges ??= Badge::query()->where('enabled', true)->orderBy('position')->orderBy('id')->get()->keyBy('id');
    }

    /**
     * These badges, by id: the team's that are turned on, and all that courses gave. Those stay with whoever earned them, also when the
     * course or its badge is off.
     *
     * @param  array<int>  $ids
     * @return Collection<int, Badge>
     */
    public function known(array $ids): Collection
    {
        $team = $this->badges()->toBase()->only($ids); // a list of models would lose its keys here
        $others = array_diff($ids, $team->keys()->all());

        return $others === [] ? $team : $team->union(Badge::query()->whereKey($others)->where('enabled', false)->whereHas('course')->with('course.of')->get()->toBase()->keyBy('id'));
    }

    /** Guests too, unless the owner keeps the page for members. */
    public function open(?User $reader): bool
    {
        return $reader !== null || (bool) $this->settings->get('forumwright-badges.guests');
    }

    /** Between two people who blocked each other a profile shows no activity, and no badges. */
    public function shows(User $member, ?User $reader): bool
    {
        return ! in_array($member->id, $this->blocked($reader), true);
    }

    /** @return list<int> members this reader doesn't meet in a list of people: muted, or blocked by one of the two */
    public function apart(?User $reader): array
    {
        return [...array_map(intval(...), $this->mutes->of($reader)['person']), ...$this->blocked($reader)];
    }

    /** @return list<int> who blocked this reader, or was blocked by them */
    public function blocked(?User $reader): array
    {
        return $reader === null ? [] : $this->blocked[$reader->id] ??= $this->db->table('user_blocks')->where('blocker_id', $reader->id)->pluck('blocked_id')
            ->merge($this->db->table('user_blocks')->where('blocked_id', $reader->id)->pluck('blocker_id'))->map(intval(...))->unique()->values()->all();
    }

    /**
     * What stands beside these members' names, first one first; more than may be shown, in case the owner turned one off.
     *
     * @param  array<int>  $ids
     * @return Collection<int, Held> each with its badge and the member's handle
     */
    public function placed(array $ids): Collection
    {
        return Held::query()->now()->where('hidden', false)->whereNotNull('place')->whereIn('user_id', $ids)->join('users', 'users.id', '=', 'user_id')
            ->orderBy('user_id')->orderBy('place')->get(['forumwright_badges_held.*', 'users.handle'])
            ->filter(fn (Held $h) => $this->badges()->has($h->badge_id))->each(fn (Held $h) => $h->setRelation('badge', $this->badges()[$h->badge_id]))->values();
    }

    /** Asked on every page of the site, so it's answered from settings alone. */
    public function inMenu(?User $reader): bool
    {
        return (bool) $this->settings->get('forumwright-badges.menu') && (bool) $this->settings->get('forumwright-badges.any') && $this->open($reader);
    }

    /** After badges were added, turned on or off, or deleted: without one there's no link in the menu. */
    public static function noteAny(): void
    {
        app(Settings::class)->set('forumwright-badges.any', Badge::query()->where('enabled', true)->exists() || CourseBadge::query()->where('enabled', true)->whereNotNull('badge_id')->exists());
    }

    /** Whether this Forumwright has a place beside names. Without it nobody is asked to choose what stands there. */
    public static function besideNames(): bool
    {
        return method_exists(View::class, 'besideNames');
    }

    /** Whether badges can stand in the bell: this Forumwright knows notifications of extensions. */
    public static function inBell(): bool
    {
        return class_exists(Notification::class) && class_exists(Tell::class);
    }

    /** How many badges may stand beside a name. */
    public function beside(): int
    {
        return ! self::besideNames() ? 0 : max(0, min(3, (int) $this->settings->get('forumwright-badges.beside')));
    }

    /**
     * How many people have each badge, by level: without whoever hides it, is suspended or gone. The same for every reader, and
     * kept for five minutes, because counting reads every one of them.
     *
     * @return array<int, array<int, int>> badge => level => people
     */
    public function counts(): array
    {
        return Cache::remember('forumwright-badges.counts', 300, function (): array {
            $out = [];
            foreach (Held::query()->now()->where('hidden', false)->join('users', 'users.id', '=', 'user_id')->whereNull('users.suspended_at')->whereNull('users.anonymized_at')
                ->groupBy('badge_id', 'level')->toBase()->get(['badge_id', 'level', $this->db->raw('count(*) as n')]) as $row) {
                $out[(int) $row->badge_id][(int) $row->level] = (int) $row->n;
            }

            return $out;
        });
    }

    public static function forgetCounts(): void
    {
        Cache::forget('forumwright-badges.counts');
        Cache::forget('forumwright-badges.have');
    }

    /**
     * Somebody's badges: what stands beside their name first, then the newest.
     *
     * @param  bool  $all  also what they hide, for themselves
     * @return Collection<int, Held> each with its badge
     */
    public function of(User $member, bool $all = false): Collection
    {
        return $all ? $this->read($member, true) : $this->shown[$member] ??= $this->read($member, false);
    }

    /** @return Collection<int, Held> */
    private function read(User $member, bool $all): Collection
    {
        $held = Held::query()->now()->where('user_id', $member->id)->when(! $all, fn ($q) => $q->where('hidden', false))->get();
        $badges = $this->known($held->pluck('badge_id')->all());

        return $held->filter(fn (Held $h) => $badges->has($h->badge_id))
            ->each(fn (Held $h) => $h->setRelation('badge', $badges[$h->badge_id]))
            ->sortBy([fn (Held $a, Held $b) => ($a->place ?? 9) <=> ($b->place ?? 9), fn (Held $a, Held $b) => $b->since <=> $a->since, fn (Held $a, Held $b) => $a->badge->position <=> $b->badge->position])->values();
    }

    /** @return LengthAwarePaginator<int, Held> who has it, by number or highest level first, without people this reader muted */
    public function people(Badge $badge, ?User $reader, ?int $level, int $each = 20): LengthAwarePaginator
    {
        $page = max(1, LengthAwarePaginator::resolveCurrentPage());
        $rows = Held::query()->now()->where('badge_id', $badge->id)->where('hidden', false)->when($level !== null, fn ($q) => $q->where('level', $level))
            ->whereHas('user', fn ($q) => $q->active())->whereNotIn('user_id', $this->apart($reader))
            ->with('user:id,handle,display_name,avatar_path')->when($badge->numbered, fn ($q) => $q->orderByRaw('case when '.$this->db->getQueryGrammar()->wrap('number').' is null then 1 else 0 end')->orderBy('number'))->orderByDesc('level')->orderByDesc('since')->orderByDesc('id')
            ->forPage($page, $each)->get();
        $counts = $this->counts()[$badge->id] ?? [];

        return new LengthAwarePaginator($rows, max($rows->count(), $level === null ? array_sum($counts) : ($counts[$level] ?? 0)), $each, $page, ['path' => LengthAwarePaginator::resolveCurrentPath()]);
    }

    /** @return array<string, int>|null a member's own numbers; null while they haven't been counted */
    public function numbers(User $member): ?array
    {
        $row = $this->db->table('forumwright_badges_members')->where('user_id', $member->id)->whereNotNull('counted_at')->first();
        if ($row === null) {
            return null;
        }

        return array_map(intval(...), array_intersect_key((array) $row, array_flip(Rule::columns())))
            + [Rule::Years->value => $member->created_at === null ? 0 : (int) $member->created_at->diffInYears(now(), true)];
    }

    /** Whether this member may have new badges to be shown. A page asks at most once a minute: the scheduled task doesn't give any more often. */
    public function news(User $member): bool
    {
        if ((int) session('forumwright-badges.asked', 0) > now()->getTimestamp() - 60) {
            return false;
        }
        session(['forumwright-badges.asked' => now()->getTimestamp()]);

        return (int) $this->db->table('forumwright_badges_members')->where('user_id', $member->id)->value('news') > 0;
    }

    public function looked(User $member): void
    {
        $this->db->table('forumwright_badges_members')->where('user_id', $member->id)->update(['news' => 0]);
    }

    /** They have just seen this one on a page made for it: no card tells them once more. */
    public function saw(User $member, Held $held): void
    {
        if ($held->seen) {
            return;
        }
        Held::query()->whereKey($held->id)->update(['seen' => true]);
        if (Held::query()->now()->where('user_id', $member->id)->where('seen', false)->doesntExist()) {
            $this->looked($member);
        }
    }

    /** What earned them this, in a sentence: "That was your 10th best answer." */
    public function reached(User $member, Held $held): string
    {
        if ($held->badge->ofCourse()) {
            return ($for = $held->badge->forCourse()) === null ? $held->badge->line : $for.'.';
        }
        $rule = $held->badge->rule;
        $at = $held->badge->steps()[$held->badge->levels ? $held->level : 0] ?? null;
        $has = $rule === null || $held->given_by !== null ? null : ($this->numbers($member)[$rule->value] ?? null);
        if ($has === null || $at === null) {
            return $held->badge->line;
        }

        return $has === $at ? $this->nth($rule, $at) : $this->youHave($rule, $has);
    }

    /** "That was your 10th best answer." Or, where that says nothing: "You’ve been a member for 3 years." */
    public function nth(Rule $rule, int $n): string
    {
        $nth = class_exists(\NumberFormatter::class) && ! in_array($rule, [Rule::Years, Rule::Members], true) ? (new \NumberFormatter(app()->getLocale(), \NumberFormatter::ORDINAL))->format($n) : false;

        return $nth === false ? $this->youHave($rule, $n) : __('badges::messages.nth.'.$rule->value, ['nth' => $nth]);
    }

    public function youHave(Rule $rule, int $n): string
    {
        return trans_choice('badges::messages.have.'.$rule->value, $n, ['n' => number_format($n)]);
    }

    /**
     * How many members would have a badge today, from the numbers that are there already.
     *
     * @param  list<int>  $steps  what each level takes, lowest first
     * @return list<int> for each step: how many reach it
     */
    public function would(Rule $rule, array $steps): array
    {
        $w = $this->db->getQueryGrammar()->wrap(...);
        $q = $rule === Rule::Years ? Counter::people()->toBase() : $this->db->table('forumwright_badges_members');
        foreach ($steps as $i => $n) {
            $rule === Rule::Years ? $q->selectRaw("count(case when {$w('users.created_at')} <= ? then 1 end) as s{$i}", [now()->subYears($n)])
                : $q->selectRaw("count(case when {$w($rule->value)} >= ? then 1 end) as s{$i}", [$n]);
        }

        return array_map(intval(...), array_values((array) $q->first()));
    }

    /** @return array{int, int} how many members have been counted, and how many there are */
    public function counted(): array
    {
        return Cache::remember('forumwright-badges.counted', 20, fn () => [$this->db->table('forumwright_badges_members')->whereNotNull('counted_at')->count(), Counter::people()->count()]);
    }

    /**
     * The three badges, or levels, this member is closest to.
     *
     * @param  array<string, int>  $numbers
     * @param  Collection<int, Held>  $held  by badge
     * @return list<array{badge: Badge, level: int, has: int, of: int, part: float, on: Carbon|null}>
     */
    public function near(User $member, array $numbers, Collection $held): array
    {
        $taken = Held::query()->whereNotNull('taken_at')->where('user_id', $member->id)->pluck('badge_id')->flip();
        $out = [];
        foreach ($this->badges() as $badge) {
            if ($badge->rule === null || $taken->has($badge->id)) {
                continue;
            }
            $has = $numbers[$badge->rule->value] ?? 0;
            foreach ($badge->steps() as $level => $of) {
                if ($of <= $has || $level <= ($held[$badge->id]->level ?? -1)) {
                    continue;
                }
                $on = $badge->rule === Rule::Years ? $member->created_at?->copy()->addYears($of) : null;
                $part = $on === null ? $has / $of : 1 - now()->diffInDays($on, true) / ($of * 365.25);
                if ($part > 0) {
                    $out[] = ['badge' => $badge, 'level' => $level, 'has' => $has, 'of' => $of, 'part' => min(.99, $part), 'on' => $on];
                }
                break;
            }
        }
        usort($out, fn (array $a, array $b) => $b['part'] <=> $a['part']);

        return array_slice($out, 0, 3);
    }

    /**
     * Where somebody is on a badge's line with its three stops, in percent of the line.
     *
     * @return array{0: float, 1: list<float>} how far, and where the stops are
     */
    public static function line(Badge $badge, int $has): array
    {
        $steps = array_values($badge->steps());
        $at = count($steps) === 1 ? [94.] : [6., 50., 94.];
        [$from, $begin] = [0, 0.];
        foreach ($steps as $i => $of) {
            if ($has < $of) {
                return [$begin + ($at[$i] - $begin) * ($has - $from) / max(1, $of - $from), $at];
            }
            [$from, $begin] = [$of, $at[$i]];
        }

        return [100., $at];
    }
}
