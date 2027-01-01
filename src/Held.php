<?php

namespace Forumwright\Badges;

use Forumwright\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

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
 * @property bool $bought it came with a purchase
 * @property int|null $number that purchase's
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
        return ['number' => 'integer', 'bought' => 'boolean', 'level' => 'integer', 'place' => 'integer', 'hidden' => 'boolean', 'seen' => 'boolean', 'since' => 'datetime', 'taken_at' => 'datetime'];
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

    /**
     * Whether the tables are this version's. After an update with Composer they aren't yet: Forumwright 0.1.2 brings an extension's tables
     * up to date only from its admin. Until then everything goes on without what's new in them.
     */
    public static function ready(): bool
    {
        return Schema::hasColumn('forumwright_badges_held', 'number');
    }

    /** The number their drawing shows, if the badge shows any. */
    public function shown(): ?int
    {
        return $this->badge->numbered ? $this->number : null;
    }

    /** "Founder No. 17", "Problem solver, silver" or "First words". */
    public function title(): string
    {
        $title = $this->badge->title($this->level);

        return $this->shown() === null ? $title : __('badges::messages.with_number', ['badge' => $title, 'number' => $this->number]);
    }

    /** @param Builder<self> $q */
    public function scopeNow(Builder $q): void
    {
        $q->whereNull('taken_at');
    }
}
