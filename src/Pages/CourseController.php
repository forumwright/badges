<?php

namespace Forumwright\Badges\Pages;

use Forumwright\Badges\CourseBadge;
use Forumwright\Badges\CourseBadges;
use Forumwright\Badges\Held;
use Forumwright\Badges\Shelf;
use Forumwright\Courses\Courses;
use Forumwright\Models\Course;
use Forumwright\Models\CourseLesson;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The Badge tab in a course's editor. For whoever may not, it answers as if there were nothing here. */
final class CourseController
{
    public function __construct(private readonly CourseBadges $badges, private readonly Courses $courses) {}

    public function edit(Request $request, string $course): View
    {
        $course = $this->course($request, $course);
        $row = CourseBadge::query()->where('course_id', $course->id)->with('badge')->first();
        $badge = $row?->badge;

        return view('badges::course', [
            'course' => $course, 'row' => $row, 'badge' => $badge, 'making' => $request->query->has('make'), 'start' => is_string($request->query('make')) ? $request->query('make') : '',
            'runs' => $this->badges->runs($request->user(), $course), 'manages' => $this->courses->canManage($request->user(), $course),
            'numbers' => $badge === null ? null : $this->badges->numbers($course, $badge), 'last' => $badge === null ? collect() : $this->badges->last($badge),
            'finished' => $badge === null ? $this->badges->finished($course)->count() : 0,
        ]);
    }

    /** Where somebody lands who has just finished a course that has a badge and no certificate. It stays there for them. */
    public function finished(Request $request, string $course, Shelf $shelf): View|RedirectResponse
    {
        $me = $request->user();
        $course = Course::query()->where('slug', $course)->firstOrFail();
        $row = CourseBadge::query()->where('course_id', $course->id)->whereNotNull('badge_id')->with('badge')->first();
        $held = $row === null ? null : Held::query()->now()->where('badge_id', $row->badge_id)->where('user_id', $me->id)->first();
        if ($held === null) {
            return redirect()->to($course->url());
        }
        $shelf->saw($me, $held);
        $without = [$me->id, ...$shelf->apart($me)];

        return view('badges::finished', ['course' => $course, 'badge' => $row->badge, 'me' => $me, 'last' => $this->badges->last($row->badge, $without), 'too' => $this->badges->has($row->badge)->whereNotIn('user_id', $without)->count()]);
    }

    public function update(Request $request, string $course): RedirectResponse
    {
        $course = $this->course($request, $course);
        $said = match ($request->input('do')) {
            'on', 'off' => $this->turn($course, $request->input('do') === 'on'),
            'delete' => $this->delete($course),
            'publish', 'unpublish' => $this->publish($request, $course, $request->input('do') === 'publish'),
            default => abort(422),
        };

        return redirect()->route('badges.course', $course->slug)->with('badges.course', $said);
    }

    private function turn(Course $course, bool $on): string
    {
        $this->badges->turn($course, $on);
        if (! $on) {
            return __('badges::messages.course.is_off');
        }
        $row = CourseBadge::query()->where('course_id', $course->id)->whereNotNull('badge_id')->with('badge')->first();

        return trans_choice('badges::messages.course.is_on', $n = $row === null ? 0 : $this->badges->missing($row), ['count' => number_format($n)]);
    }

    private function delete(Course $course): ?string
    {
        $badge = $this->badges->delete($course);

        return $badge === null ? null : __('badges::messages.course.deleted', ['badge' => $badge->name]);
    }

    /** The same button as on the editor's other pages, with its rule: a course needs a lesson first. */
    private function publish(Request $request, Course $course, bool $on): ?string
    {
        abort_unless($this->badges->runs($request->user(), $course), 404);
        if ($on && CourseLesson::query()->where('course_id', $course->id)->where('status', 'published')->doesntExist()) {
            return __('badges::messages.course.needs_lesson');
        }
        $this->courses->publish($request->user(), $course, $on);

        return null;
    }

    private function course(Request $request, string $slug): Course
    {
        $course = Course::query()->where('slug', $slug)->firstOrFail();
        abort_unless($this->badges->may($request->user(), $course), 404);

        return $course;
    }
}
