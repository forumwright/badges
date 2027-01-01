<?php

namespace Forumwright\Badges;

use Forumwright\Courses\Courses;
use Forumwright\Groups\GroupAccess;
use Forumwright\Models\Course;
use Forumwright\Models\CourseEnrollment;
use Forumwright\Models\User;
use Forumwright\Settings\Settings;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/** The badges courses give: who may make one, how far a course's students are, and making, changing and deleting it. */
final class CourseBadges
{
    /** Shapes and pictures that say "team" by themselves. */
    public const TEAMS = ['shield', 'crown', 'key', Drawing::WREATH];

    /** People in one step, when many get it at once. */
    public const STEP = 300;

    public function __construct(private readonly ConnectionInterface $db, private readonly GroupAccess $groups, private readonly Courses $courses, private readonly Settings $settings, private readonly Giver $giver) {}

    /**
     * Whoever runs the course and has the permission. Running it means being its instructor: a moderator of the site may help in every
     * course, but none of them is theirs. And whoever looks after all badges may change these, too.
     */
    public function may(?User $user, Course $course): bool
    {
        if ($user === null || $course->group === null || $course->group->isGoing()) {
            return false;
        }

        return $user->can('badges.manage') || ($user->can('badges.course') && $this->groups->membership($user, $course->group)?->isStaff() === true);
    }

    /** Whether they can work on the course itself: its other tabs, and taking it offline. */
    public function runs(User $user, Course $course): bool
    {
        return $this->courses->canEdit($user, $course);
    }

    /** Pictures of their own: the owner's switch, and the site's permission to upload. */
    public function pictures(User $user): bool
    {
        return (bool) $this->settings->get('forumwright-badges.course-pictures') && $user->can('upload.create');
    }

    /** @return array{shapes: array<string, string>, pictures: array<string, string>} what there is to pick from */
    public static function art(): array
    {
        return array_map(fn (array $all): array => array_diff_key($all, array_flip(self::TEAMS)), array_intersect_key(Drawing::art(), ['shapes' => 1, 'pictures' => 1]));
    }

    /** @return Builder<CourseEnrollment> who has finished it, now or some time ago */
    public function finished(Course $course): Builder
    {
        return CourseEnrollment::query()->where('course_id', $course->id)->whereNotNull('completed_at')->whereIn('user_id', Counter::people()->select('users.id'));
    }

    /** @return array{have: int, month: int, way: int} */
    public function numbers(Course $course, Badge $badge): array
    {
        $month = $this->db->getQueryGrammar()->wrap('since');
        $has = $this->has($badge)->toBase()->selectRaw("count(*) as n, count(case when {$month} >= ? then 1 end) as m", [now()->startOfMonth()])->first();

        return ['have' => (int) $has->n, 'month' => (int) $has->m,
            'way' => CourseEnrollment::query()->where('course_id', $course->id)->whereNull('completed_at')->whereNull('ended_at')->whereIn('user_id', Counter::people()->select('users.id'))->count()];
    }

    /**
     * @param  list<int>  $without  members
     * @return Collection<int, Held> the last three who got it, newest first
     */
    public function last(Badge $badge, array $without = []): Collection
    {
        return $this->has($badge)->whereNotIn('user_id', $without)->with('user:id,handle,display_name,avatar_path')->orderByDesc('since')->orderByDesc('id')->limit(3)->get();
    }

    /** @return Builder<Held> whoever has it and shows it */
    public function has(Badge $badge): Builder
    {
        return Held::query()->now()->where('badge_id', $badge->id)->where('hidden', false)->whereHas('user', fn ($q) => $q->active());
    }

    /**
     * Makes the course's badge, or changes it. Whoever calls this has checked everything in $look.
     *
     * @param  int|null  $was  the badge the course had when the page was opened
     * @param  array{name: string, line: string, shape: string, color: string, picture: string, own_picture: string|null}  $look
     * @param  bool  $earlier  a new one: also for whoever finished before
     * @return Badge|null null when the course has another one by now, or none anymore
     */
    public function save(Course $course, User $by, ?int $was, array $look, bool $earlier): ?Badge
    {
        return $this->db->transaction(function () use ($course, $by, $was, $look, $earlier): ?Badge {
            Course::query()->whereKey($course->id)->lockForUpdate()->value('id'); // one after the other, also when there's no badge yet
            $row = CourseBadge::query()->where('course_id', $course->id)->first() ?? new CourseBadge(['course_id' => $course->id]);
            if ($row->badge_id !== $was) {
                return null;
            }
            if ($was !== null) {
                $badge = Badge::query()->findOrFail($was);
                $badge->forceFill($look)->save();

                return $badge;
            }
            // Off, always: whatever asks for the team's badges never finds it.
            $badge = Badge::query()->create($look + ['levels' => false, 'enabled' => false, 'position' => 1 + (int) Badge::query()->max('position')]);
            $row->forceFill(['badge_id' => $badge->id, 'made_by' => $by->id, 'enabled' => true, 'said' => null, 'also_before' => $earlier, 'earlier' => $earlier ? 0 : null])->save();

            return $badge;
        }, 3);
    }

