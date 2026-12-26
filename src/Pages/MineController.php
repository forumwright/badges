<?php

namespace Forumwright\Badges\Pages;

use Forumwright\Badges\Hands;
use Forumwright\Badges\Held;
use Forumwright\Badges\Shelf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A member's own choices: what stands beside their name, what's hidden, and the moment. */
final class MineController
{
    public function __construct(private readonly Shelf $shelf, private readonly Hands $hands) {}

    public function edit(Request $request): View
    {
        return view('badges::mine', ['held' => $this->shelf->of($request->user(), all: true)->sortBy(fn (Held $h) => $h->badge->position)->values(), 'beside' => $this->shelf->beside(), 'me' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['do' => ['required', 'in:beside,off,hide,show'], 'badge' => ['required', 'integer']]);
        $me = $request->user();
        $held = Held::query()->now()->where('user_id', $me->id)->where('badge_id', $data['badge'])->firstOrFail();
        abort_if($data['do'] === 'beside' && $held->badge->ofCourse(), 404); // a course's never stands beside a name
        $placed = $this->hands->placed($me)->modelKeys();
        match ($data['do']) {
            'beside' => $this->hands->order($me, [$held->id, ...$placed], chosen: true), // the new one first; the others are kept behind it
            'off' => $this->hands->order($me, array_values(array_diff($placed, [$held->id])), chosen: true),
            'hide' => $this->hands->hide($held, true),
            'show' => $this->hands->hide($held, false),
        };

        return $request->input('from') === 'moment' ? back() : redirect()->to(route('badges.mine').'#badge-'.$data['badge']);
    }

    public function moment(Request $request): RedirectResponse
    {
        $this->hands->remember($request->user(), ['moment' => $request->boolean('moment')]);

        return back();
    }

    /** The moment has been shown, or their badges were opened. */
    public function seen(Request $request): JsonResponse
    {
        Held::query()->where('user_id', $request->user()->id)->where('seen', false)->update(['seen' => true]);
        $this->shelf->looked($request->user());

        return response()->json(['ok' => true]);
    }
}
