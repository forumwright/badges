<?php

namespace Forumwright\Badges\Pages;

use Forumwright\Badges\Badge;
use Forumwright\Badges\Held;
use Forumwright\Badges\Rule;
use Forumwright\Badges\Shelf;
use Forumwright\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Pages anyone may read, unless the owner keeps them for members. */
final class BadgesController
{
    public function __construct(private readonly Shelf $shelf) {}

    public function index(Request $request): View|RedirectResponse
    {
        $me = $request->user();
        if (! $this->shelf->open($me)) {
            return redirect()->guest(route('login'));
        }
        $held = $me === null ? collect() : $this->shelf->of($me, all: true)->keyBy('badge_id');
        $numbers = $me === null ? null : $this->shelf->numbers($me);
        $show = in_array($request->query('show'), ['mine', 'not'], true) && $held->isNotEmpty() ? $request->query('show') : 'all';

        return view('badges::index', [
            'badges' => $this->shelf->badges()->filter(fn (Badge $b) => $show === 'all' || $held->has($b->id) === ($show === 'mine')),
            'all' => $this->shelf->badges()->count(), 'show' => $show, 'held' => $held, 'counts' => $this->shelf->counts(),
            'counting' => $me !== null && $numbers === null && $this->shelf->badges()->contains(fn (Badge $b) => $b->rule !== null),
            'near' => $numbers === null ? [] : $this->shelf->near($me, $numbers, $held), 'me' => $me,
        ]);
    }

    public function show(Request $request, string $badge): View|RedirectResponse
    {
        $me = $request->user();
        if (! $this->shelf->open($me)) {
            return redirect()->guest(route('login'));
        }
        $badge = $this->shelf->badges()->get((int) $badge) ?? abort(404);
        $counts = $this->shelf->counts()[$badge->id] ?? [];
        $level = array_search($request->query('level'), Badge::LEVELS, true) ?: null;
        $numbers = $me === null || $badge->rule === null ? null : $this->shelf->numbers($me);
        $has = $numbers[$badge->rule?->value] ?? null;
        $people = $this->shelf->people($badge, $me, $badge->levels ? $level : null);
        $gives = $me?->can('badges.give') ?? false;
        $take = $gives && $request->query('take') !== null ? Held::query()->now()->where('badge_id', $badge->id)->where('user_id', (int) $request->query('take'))->with('user')->first() : null;

        return view('badges::show', [
            'badge' => $badge, 'counts' => $counts, 'total' => array_sum($counts), 'level' => $level, 'people' => $people->appends($request->only('level')),
            'has' => $has, 'line' => $has === null ? null : Shelf::line($badge, $has), 'mine' => $me === null ? null : $this->shelf->of($me, all: true)->firstWhere('badge_id', $badge->id),
            'next' => $has === null ? null : collect($badge->steps())->filter(fn (int $of, int $l) => $of > $has)->take(1),
            'by_date' => $badge->rule === Rule::Years ? $me?->created_at : null, 'me' => $me, 'gives' => $gives, 'take' => $take,
        ]);
    }

    /** The little card beside a name: loaded when somebody points at it. */
    public function card(Request $request, int $member): Response
    {
        $me = $request->user();
        $user = $this->shelf->open($me) ? User::query()->active()->find($member) : null;
        $held = $user !== null && $this->shelf->shows($user, $me) ? $this->shelf->placed([$user->id])->take($this->shelf->beside()) : collect();
        abort_if($held->isEmpty(), 404);

        return response()->view('badges::card', ['held' => $held, 'counts' => $this->shelf->counts()])->header('Cache-Control', 'private, max-age=60')->header('X-Robots-Tag', 'noindex');
    }

    /** One member's badges, with the words they were given with. */
    public function of(Request $request, string $handle): View|RedirectResponse
    {
        if (! $this->shelf->open($request->user())) {
            return redirect()->guest(route('login'));
        }
        $member = User::query()->active()->where('handle', strtolower($handle))->firstOrFail();
        $held = $this->shelf->shows($member, $request->user()) ? $this->shelf->of($member) : new Collection;

        return view('badges::of', ['member' => $member, 'held' => $held->load('giver:id,handle,display_name,anonymized_at'), 'self' => $request->user()?->is($member) ?? false]);
    }
}