    /** Off: nobody new gets it, and whoever has it keeps it. On again: whoever finished in between gets it over the next minutes. */
    public function turn(Course $course, bool $on): void
    {
        CourseBadge::query()->where('course_id', $course->id)->whereNotNull('badge_id')->where('enabled', ! $on)->update(['enabled' => $on] + ($on ? ['earlier' => 0] : []));
        Shelf::noteAny();
    }

    // ---- who sees it ------------------------------------------------------------------------------------------------------------

    /**
     * What stands on the course's page: the badge to earn, how far this student is, or that they have it. Off, only whoever has it sees it.
     *
     * @return array{badge: Badge, state: string, percent: int, left: int}|null state: earn, way, soon or got
     */
    public function standing(Course $course, ?User $reader): ?array
    {
        $row = CourseBadge::query()->where('course_id', $course->id)->whereNotNull('badge_id')->with('badge')->first();
        if ($row?->badge === null) {
            return null;
        }
        $has = $reader !== null && Held::query()->now()->where('badge_id', $row->badge_id)->where('user_id', $reader->id)->exists();
        if (! $has && ! $row->enabled) {
            return null;
        }
        $enrollment = $has ? null : $this->courses->enrollment($reader, $course);
        $far = $enrollment?->isActive() ? $this->courses->outline($reader, $course, $enrollment) : ['required' => 0, 'completed' => 0, 'percent' => 0];
        $left = $far['required'] - $far['completed'];
        $state = match (true) {
            $has => 'got',
            $far['required'] === 0 => 'earn', // not a student, or whoever runs it
            $left > 0 => 'way',
            $row->earlier !== null => 'soon', // the scheduled task is on its way through
            default => null, // finished before there was a badge, and its maker didn't want that
        };

        return $state === null ? null : ['badge' => $row->badge, 'state' => $state, 'percent' => $far['percent'], 'left' => $left];
    }

    /** Whether the badge has a page for this reader. Of a course that was never out only whoever runs it sees it, until somebody has it. */
    public function shows(CourseBadge $row, ?User $reader): bool
    {
        $course = $row->of;

        return $course?->isPublished() || Held::query()->now()->where('badge_id', $row->badge_id)->exists()
            || ($course !== null && $course->status !== Course::DELETED && $this->may($reader, $course));
    }

    /** @return array{title: string, url: string|null, by: string|null, color: string, cover: string|null}|null the course it comes from, with an address for whoever may still open it; null when nothing is left of it */
    public function from(CourseBadge $row, ?User $reader): ?array
    {
        $title = $row->title();
        if ($title === null) {
            return null;
        }
        $course = $row->of;
        $open = $course->status !== Course::DELETED && $this->courses->canSee($reader, $course);
        $by = $course->creator ?? $row->maker;

        return ['title' => $title, 'url' => $open ? $course->url() : null, 'by' => $by === null || $by->anonymized_at !== null ? null : $by->display_name, 'color' => (string) $course->color, 'cover' => $open ? $course->coverUrl() : null];
    }

    /**
     * For the list of badges: what courses give that are out, and what this reader has. Theirs come first, then the newest.
     *
     * @param  list<int>  $mine  badges of courses the reader has
     * @param  string  $show  all, mine or not
     * @return LengthAwarePaginator<int, Badge>
     */
    public function listed(array $mine, string $show, int $each = 12): LengthAwarePaginator
    {
        $q = Badge::query()->where('forumwright_badges.enabled', false)->with('course.of');
        $out = fn ($q) => $q->whereHas('course', fn ($c) => $c->where('enabled', true)->whereHas('of', fn ($o) => $o->where('status', Course::PUBLISHED)));
        match ($show) {
            'mine' => $q->whereKey($mine),
            'not' => $q->where($out)->whereKeyNot($mine),
            default => $q->where(fn ($q) => $q->where($out)->orWhereIn('forumwright_badges.id', $mine)),
        };
        if ($mine !== []) {
            $q->orderByRaw('case when '.$this->db->getQueryGrammar()->wrap('forumwright_badges.id').' in ('.implode(',', array_map(intval(...), $mine)).') then 0 else 1 end');
        }

        return $q->orderByDesc('forumwright_badges.id')->paginate($each, pageName: 'courses')->fragment('badges-courses');
    }

    /**
     * These rows are ours until the transaction ends. An update that changes nothing does that on every database; SQLite knows no "for
     * update", and whoever looks first there is turned away when it comes to writing.
     *
     * @param  Builder<CourseBadge>  $rows
     */
    private function hold(Builder $rows): void
    {
        $rows->toBase()->update(['enabled' => $this->db->raw($this->db->getQueryGrammar()->wrap('enabled'))]);
    }

