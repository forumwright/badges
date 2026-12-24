<?php

namespace Forumwright\Badges\Pages;

use Forumwright\Badges\Badge;
use Forumwright\Badges\Counter;
use Forumwright\Badges\Hands;
use Forumwright\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Giving a badge by hand, to one person or a few. Every step asks again whether they may. */
final class GiveBadge extends Component
{
    private const MOST = 20;

    /** @var list<int> */
    #[Locked]
    public array $to = [];

    public string $q = '';

    public ?int $badge = null;

    public int $level = 1;

    public bool $more = false;

    public string $words = '';

    /** Where they came from: a discussion, a profile. */
    #[Locked]
    public string $back = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->can('badges.give') ?? false, 404);
    }

    public function mount(?string $member = null, ?int $badge = null, string $back = ''): void
    {
        $this->back = $back;
        if ($member !== null && ($id = Counter::people()->where('handle', strtolower($member))->whereKeyNot(auth()->id())->value('id')) !== null) {
            $this->to = [(int) $id];
        }
        $picked = $badge === null ? null : $this->badges()->get($badge);
        $this->more = $picked?->rule !== null;
        $this->badge = $picked->id ?? $this->badges()->firstWhere('rule', null)?->id;
    }

    /** @return Collection<int, Badge> */
    private function badges(): Collection
    {
        return app(\Forumwright\Badges\Shelf::class)->badges();
    }

    public function add(int $id): void
    {
        if (count($this->to) < self::MOST && ! in_array($id, $this->to, true) && Counter::people()->whereKey($id)->whereKeyNot(auth()->id())->exists()) {
            $this->to[] = $id;
        }
        $this->q = '';
        $this->resetErrorBag('to');
    }

    public function drop(int $id): void
    {
        $this->to = array_values(array_diff($this->to, [$id]));
    }

    public function pick(int $id): void
    {
        $this->badge = $this->badges()->has($id) ? $id : $this->badge;
    }

    public function give(Hands $hands): void
    {
        $this->validate(['words' => ['nullable', 'string', 'max:280']]);
        $badge = $this->badges()->get((int) $this->badge);
        $people = Counter::people()->whereKey($this->to)->whereKeyNot(auth()->id())->get();
        if ($people->isEmpty() || $badge === null) {
            $this->addError($badge === null ? 'badge' : 'to', __('badges::messages.'.($badge === null ? 'give_which' : 'give_whom')));

            return;
        }
        $words = trim((string) preg_replace('/\s+/u', ' ', $this->words));
        $level = $badge->levels ? max(1, min(3, $this->level)) : 0;
        $got = $people->filter(fn (User $u) => $hands->give($badge, $u, $level, $words === '' ? null : $words, auth()->user()));
        if ($got->isEmpty()) {
            $this->addError('to', trans_choice('badges::messages.give_had', $people->count(), ['name' => $people->first()->display_name, 'badge' => $badge->name]));

            return;
        }
        session()->flash('status', trans_choice('badges::messages.given', $got->count(), ['name' => $got->first()->display_name, 'badge' => $badge->name]));
        $this->redirect($this->back !== '' ? $this->back : $badge->url());
    }

    public function render(): View
    {
        $q = trim(ltrim($this->q, '@'));
        $like = addcslashes(mb_substr($q, 0, 30), '%_\\').'%';

        return view('badges::give-form', [
            'people' => $this->to === [] ? collect() : User::query()->whereKey($this->to)->get(['id', 'handle', 'display_name', 'avatar_path'])->sortBy(fn (User $u) => array_search($u->id, $this->to, true)),
            'found' => $q === '' ? collect() : Counter::people()->whereKeyNot([...$this->to, auth()->id()])->where(fn ($w) => $w->where('handle', 'like', strtolower($like))->orWhereLike('display_name', $like))
                ->orderBy('handle')->limit(6)->get(['users.id', 'handle', 'display_name', 'avatar_path']),
            'hand' => $this->badges()->whereNull('rule'), 'earned' => $this->badges()->whereNotNull('rule'), 'picked' => $this->badges()->get((int) $this->badge),
        ]);
    }
}
