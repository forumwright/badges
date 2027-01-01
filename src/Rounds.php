<?php

namespace Forumwright\Badges;

use Closure;
use Forumwright\Settings\Settings;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The scheduled task, once a minute. It looks for members who did something, counts them again and gives what they've earned.
 * Nothing happens while a page is drawn or a post is saved.
 *
 * A round through everyone runs beside it: at once when badges are new, and then once a day, for what leaves no trace to look
 * for (years as a member, an old question that got its answer, an import). It goes in steps, each one transaction that also
 * notes how far it is. So it can be stopped anywhere, even in the middle of a step, and goes on where it was.
 *
 * An old day isn't news. What an import or a command brings in has the day it was written, long before we looked last: it counts,
 * and whoever earns something with it finds one line in the bell and gets no email.
 */
final class Rounds
{
    public const STATE = 'forumwright-badges.state';

    /** Members in one step at most. It's fewer while a step takes long: a slow server, or people who wrote a lot. */
    public const STEP = 300;

    /** New rows looked at in one go. More than that came from an import: then a round through everyone is quicker. */
    private const NEW = 5000;

    /** How long a row may take to appear after its number was given out, in seconds. */
    private const LATE = 600;

    /** Best answers come last in an import, when their people have been counted already. So for this long after it, in seconds, they and the round are quiet. */
    private const CALM = 172800;

    /** @var array{to?: array<string, int>, changed?: int, brought?: int, check?: array{badge: int, after: int}|null, round?: array{after: int, began: int, first: bool}|null, rounded?: int, whole?: bool, many?: bool, step?: int} */
    private array $state = [];

    /** How many badges the step gave: then what pages keep about the counts is out of date. */
    private int $gave = 0;

    /** @var list<int> whoever something was brought in for since the last run */
    private array $brought = [];

