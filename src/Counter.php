<?php

namespace Forumwright\Badges;

use Forumwright\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder as Members;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;

/**
 * Counts what members have done, a few hundred of them in one go. Always from the start and never one more than last time, so
 * counting somebody twice does no harm. Each question walks an index that begins with the member.
 */
final class Counter
{
    public function __construct(private readonly ConnectionInterface $db) {}

    /**
     * Who can earn a badge: not the AI helper, nobody who writes from another network, nobody suspended or erased.
     *
     * @return Members<User>
     */
    public static function people(): Members
    {
        return User::query()->active()->people()->whereNull('users.fed_remote_actor_id')->whereNotNull('users.email_verified_at');
    }

    /**
     * @param  list<int>  $ids
     * @param  Carbon|null  $since  only what happened from then on; empty: everything
     * @return array<int, array<string, int>> member => Rule's columns => number
     */
    public function of(array $ids, ?Carbon $since = null): array
    {
        $out = array_fill_keys($ids, array_fill_keys(Rule::columns(), 0));
        $w = fn (string $column): string => $this->db->getQueryGrammar()->wrap($column);
        $add = function (Builder $rows, array $into) use (&$out): void {
            foreach ($rows->get() as $row) {
                foreach ($into as $column => $name) {
                    $out[(int) $row->who][$column] += (int) $row->{$name};
                }
            }
        };
        $table = fn (string $name, string $who, string $when): Builder => $this->db->table($name)->whereIn($who, $ids)
            ->when($since, fn (Builder $q) => $q->where($when, '>=', $since))->groupBy($who);

        $add($table('posts as p', 'p.user_id', 'p.created_at')->whereNull('p.hidden_at')
            ->selectRaw("{$w('p.user_id')} as who, count(*) as n, count(case when {$w('p.kind')} = 'thread' then 1 end) as started"),
            ['posts' => 'n', 'discussions' => 'started']);

        // A best answer is one somebody else asked for.
        $add($table('replies as r', 'r.user_id', 'r.created_at')->whereNull('r.hidden_at')
            ->leftJoin('posts as p', fn ($j) => $j->on('p.id', '=', 'r.post_id')->on('p.solved_reply_id', '=', 'r.id'))
            ->selectRaw("{$w('r.user_id')} as who, count(*) as n, count(case when {$w('p.user_id')} is null or {$w('p.user_id')} <> {$w('r.user_id')} then {$w('p.id')} end) as best"),
            ['posts' => 'n', 'replies' => 'n', 'answers' => 'best']);

        foreach (['post' => 'posts', 'reply' => 'replies'] as $type => $name) {
            $add($table("{$name} as s", 's.user_id', 'x.created_at')->whereNull('s.hidden_at')->whereNotNull('s.reaction_counts')
                ->join('reactions as x', fn ($j) => $j->on('x.subject_id', '=', 's.id')->where('x.subject_type', $type))
                ->whereColumn('x.user_id', '<>', 's.user_id')
                ->selectRaw("{$w('s.user_id')} as who, count(*) as n"), ['reactions' => 'n']);
        }

        $add($table('course_enrollments as e', 'e.user_id', 'e.completed_at')->whereNotNull('e.completed_at')
            ->selectRaw("{$w('e.user_id')} as who, count(*) as n"), ['courses' => 'n']);

        // How big their biggest group is now, whenever it began. A course's own group doesn't count.
        $add($this->db->table('group_members as m')->whereIn('m.user_id', $ids)->where('m.role', 'owner')->where('m.state', 'active')
            ->join('groups as g', 'g.id', '=', 'm.group_id')->whereNull('g.course_id')->groupBy('m.user_id')
            ->selectRaw("{$w('m.user_id')} as who, max({$w('g.members_count')}) as n"), ['group_size' => 'n']);

        return $out;
    }
}
