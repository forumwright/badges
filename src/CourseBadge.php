<?php

namespace Forumwright\Badges;

use Forumwright\Models\Course;
use Forumwright\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The badge a course gives to whoever finishes it. The badge's own row has `enabled` off, always: whatever asks for the team's badges
 * never finds it. Whether the course gives it out is `enabled` here.
 *
 * @property int $id
 * @property int|null $course_id
 * @property int|null $badge_id empty: the team took it away
 * @property int|null $made_by
 * @property bool $enabled
 * @property bool $also_before also for people who had finished before there was a badge
 * @property int|null $earlier looking for people who finished and don't have it: the last enrollment looked at; empty: through
 * @property string|null $said why the team took it away
 * @property-read Badge|null $badge
 * @property-read Course|null $of
 * @property-read User|null $maker
 */
final class CourseBadge extends Model
{
    public $timestamps = false;

    protected $table = 'forumwright_badges_courses';

    protected $guarded = [];

    protected $attributes = ['enabled' => true, 'also_before' => true];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'also_before' => 'boolean', 'earlier' => 'integer'];
    }

    /** @return BelongsTo<Badge, $this> */
    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    /** @return BelongsTo<Course, $this> also a deleted one: its row has the title, until an admin takes it out */
    public function of(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutGlobalScope(Course::DELETED);
    }

    /** @return string|null empty when an admin took the title out, or the course is gone without a trace */
    public function title(): ?string
    {
        return trim((string) $this->of?->title) ?: null;
    }

    /** @return BelongsTo<User, $this> */
    public function maker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'made_by');
    }
}