    // ---- giving it --------------------------------------------------------------------------------------------------------------

    /**
     * Somebody has just finished the course. They may do so twice, by unticking a lesson, or in two windows at the same moment: they
     * get it once.
     *
     * @return Badge|null null when there's nothing to give: no badge, one that's off, or they have it already
     */
    public function give(User $user, Course $course): ?Badge
    {
        $theirs = fn () => CourseBadge::query()->where('course_id', $course->id)->where('enabled', true)->whereNotNull('badge_id');
        if ($theirs()->doesntExist() || Counter::people()->whereKey($user->id)->doesntExist()) {
            return null;
        }
        $badge = $this->db->transaction(function () use ($theirs, $user): ?Badge {
            $this->hold($theirs()); // first of all: whatever is read from here on is what the one before left
            $badge = $theirs()->first()?->badge;

            return $badge !== null && $this->giver->course($badge, [$user->id => now()]) !== [] ? $badge : null;
        }, 3);
        $badge === null || Shelf::forgetCounts();

        return $badge;
    }

    /** Whoever finished and doesn't have it. Before there was a badge, only if its maker wanted that. */
    public function missing(CourseBadge $row): int
    {
        return $this->finishers($row)->whereIn('user_id', Counter::people()->select('users.id'))
            ->whereNotIn('user_id', Held::query()->where('badge_id', $row->badge_id)->select('user_id'))->count();
    }

    /** @return Builder<CourseEnrollment> */
    private function finishers(CourseBadge $row): Builder
    {
        return CourseEnrollment::query()->where('course_id', $row->course_id)->whereNotNull('completed_at')
            ->when(! $row->also_before, fn (Builder $q) => $q->where('completed_at', '>=', $row->badge?->created_at));
    }

    /** For the scheduled task: people who finished some time ago get it quietly, a few hundred in one step. It can be stopped anywhere. */
    public function catchUp(float $seconds = 5): void
    {
        $stop = microtime(true) + $seconds;
        while (microtime(true) < $stop && $this->step()) {
            // one step at a time
        }
    }

    /** @return bool whether there may be more to do */
    private function step(): bool
    {
        $waiting = CourseBadge::query()->whereNotNull('earlier')->where('enabled', true)->whereNotNull('badge_id');
        $id = $waiting->clone()->orderBy('id')->value('id');
        if ($id === null) {
            return false;
        }
        $gave = $this->db->transaction(function () use ($waiting, $id): int {
            $this->hold($waiting->clone()->whereKey($id));
            $row = $waiting->clone()->whereKey($id)->first();
            if ($row?->badge === null) {
                return 0; // turned off or deleted just now
            }
            $some = $this->finishers($row)->where('id', '>', $row->earlier)->orderBy('id')->limit(self::STEP)->get(['id', 'user_id', 'completed_at']);
            $row->forceFill(['earlier' => $some->last()?->id])->save(); // empty after the last one: through
            $people = Counter::people()->whereKey($some->pluck('user_id')->all())->pluck('users.id')->flip();

            return count($this->giver->course($row->badge, $some->filter(fn (CourseEnrollment $e) => $people->has($e->user_id))->mapWithKeys(fn (CourseEnrollment $e) => [$e->user_id => $e->completed_at])->all(), before: true));
        }, 3);
        $gave === 0 || Shelf::forgetCounts();

        return true;
    }

    /** It leaves every profile, and the course can get another one. */
    public function delete(Course $course): ?Badge
    {
        $badge = $this->db->transaction(function () use ($course): ?Badge {
            $theirs = CourseBadge::query()->where('course_id', $course->id)->whereNotNull('badge_id');
            $this->hold($theirs->clone());
            $row = $theirs->with('badge')->first();
            $row?->delete();
            $row?->badge?->delete();

            return $row?->badge;
        }, 3);
        if ($badge !== null) {
            $this->gone($badge);
        }

        return $badge;
    }

    /** The team takes it away: from everybody, and with a few words for whoever runs the course. They can make another one. */
    public function takeAway(CourseBadge $row, ?string $why): ?Badge
    {
        $badge = $this->db->transaction(function () use ($row, $why): ?Badge {
            $theirs = CourseBadge::query()->whereKey($row->id)->whereNotNull('badge_id');
            $this->hold($theirs->clone());
            $row = $theirs->with('badge')->first();
            $badge = $row?->badge;
            $badge?->delete();
            $row?->refresh()->forceFill(['badge_id' => null, 'said' => $why, 'enabled' => true, 'earlier' => null])->save();

            return $badge;
        }, 3);
        if ($badge !== null) {
            $this->gone($badge);
        }

        return $badge;
    }

    private function gone(Badge $badge): void
    {
        Files::remove($badge);
        Shelf::noteAny();
        Shelf::forgetCounts();
    }
}