    /** @var list<Closure(): mixed> what to note about rows to look at again, once their people are counted */
    private array $write = [];

    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly Settings $settings,
        private readonly Counter $counter,
        private readonly Giver $giver,
    ) {}

    /** @param float $seconds how long it may take; a step that has begun is finished */
    public function run(float $seconds = 8): void
    {
        $badges = Badge::query()->where('enabled', true)->whereNotNull('rule')->orderBy('position')->orderBy('id')->get();
        if ($badges->isEmpty()) {
            return;
        }
        $stop = microtime(true) + $seconds;
        $this->settings->flush();
        $this->state = (array) $this->settings->get(self::STATE, []);

        $this->quick($badges);
        while (microtime(true) < $stop && $this->checkNew($badges)) {
            // one step at a time
        }
        $first = ! ($this->state['whole'] ?? false);
        $steps = $first ? PHP_INT_MAX : max(1, (int) ceil((int) $this->db->table('users')->max('id') / $this->size() / 1200)); // a day has 1,440 minutes
        do {
            $began = microtime(true);
            $more = $steps-- > 0 && $began < $stop && $this->round($badges);
            $took = microtime(true) - $began;
            if ($more && ($took > 1 || $took < .2)) { // kept with the next step
                $this->state['step'] = $took > 1 ? max(10, intdiv($this->size(), 3)) : min(self::STEP, $this->size() * 2);
            }
        } while ($more);
    }

    private function size(): int
    {
        return $this->state['step'] ?? 100;
    }

    /** Whether everyone has been counted once since badges were turned on: until then a page says so instead of showing a zero. */
    public function whole(): bool
    {
        return (bool) (((array) $this->settings->get(self::STATE, []))['whole'] ?? false);
    }

    /** Count everyone again, starting with the next run: badges were off, or many posts came at once. */
    public function again(): void
    {
        $this->state = array_diff_key((array) $this->settings->get(self::STATE, []), ['round' => 1, 'rounded' => 1, 'whole' => 1, 'to' => 1]);
        $this->settings->set(self::STATE, $this->state);
    }

    /** One transaction, with the note how far we are in it: either all of it happened, or none. */
    private function step(Closure $do): void
    {
        $before = $this->state;
        try {
            $this->db->transaction(function () use ($do): void {
                $this->gave = 0; // it may run again
                $do();
                $this->settings->set(self::STATE, $this->state);
            }, 3);
        } catch (\Throwable $e) {
            $this->state = $before;
            $this->settings->flush();
            throw $e;
        }
        if ($this->gave > 0) {
            Shelf::forgetCounts(); // now that everyone can see them
        }
    }

    /**
     * @param  Collection<int, Badge>  $badges
     * @param  list<int>  $ids
     * @param  list<int>  $quiet  who of them did it before, and isn't told by email
     */
    private function count(Collection $badges, array $ids, array $quiet): void
    {
        $joined = $ids === [] ? collect() : Counter::people()->whereKey($ids)->pluck('created_at', 'id');
        if ($joined->isEmpty()) {
            return;
        }
        $since = $this->settings->get('forumwright-badges.since');
        $numbers = $this->counter->of($joined->keys()->map(fn ($id) => (int) $id)->all(), is_string($since) ? Carbon::parse($since) : null);
        $now = now();
        $this->db->table('forumwright_badges_members')->upsert(
            array_map(fn (int $id, array $n) => ['user_id' => $id, ...$n, 'counted_at' => $now], array_keys($numbers), $numbers),
            ['user_id'], [...Rule::columns(), 'counted_at'],
        );
        // Until everyone has been counted once, what's found is from before: also for someone who writes something in those minutes.
        $before = ! ($this->state['whole'] ?? false) || ($this->state['many'] ?? false) ? $numbers : array_intersect_key($numbers, array_flip($quiet));
        $this->gave += $this->giver->check($badges, $this->withYears($before, $joined), before: true);
        $this->gave += $this->giver->check($badges, $this->withYears(array_diff_key($numbers, $before), $joined));
    }

    /**
     * @param  array<int, array<string, int>>  $numbers
     * @param  Collection<int, mixed>  $joined
     * @return array<int, array<string, int>>
     */
    private function withYears(array $numbers, Collection $joined): array
    {
        foreach ($numbers as $id => $n) {
            $numbers[$id][Rule::Years->value] = $joined[$id] === null ? 0 : (int) Carbon::parse($joined[$id])->diffInYears(now(), true);
        }

        return $numbers;
    }

    /**
     * One step of the round through everyone. The first time, whoever was here last comes first.
     *
     * @param  Collection<int, Badge>  $badges
     * @return bool whether there's more to do
     */
    private function round(Collection $badges): bool
    {
        $round = $this->state['round'] ?? null;
        if ($round === null) {
            if (($this->state['rounded'] ?? 0) > now()->getTimestamp() - 86400) {
                return false;
            }
            $round = ['after' => 0, 'began' => now()->getTimestamp(), 'first' => ! ($this->state['whole'] ?? false)];
        }
        $began = Carbon::createFromTimestamp($round['began']);
        $people = fn () => Counter::people()->leftJoin('forumwright_badges_members as m', 'm.user_id', '=', 'users.id')
            ->where(fn ($q) => $q->whereNull('m.counted_at')->orWhere('m.counted_at', '<', $began));
        $ids = $round['first']
            ? $people()->where('users.last_seen_at', '>=', now()->subMonth())->orderByDesc('users.last_seen_at')->limit($this->size())->pluck('users.id')->all()
            : [];
        if ($ids === []) {
            $round['first'] = false;
            $ids = $people()->where('users.id', '>', $round['after'])->orderBy('users.id')->limit($this->size())->pluck('users.id')->all();
            $round['after'] = (int) (end($ids) ?: $round['after']);
        }
        $this->step(function () use ($badges, $ids, $round): void {
            $this->state['round'] = $ids === [] ? null : $round;
            if ($ids === []) {
                $this->state = ['rounded' => $round['began'], 'whole' => true, 'many' => false] + $this->state;

                return;
            }
            // Everybody here has been counted before, but for who was brought in.
            $known = $this->calm() ? [] : $this->db->table('forumwright_badges_members')->whereIn('user_id', $ids)->whereNotNull('counted_at')->pluck('user_id')->all();
            $this->count($badges, array_map(intval(...), $ids), array_diff($ids, $known));
        });

        return $ids !== [];
    }

    /**
     * A badge that's new, or whose rule is: everybody's numbers are there already, so they only have to be looked at.
     *
     * @param  Collection<int, Badge>  $badges
     */
    private function checkNew(Collection $badges): bool
    {
        $badge = $badges->firstWhere('to_check', true);
        if ($badge === null || $badge->at1 === null) {
            return false;
        }
        $after = ($this->state['check']['badge'] ?? 0) === $badge->id ? (int) $this->state['check']['after'] : 0;
        $years = $badge->rule === Rule::Years;
        $some = Counter::people()->where('users.id', '>', $after)->orderBy('users.id')->limit(self::STEP)
            ->join('forumwright_badges_members as m', 'm.user_id', '=', 'users.id')
            ->when($years, fn ($q) => $q->where('users.created_at', '<=', now()->subYears($badge->at1)), fn ($q) => $q->where('m.'.$badge->rule->value, '>=', $badge->at1))
            ->get(['users.id', 'users.created_at', ...($years ? [] : ['m.'.$badge->rule->value.' as number'])]);
        $this->step(function () use ($badge, $some, $years): void {
            if ($some->isEmpty()) {
                $this->state['check'] = null;
                Badge::query()->whereKey($badge->id)->update(['to_check' => false]);

                return;
            }
            $this->state['check'] = ['badge' => $badge->id, 'after' => (int) $some->last()->id];
            $numbers = $some->mapWithKeys(fn ($u) => [(int) $u->id => $years ? [] : [$badge->rule->value => (int) $u->getAttribute('number')]])->all();
            $this->gave += $this->giver->check(collect([$badge]), $years ? $this->withYears($numbers, $some->pluck('created_at', 'id')) : $numbers, before: true);
        });
        if ($some->isEmpty()) {
            $badge->to_check = false;
        }

        return true;
    }

    /**
     * Whoever did something since the last run. What was looked at is only written down with the last of them: stopped before
     * that, the next run finds the same people again.
     *
     * @param  Collection<int, Badge>  $badges
     */
    private function quick(Collection $badges): void
    {
        $was = $this->state;
        $this->write = [];
        $some = array_chunk($this->changed(), $this->size());
        $is = $this->state;
        $last = array_pop($some) ?? [];
        $this->state = $was;
        foreach ($some as $ids) {
            $this->step(fn () => $this->count($badges, $ids, $this->brought));
        }
        $this->step(function () use ($badges, $last, $is): void {
            $this->count($badges, $last, $this->brought);
            foreach ($this->write as $do) {
                $do();
            }
            $this->state = $is;
        });
    }

    // ---- who did something ----------------------------------------------------------------------------------------------

    /** @return list<int> members to count again */
    private function changed(): array
    {
        $who = $this->brought = [];
        foreach (['posts', 'replies', 'reactions', 'group_members'] as $source) {
            array_push($who, ...$this->newRows($source));
        }
        $since = Carbon::createFromTimestamp(($this->state['changed'] ?? now()->getTimestamp()) - 120);
        $this->state['changed'] = now()->getTimestamp();
        // These change a row that was there already. An old question that gets its best answer today waits for the daily round.
        $best = $this->db->table('posts as p')->join('replies as r', 'r.id', '=', 'p.solved_reply_id')
            ->where('p.created_at', '>=', now()->subDays(30))->where('p.updated_at', '>=', $since)->limit(self::NEW)->pluck('r.user_id')->all();
        array_push($who, ...$best);
        array_push($this->brought, ...($this->calm() ? array_filter($best) : []));
        array_push($who, ...$this->db->table('course_enrollments')->where('completed_at', '>=', $since)->limit(self::NEW)->pluck('user_id')->all());

        return array_values(array_unique(array_map(intval(...), array_filter($who))));
    }

    /** @return list<int|null> */
    private function newRows(string $source): array
    {
        $to = $this->state['to'][$source] ?? null;
        if ($to === null) { // from here on; what was there before is for the first round
            $this->state['to'][$source] = (int) $this->db->table($source)->max('id');

            return [];
        }
        $rows = $this->rows($source)->where('t.id', '>', $to)->orderBy('t.id')->limit(self::NEW)->get();
        $this->noteOld($rows);
        if ($rows->count() === self::NEW) {
            $this->state['to'][$source] = (int) $this->db->table($source)->max('id');
            unset($this->state['rounded']);
            $this->state['many'] = true; // and quietly

            return [];
        }
        // Numbers are handed out before a row can be seen, and not every row is seen in that order: remember the ones that are missing.
        $again = [];
        foreach ($rows as $row) {
            for ($id = max($to + 1, (int) $row->id - 1000); $id < $row->id; $id++) {
                $again[$id] = ['source' => $source, 'row_id' => $id, 'waiting' => false, 'at' => now()];
            }
            if ($row->held ?? false) {
                $again[(int) $row->id] = ['source' => $source, 'row_id' => (int) $row->id, 'waiting' => true, 'at' => now()];
            }
            $to = (int) $row->id;
        }
        $this->state['to'][$source] = $to;

        return [...$rows->pluck('who')->all(), ...$this->lookAgain($source, $again)];
    }

    /**
     * A row that's new and has a day from long before the last run was brought in. One that waited for a moderator got a new day with their yes.
     *
     * @param  Collection<int, \stdClass>  $rows
     */
    private function noteOld(Collection $rows): void
    {
        $last = now()->setTimestamp(($this->state['changed'] ?? now()->getTimestamp()) - self::LATE)->toDateTimeString();
        foreach ($rows as $row) {
            if ($row->who !== null && ! ($row->held ?? false) && $row->day !== null && $row->day < $last) {
                $this->brought[] = (int) $row->who;
                $this->state['brought'] = now()->getTimestamp();
            }
        }
    }

    private function calm(): bool
    {
        return ($this->state['brought'] ?? 0) > now()->getTimestamp() - self::CALM;
    }

    /**
     * @param  array<int, array<string, mixed>>  $new
     * @return list<int|null>
     */
    private function lookAgain(string $source, array $new): array
    {
        $list = fn (): Builder => $this->db->table('forumwright_badges_again')->where('source', $source);
        $old = $list()->orderByDesc('id')->limit(2000)->pluck('waiting', 'row_id');
        $found = $old->isEmpty() ? collect() : $this->rows($source)->whereIn('t.id', $old->keys()->all())->get();
        $this->noteOld($found);
        $still = $found->filter(fn ($row) => $row->held ?? false);
        foreach ($still as $row) { // a gap that turned out to wait for approval
            $new[(int) $row->id] ??= ['source' => $source, 'row_id' => (int) $row->id, 'waiting' => true, 'at' => now()];
        }
        $done = $old->keys()->diff($still->pluck('id'))->filter(fn ($id) => $old[$id] || $found->contains('id', $id))->values()->all();
        if ($old->isNotEmpty()) {
            $this->write[] = fn () => $list()->where(fn ($q) => $q->whereIn('row_id', $done)
                ->orWhere(fn ($q) => $q->where('waiting', false)->where('at', '<', now()->subSeconds(self::LATE))))->delete();
        }
        foreach (array_chunk(array_values($new), 500) as $some) {
            $this->write[] = fn () => $this->db->table('forumwright_badges_again')->upsert($some, ['source', 'row_id'], ['waiting']);
        }

        return $found->diffKeys($still)->pluck('who')->all();
    }

    /** Each row's number and day, and whose badge it may count for: who wrote it, whose post got the reaction, who runs the group. */
    private function rows(string $source): Builder
    {
        $q = $this->db->table($source.' as t');
        $w = $this->db->getQueryGrammar()->wrap(...);

        return match ($source) {
            'posts', 'replies' => $q->select(['t.id', 't.user_id as who', 't.held_at as held', 't.created_at as day']),
            'reactions' => $q->leftJoin('posts as p', fn ($j) => $j->on('p.id', '=', 't.subject_id')->where('t.subject_type', 'post'))
                ->leftJoin('replies as r', fn ($j) => $j->on('r.id', '=', 't.subject_id')->where('t.subject_type', 'reply'))
                ->selectRaw("{$w('t.id')}, {$w('t.created_at')} as day, coalesce({$w('p.user_id')}, {$w('r.user_id')}) as who"),
            default => $q->leftJoin('group_members as o', fn ($j) => $j->on('o.group_id', '=', 't.group_id')->where('o.role', 'owner'))->select(['t.id', 't.created_at as day', 'o.user_id as who']),
        };
    }
}
