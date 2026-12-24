<?php

namespace Forumwright\Badges;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $line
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
 * @property int $position
 * @property string $drawn
 * @property bool $to_check
 */
final class Badge extends Model
{
    public const LEVELS = [1 => 'bronze', 2 => 'silver', 3 => 'gold'];

    protected $table = 'forumwright_badges';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['rule' => Rule::class, 'levels' => 'boolean', 'enabled' => 'boolean', 'to_check' => 'boolean',
            'at1' => 'integer', 'at2' => 'integer', 'at3' => 'integer', 'position' => 'integer'];
    }

    /** @return HasMany<Held, $this> */
    public function held(): HasMany
    {
        return $this->hasMany(Held::class);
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
