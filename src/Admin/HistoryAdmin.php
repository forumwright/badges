<?php

namespace Forumwright\Badges\Admin;

use Filament\Pages\Page;
use Forumwright\Admin\Hero;
use Forumwright\Badges\Badge;
use Forumwright\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** Every badge that was earned, given or taken back. */
final class HistoryAdmin extends Page
{
    use Places, WithPagination;

    private const ICON = 'history';

    protected string $view = 'badges::admin.history';

    protected static ?string $navigationLabel = 'Badge history';

    protected static ?string $title = 'Badge history';

    protected static ?string $slug = 'badges/history';

    protected static ?int $navigationSort = 68;

    /** A member or a badge. */
    #[Url(except: '')]
    public string $who = '';

    public static function shouldRegisterNavigation(): bool
    {
        return self::hasRow();
    }

    public function updatedWho(): void
    {
        $this->resetPage();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['lines' => $this->lines(), 'any' => Badge::query()->exists(), 'hero' => $this->overview()];
    }

    private function overview(): Hero
    {
        $last = DB::table('forumwright_badges_history')->orderByDesc('id')->first(['created_at']);
        if ($last === null) {
            return $this->hero('Nothing has happened yet', 'Every badge somebody earns, is given or loses will be listed here.', ['off', 'Empty']);
        }
        $week = fn (string $what, string $words): array => ['v' => Hero::short(Hero::count('forumwright-badges-week-'.$what,
            DB::table('forumwright_badges_history')->where('created_at', '>=', now()->subWeek())->where('what', $what))), 't' => $words];

        return $this->hero('Who got which badge, and why', 'The last change was '.Carbon::parse($last->created_at)->diffForHumans().'. The numbers are from the last seven days.', null,
            [$week('earned', 'earned'), $week('given', 'given by hand'), $week('taken', 'taken back')]);
    }

    /** @return LengthAwarePaginator<int, \stdClass> */
    private function lines(): LengthAwarePaginator
    {
        $like = addcslashes(mb_substr(trim(ltrim($this->who, '@')), 0, 40), '%_\\').'%';
        $lines = DB::table('forumwright_badges_history as h')->when(trim($this->who) !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->whereIn('h.user_id', User::query()->where('handle', 'like', strtolower($like))->orWhereLike('display_name', $like)->limit(200)->pluck('id'))
            ->orWhereIn('h.badge_id', Badge::query()->whereLike('name', $like)->pluck('id'))))->orderByDesc('h.id')->paginate(30);
        $people = User::query()->whereKey($lines->pluck('user_id')->merge($lines->pluck('by_id'))->filter()->unique()->all())->get(['id', 'handle', 'display_name', 'avatar_path', 'anonymized_at'])->keyBy('id');
        $badges = Badge::query()->whereKey($lines->pluck('badge_id')->unique()->all())->with('course.of')->get()->keyBy('id');

        return $lines->through(function (\stdClass $l) use ($people, $badges): \stdClass {
            $l->badge = $badges[$l->badge_id];
            $l->member = $people[$l->user_id] ?? null;
            $by = $people[$l->by_id] ?? null;
            $l->by = $by === null || $by->anonymized_at !== null ? 'somebody who’s gone' : $by->display_name;

            return $l;
        });
    }
}
