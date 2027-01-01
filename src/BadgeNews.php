<?php

namespace Forumwright\Badges;

use Forumwright\Models\User;
use Forumwright\Notifications\Line;
use Forumwright\Notifications\Lines;
use Forumwright\Notifications\Told;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The words for notifications about badges, made when somebody looks: for all of them at once, in three questions. */
final class BadgeNews implements Lines
{
    public const KIND = 'forumwright-badges.earned';

    /** Everything somebody earned for what they did before, in one line. Any other `about` is "badge:level". */
    public const BEFORE = 'before';

    public function __construct(private readonly Shelf $shelf) {}

    /**
     * @param  Collection<int, Told>  $told
     * @return array<int, Line> without a line for what was taken back, turned off or deleted
     */
    public function lines(Collection $told, User $reader): array
    {
        $held = Held::query()->now()->where('user_id', $reader->id)->with('giver:id,display_name,anonymized_at')->get()->keyBy('badge_id');
        $badges = $this->shelf->known($held->keys()->all());
        $held = $held->intersectByKeys($badges->all())->each(fn (Held $h) => $h->setRelation('badge', $badges[$h->badge_id]));
        $out = [];
        foreach ($told as $t) {
            if ($t->about === self::BEFORE) {
                $line = $this->before($reader, $held);
            } else {
                [$id, $level] = array_map(intval(...), explode(':', $t->about.':0'));
                $line = ($held[$id]->level ?? -1) >= $level ? $this->one($badges[$id], $level, $held[$id], $t, $reader) : null;
            }
            if ($line !== null) {
                $out[$t->id] = $line;
            }
        }

        return $out;
    }

    /** @param Collection<int, Held> $held by badge */
    private function before(User $reader, Collection $held): ?Line
    {
        $badges = DB::table('forumwright_badges_history')->where('user_id', $reader->id)->where('before', true)->distinct()->pluck('badge_id')->intersect($held->keys())->intersect($this->shelf->badges()->keys()); // a course's has a line of its own
        if ($badges->isEmpty()) {
            return null;
        }
        $first = $this->shelf->badges()->only($badges->all())->first();

        return new Line(text: trans_choice('badges::messages.told_before', $badges->count(), ['count' => $badges->count()]), url: $this->mine($reader), picture: $this->picture($first, $held[$first->id]->level));
    }

    private function one(Badge $badge, int $level, Held $held, Told $t, User $reader): Line
    {
        $step = $badge->steps()[$badge->levels ? $level : 0] ?? null;
        $named = $badge->levels ? __('badges::messages.told_level', ['badge' => $badge->name, 'level' => __('badges::messages.level_'.Badge::LEVELS[max(1, $level)])]) : __('badges::messages.told', ['badge' => $badge->name]);
        $given = $t->by !== null || $badge->rule === null || $step === null;
        if ($badge->ofCourse()) { // always with the course: its sentence alone could sound like the team's
            $for = $badge->course?->title();
            $text = $short = $for === null ? $named : __('badges::messages.course.told', ['badge' => $badge->name, 'course' => $for]);
            $more = [$for === null ? null : $badge->forCourse().'.', $badge->line];
        } elseif ($held->bought && $t->by === null) {
            $text = $short = __('badges::messages.told_bought', ['badge' => $held->title()]);
            $more = [__('badges::messages.mail_bought'), $badge->line];
        } elseif ($given) {
            $short = $t->by !== null ? __('badges::messages.told_given', ['name' => $t->names, 'badge' => $badge->title($level)]) : __('badges::messages.told_team', ['badge' => $badge->title($level)]);
            $text = $held->words === null ? $short : __('badges::messages.told_words', ['told' => $short, 'words' => $held->words]);
            $more = [$t->by !== null ? __('badges::messages.mail_from', ['name' => $t->names]) : __('badges::messages.mail_from_team'), $held->words === null ? $badge->line : '“'.$held->words.'”'];
        } else {
            $short = $named;
            $unit = fn (int $n): string => trans_choice('badges::messages.unit.'.$badge->rule->value, $n);
            $text = __('badges::messages.told_for', ['told' => $named, 'n' => number_format($step), 'unit' => $unit($step)]);
            $next = $badge->levels ? ($badge->steps()[$level + 1] ?? null) : null;
            $more = [$this->shelf->nth($badge->rule, $step), $next === null ? null : Str::ucfirst(__('badges::messages.next_at', ['level' => __('badges::messages.level_'.Badge::LEVELS[$level + 1]), 'n' => number_format($next), 'unit' => $unit($next)]))];
        }

        return new Line(
            text: $text,
            url: $this->mine($reader),
            subject: $short, // never what somebody wrote
            bold: $t->by !== null ? [$t->names, $badge->name] : $badge->name,
            picture: $this->picture($badge, $level),
            wide: Files::mail($badge, $level, true),
            heading: $badge->levels ? __('badges::messages.heading_level', ['badge' => $badge->name, 'level' => __('badges::messages.level_'.Badge::LEVELS[max(1, $level)])]) : $held->title(),
            more: array_values(array_filter($more, fn (?string $s) => $s !== null && $s !== '')),
            button: __('badges::messages.see_yours'),
        );
    }

    /** The PNG shows in emails too. For a badge of the last minute it isn't made yet. */
    private function picture(Badge $badge, int $level): string
    {
        return Files::mail($badge, $level, false) ?? Files::url($badge, $level);
    }

    private function mine(User $reader): string
    {
        return route('badges.of', $reader->handle);
    }
}
