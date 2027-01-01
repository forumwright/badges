<?php

namespace Forumwright\Badges;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $line for whoever has it, and for everybody when there's no other
 * @property string $line_others for everybody else
 * @property string $shape
 * @property string $color
 * @property string $picture
 * @property string|null $own_picture
 * @property Rule|null $rule empty: given by hand
 * @property bool $levels
 * @property int|null $at1
 * @property int|null $at2
 * @property int|null $at3
 * @property bool $enabled
 * @property bool $numbered everyone's drawing shows the number of the purchase it came with
 * @property int $position
 * @property string $drawn
 * @property bool $to_check
 * @property-read CourseBadge|null $course
 */
final class Badge extends Model
{
    public const LEVELS = [1 => 'bronze', 2 => 'silver', 3 => 'gold'];

    protected $table = 'forumwright_badges';

    private ?bool $ofCourse = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['rule' => Rule::class, 'levels' => 'boolean', 'numbered' => 'boolean', 'enabled' => 'boolean', 'to_check' => 'boolean',
            'at1' => 'integer', 'at2' => 'integer', 'at3' => 'integer', 'position' => 'integer'];
    }

    /**
     * The team's own. One that a course gives is changed in the course's editor, and turned off or taken away on a page of its own.
     *
     * @param  Builder<self>  $q
     */
    public function scopeTeams(Builder $q): void
    {
        $q->whereDoesntHave('course');
    }

    /** @return HasMany<Held, $this> */
    public function held(): HasMany
    {
        return $this->hasMany(Held::class);
    }

    /** @return HasOne<CourseBadge, $this> the course that gives it, when it's a course's and not the team's */
    public function course(): HasOne
    {
        return $this->hasOne(CourseBadge::class);
    }

    /** Whether a course gives it, so that it's drawn on a book. A list asks for all of them in one go: withExists('course'). */
    public function ofCourse(): bool
    {
        return $this->ofCourse ??= ! $this->enabled && ($this->relationLoaded('course') ? $this->course !== null : (bool) ($this->attributes['course_exists'] ?? $this->course()->exists())); // one that's on is the team's
    }

    /** The level a number is worth: null for none yet, 0 for a badge without levels. */
    public function levelAt(int $number): ?int
    {
        if ($this->at1 === null || $number < $this->at1) {
            return null;
        }

        return match (true) {
            ! $this->levels => 0,
            $this->at3 !== null && $number >= $this->at3 => 3,
            $this->at2 !== null && $number >= $this->at2 => 2,
            default => 1,
        };
    }

    /** "For finishing Bread from scratch": what stands beside the name of a course's badge, so nobody takes it for the team's. */
    public function forCourse(): ?string
    {
        $title = $this->ofCourse() ? $this->course?->title() : null;

        return $title === null ? null : __('badges::messages.course.for', ['course' => $title]);
    }

    /** @param bool $theirs whoever reads it has this badge */
    public function lineFor(bool $theirs): string
    {
        return $theirs || (string) $this->line_others === '' ? $this->line : $this->line_others;
    }

    public function url(): string
    {
        return route('badges.show', rtrim($this->id.'-'.Str::slug($this->name), '-'));
    }

    /** "Problem solver", or "Problem solver, silver". */
    public function title(int $level = 0): string
    {
        return $this->levels && isset(self::LEVELS[$level]) ? __('badges::messages.with_level', ['badge' => $this->name, 'level' => __('badges::messages.level_'.self::LEVELS[$level])]) : $this->name;
    }

    /** @return array<int, int> level => what it takes; [0 => 1] for a badge without levels */
    public function steps(): array
    {
        return array_filter($this->levels ? [1 => $this->at1, 2 => $this->at2, 3 => $this->at3] : [0 => $this->at1], 'is_int');
    }
}
