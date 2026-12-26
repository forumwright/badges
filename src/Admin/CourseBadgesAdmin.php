<?php

namespace Forumwright\Badges\Admin;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Forumwright\Admin\Hero;
use Forumwright\Admin\Pages\Roles;
use Forumwright\Badges\Badge;
use Forumwright\Badges\CourseBadge;
use Forumwright\Badges\CourseBadges;
use Forumwright\Badges\Drawing;
use Forumwright\Badges\Files;
use Forumwright\Badges\Held;
use Forumwright\Badges\Shelf;
use Forumwright\Badges\TakenNames;
use Forumwright\Models\Course;
use Forumwright\Models\Role;
use Forumwright\Models\User;
use Forumwright\Settings\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** The badges courses give: who may make one, all of them, and the owner's last word. */
final class CourseBadgesAdmin extends Page
{
    use Places, WithPagination;

    private const ICON = 'book';

    private const EACH = 25;

    protected string $view = 'badges::admin.courses';

    protected static ?string $navigationLabel = 'Course badges';

    protected static ?string $title = 'Course badges';

    protected static ?string $slug = 'badges/courses';

    protected static ?int $navigationSort = 67;

    /** A badge or a course. */
    #[Url(except: '')]
    public string $find = '';

    /** The one they're asked about. */
    public ?int $away = null;

    public string $why = '';

    public static function shouldRegisterNavigation(): bool
    {
        return self::hasRow();
    }

    public function updatedFind(): void
    {
        $this->resetPage();
    }

    public function pictures(Settings $settings): void
    {
        $on = ! $settings->get('forumwright-badges.course-pictures');
        $settings->set('forumwright-badges.course-pictures', $on);
        Notification::make()->title($on ? 'They can bring pictures of their own.' : 'From now on they pick from ours. Pictures that are there stay.')->success()->send();
    }

    public function turn(int $id, CourseBadges $badges): void
    {
        $row = $this->row($id);
        if ($row->of === null) {
            return;
        }
        $badges->turn($row->of, ! $row->enabled);
        Notification::make()->title($row->enabled ? "{$row->badge->name} is off. Whoever has it keeps it." : "{$row->badge->name} is on. Whoever finished in the meantime gets it within a few minutes.")->success()->send();
    }

    public function ask(int $id): void
    {
        [$this->away, $this->why] = [$this->row($id)->id, ''];
    }

    public function keep(): void
    {
        $this->away = null;
    }

    public function takeAway(CourseBadges $badges): void
    {
        $this->validate(['why' => ['nullable', 'string', 'max:280']], ['why.max' => 'That’s too long: 280 letters fit.']);
        $badge = $this->away === null ? null : $badges->takeAway($this->row($this->away), TakenNames::clean($this->why));
        $this->away = null;
        $badge === null || Notification::make()->title("{$badge->name} is gone.")->body('The course has no badge anymore. Whoever runs it can make another one.')->success()->send();
    }

    private function row(int $id): CourseBadge
    {
        return CourseBadge::query()->whereNotNull('badge_id')->with(['badge', 'of'])->findOrFail($id);
    }

    // ---- what the page shows ----------------------------------------------------------------------------------------------------

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $rows = $this->rows();
        $away = $this->away === null ? null : CourseBadge::query()->whereNotNull('badge_id')->with(['badge', 'of.creator', 'maker'])->find($this->away);

