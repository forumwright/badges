<?php

namespace Forumwright\Badges;

use Forumwright\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A badge somebody has, or had: taken back, the row stays, so the rule doesn't give it again.
 *
 * @property int $id
 * @property int $badge_id
 * @property int $user_id
 * @property int $level
 * @property Carbon $since
 * @property int|null $given_by
 * @property string|null $words
 * @property bool $hidden
 * @property int|null $place
 * @property bool $seen
 * @property Carbon|null $taken_at
 */
final class Held extends Model
{
    public $timestamps = false;

    protected $table = 'forumwright_badges_held';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['level' => 'integer', 'place' => 'integer', 'hidden' => 'boolean', 'seen' => 'boolean', 'since' => 'datetime', 'taken_at' => 'datetime'];
    }

    /** @return BelongsTo<Badge, $this> */
    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'given_by');
    }

    /** @param Builder<self> $q */
    public function scopeNow(Builder $q): void
    {
        $q->whereNull('taken_at');
    }
}
