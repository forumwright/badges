<?php

namespace Forumwright\Badges\Pages;

use Forumwright\Badges\Badge;
use Forumwright\Badges\Counter;
use Forumwright\Badges\Hands;
use Forumwright\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as Members;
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
        if ($member !== null && ! $this->addHandle($member)) {
            $this->q = '@'.mb_substr($member, 0, 60); // it says below why not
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

    /** @return Members<User> who can be picked. Whoever makes the badges may give themselves one, too. */
    private function people(): Members
    {
        return Counter::people()->when(! $this->mayTakeOne(), fn (Members $q) => $q->whereKeyNot(auth()->id()));
    }

    private function mayTakeOne(): bool
    {
        return auth()->user()?->can('badges.manage') ?? false;
    }

    public function updatedQ(): void
    {
        $this->resetErrorBag('to');
    }

    public function add(int $id): void
    {
        $this->resetErrorBag('to');
        if (! in_array($id, $this->to, true) && $this->people()->whereKey($id)->exists()) {
            if (count($this->to) >= self::MOST) {
                $this->addError('to', __('badges::messages.give_most'));

                return;
            }
            $this->to[] = $id;
            $this->q = '';
        }
    }

    /** Enter, without having gone through the list: the first one it has for what's typed. */
    public function take(): void
    {
        if ($this->typed() !== '' && ($first = $this->found()->first()) !== null) {
            $this->add($first->id);
        }
    }

    /** A whole handle, with or without its @, capitals or not. */
    private function addHandle(string $typed): bool
    {
        $id = $this->people()->where('handle', mb_strtolower(ltrim(trim($typed), '@')))->value('users.id');
        if ($id === null) {
            return false;
        }
        in_array((int) $id, $this->to, true) || $this->add((int) $id);
        $this->q = '';

        return in_array((int) $id, $this->to, true);
    }

    private function typed(): string
    {
        return mb_substr(trim(ltrim(trim($this->q), '@')), 0, 60);
    }

    /**
     * Whoever fits what's typed, their handle first. With nothing typed, whoever was here last.
     *
     * @return Collection<int, User>
     */
    private function found(): Collection
    {
        $q = $this->typed();
        $some = $this->people()->whereKeyNot($this->to)->limit(8)->select(['users.id', 'handle', 'display_name', 'avatar_path']);
        if ($q === '') {
            $some->whereKeyNot(auth()->id());
            $seen = $some->clone()->whereNotNull('last_seen_at')->orderByDesc('last_seen_at')->get();

            return $seen->isEmpty() ? $some->orderBy('handle')->get() : $seen;
        }
        $like = addcslashes($q, '%_\\').'%';
        $handle = $this->wrapped('handle');

        return $some->where(fn ($w) => $w->where('handle', 'like', mb_strtolower($like))->orWhereLike('display_name', $like)->orWhereLike('display_name', '% '.$like))
            ->orderByRaw("case when {$handle} = ? then 0 else 1 end", [mb_strtolower($q)])->orderBy('handle')->get();
    }

    private function wrapped(string $column): string
    {
        return User::query()->getQuery()->getGrammar()->wrap($column);
    }

    /** Why somebody isn't in the list: it never just stays empty. */
    private function why(): ?string
    {
        $q = $this->typed();
        if ($q === '') {
            return null;
        }
        $me = auth()->user();
        $begins = fn (string $of): bool => str_starts_with(mb_strtolower($of), mb_strtolower($q));
        if (! $this->mayTakeOne() && ($begins($me->handle) || $begins($me->display_name))) {
            return __('badges::messages.give_self');
        }
        $who = User::query()->whereNull('anonymized_at')->where(fn ($w) => $w->where('handle', mb_strtolower($q))->orWhereLike('display_name', addcslashes($q, '%_\\')))
            ->orderByRaw('case when '.$this->wrapped('handle').' = ? then 0 else 1 end', [mb_strtolower($q)])->first();

        return __('badges::messages.'.match (true) {
            $who === null => 'give_nobody',
            in_array($who->id, $this->to, true) => 'give_in',
            $who->suspended_at !== null => 'give_suspended',
            ! $who->isFromHere() => 'give_away',
            User::query()->people()->whereKey($who->id)->doesntExist() => 'give_helper',
            $who->email_verified_at === null => 'give_email',
            default => 'give_nobody',
        }, ['name' => $who->display_name ?? $q]);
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
        if ($this->typed() !== '' && ! $this->addHandle($this->q)) { // what's typed stays, and nobody is left out without a word
            $this->getErrorBag()->has('to') || $this->addError('to', $this->found()->isEmpty() ? (string) $this->why() : __('badges::messages.give_from_list'));

            return;
        }
        $badge = $this->badges()->get((int) $this->badge);
        $people = $this->people()->whereKey($this->to)->get();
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
        $got->contains(auth()->user()) && session()->forget('forumwright-badges.asked'); // their own card comes with the next page, not in a minute
        session()->flash('status', trans_choice('badges::messages.given', $got->count(), ['name' => $got->first()->display_name, 'badge' => $badge->name]));
        $this->redirect($this->back !== '' ? $this->back : $badge->url());
    }

    public function render(): View
    {
        $found = count($this->to) < self::MOST ? $this->found() : collect();

        return view('badges::give-form', [
            'people' => $this->to === [] ? collect() : User::query()->whereKey($this->to)->get(['id', 'handle', 'display_name', 'avatar_path'])->sortBy(fn (User $u) => array_search($u->id, $this->to, true)),
            'found' => $found, 'why' => $found->isEmpty() ? (count($this->to) < self::MOST ? $this->why() : __('badges::messages.give_most')) : null, 'typed' => $this->typed(),
            'hand' => $this->badges()->whereNull('rule'), 'earned' => $this->badges()->whereNotNull('rule'), 'picked' => $this->badges()->get((int) $this->badge),
        ]);
    }
}