        return ['hero' => $this->overview(), 'rows' => $rows, 'all' => CourseBadge::query()->whereNotNull('badge_id')->count(), 'each' => self::EACH, 'counts' => $counts = app(Shelf::class)->counts(), 'roles' => $roles = $this->roles(), 'alone' => $this->alone($roles),
            'toRoles' => class_exists(Roles::class) && Roles::canAccess() ? Roles::getUrl() : null, 'own' => (bool) app(Settings::class)->get('forumwright-badges.course-pictures'), 'pictures' => count(CourseBadges::art()['pictures']), 'art' => Drawing::art(),
            'asked' => $away === null ? null : ['row' => $away, 'by' => self::by($away), 'people' => array_sum($counts[$away->badge_id] ?? [])], 'apart' => $this->apart()];
    }

    /** @return LengthAwarePaginator<int, CourseBadge> */
    private function rows(): LengthAwarePaginator
    {
        $like = addcslashes(mb_substr(trim($this->find), 0, 40), '%_\\').'%';

        return CourseBadge::query()->whereNotNull('badge_id')->with(['badge', 'of.creator', 'maker'])
            ->when(trim($this->find) !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereHas('badge', fn ($b) => $b->whereLike('name', $like))->orWhereHas('of', fn ($c) => $c->whereLike('title', $like)->orWhereLike('title', '% '.$like))))
            ->orderByDesc('badge_id')->paginate(self::EACH);
    }

    /** Who teaches the course; when that's gone, who made the badge. */
    public static function by(CourseBadge $row): ?string
    {
        $by = $row->of?->creator ?? $row->maker;

        return $by === null || $by->anonymized_at !== null ? null : $by->display_name;
    }

    /** @return Collection<int, Role> the roles that may make one, the highest first */
    private function roles(): Collection
    {
        $may = DB::table('role_permissions')->whereIn('permission', ['badges.course', 'badges.manage'])->where('scope', '')->where('effect', 'allow')->select('role_id');

        return Role::query()->where(fn (Builder $q) => $q->where('grants_all', true)->orWhereIn('id', $may))->orderBy('position')->get();
    }

    /**
     * A new permission begins with nobody: until the owner says who else may, it says so here.
     *
     * @param  Collection<int, Role>  $roles
     */
    private function alone(Collection $roles): ?string
    {
        if ($roles->contains(fn (Role $r) => ! $r->grants_all)) {
            return null;
        }
        $owners = DB::table('role_user')->whereIn('role_id', $roles->modelKeys())->distinct()->pluck('user_id');

        return $owners->count() === 1 && (int) $owners[0] === auth()->id() ? 'Only you can make one so far. Choose who else may.' : 'Only owners can make one so far. Choose who else may.';
    }

    private function overview(): Hero
    {
        $badges = CourseBadge::query()->whereNotNull('badge_id');
        $n = $badges->clone()->count();
        if ($n === 0) {
            return $this->hero('No course has a badge yet', 'Whoever runs a course can make one for it, once you’ve said who may.', ['off', 'Nothing yet']);
        }
        $ids = $badges->clone()->select('badge_id');

        return $this->hero(trans_choice('{1} One course has a badge|[2,*] :count courses have a badge', $n, ['count' => number_format($n)]), 'Whoever runs a course can make one for it. The last word is yours.', null, [
            ['v' => Hero::short(array_sum(array_map(array_sum(...), array_intersect_key(app(Shelf::class)->counts(), $badges->clone()->pluck('badge_id', 'badge_id')->all())))), 't' => 'earned'],
            ['v' => Hero::short(DB::table('forumwright_badges_held')->whereNull('taken_at')->whereIn('badge_id', $ids)->where('since', '>=', now()->subWeek())->count()), 't' => 'this week', 'c' => 'ok'],
            ['v' => $badges->clone()->where('enabled', false)->count(), 't' => 'turned off', 'c' => 'off'],
        ]);
    }

    /** @return array{yours: string, theirs: string, small: string, name: string, me: User, holder: User|null, badge: string|null} what tells one from the other, with badges and people from here where there are some */
    private function apart(): array
    {
        $held = Held::query()->now()->where('hidden', false)->whereIn('badge_id', CourseBadge::query()->whereNotNull('badge_id')->select('badge_id'))->whereHas('user', fn ($q) => $q->active()->whereKeyNot(auth()->id()))->with(['user', 'badge'])->orderByDesc('id')->first();
        $ours = Badge::query()->where('enabled', true)->orderByRaw('case when '.DB::getQueryGrammar()->wrap('rule').' is null then 0 else 1 end')->orderBy('position')->first();
        $data = fn (string $svg): string => 'data:image/svg+xml;base64,'.base64_encode($svg);

        return [
            'yours' => $ours === null ? $data(Drawing::svg('flower', Drawing::COLORS['plum'], 'bouquet')) : Files::url($ours, 3),
            'small' => $ours === null ? $data(Drawing::svg('flower', Drawing::COLORS['plum'], 'bouquet', small: true)) : Files::url($ours, 3, small: true),
            'theirs' => $held === null ? $data(Drawing::svg('sun', Drawing::COLORS['amber'], 'trophy', course: true)) : Files::url($held->badge),
            'name' => Role::query()->where('key', 'moderator')->value('name') ?? 'Team', 'me' => auth()->user(), 'holder' => $held?->user, 'badge' => $held?->badge->name,
        ];
    }

    /** Whether the course's pages can still be opened: a deleted one only has its title left. */
    public static function there(CourseBadge $row): bool
    {
        return $row->of !== null && $row->of->status !== Course::DELETED;
    }
}
