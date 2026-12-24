<?php

namespace Forumwright\Badges\Pages;

use Forumwright\Badges\Hands;
use Forumwright\Badges\Held;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TakeController
{
    public function __invoke(Request $request, Hands $hands, string $badge): RedirectResponse
    {
        $data = $request->validate(['member' => ['required', 'integer'], 'why' => ['nullable', 'string', 'max:280']]);
        $held = Held::query()->now()->where('badge_id', (int) $badge)->where('user_id', $data['member'])->firstOrFail();
        $hands->take($held, $data['why'] ?? null, $request->user());

        return redirect()->to($held->badge->url())->with('status', __('badges::messages.taken', ['badge' => $held->badge->name, 'name' => $held->user->display_name]));
    }
}
