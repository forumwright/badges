<?php

namespace Forumwright\Badges\Admin;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Forumwright\Admin\Hero;
use Forumwright\Badges\Badge;
use Forumwright\Badges\BadgeGift;
use Forumwright\Badges\Drawing;
use Forumwright\Badges\Files;
use Forumwright\Badges\Held;
use Forumwright\Badges\Rounds;
use Forumwright\Badges\Rule;
use Forumwright\Badges\Shelf;
use Forumwright\Members\Gifts\Gift;
use Forumwright\Support\Pro;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;

/** Making a badge, or changing one. The preview is the real drawing, made by the server after every click. */
final class MakeBadge extends Page
{
    use Places, WithFileUploads;

    private const ICON = 'medal';

    protected string $view = 'badges::admin.make';

    protected static ?string $slug = 'badges/make';

    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public ?int $id = null;

    public string $name = '';

    public string $line = '';

    /** For whoever doesn't have it; empty: the same. */
    public string $lineOthers = '';

    public string $shape = 'round';

    public string $color = '#2b59c3'; // look: the first of the badge colors

    public string $picture = 'star';

    /** @var UploadedFile|null */
    public $own = null;

    #[Locked]
    public ?string $ownPath = null;

    public bool $auto = true;

    public string $rule = 'replies';

    public bool $levels = true;

    /** Only for one we give: a number comes with a purchase. */
    public bool $numbered = false;

    /** @var array<int, int|string|null> 0: without levels; 1 to 3: bronze, silver, gold */
    public array $at = [0 => 1, 1 => 25, 2 => 250, 3 => 1000];

    public function mount(): void
    {
        $badge = is_numeric(request()->query('badge')) ? Badge::query()->teams()->findOrFail((int) request()->query('badge')) : null;
        if ($badge === null) {
            return;
        }
        $this->fill(['id' => $badge->id, 'name' => $badge->name, 'line' => $badge->line, 'lineOthers' => (string) $badge->line_others, 'shape' => $badge->shape, 'color' => $badge->color, 'picture' => $badge->picture, 'ownPath' => $badge->own_picture,
            'auto' => $badge->rule !== null, 'rule' => $badge->rule->value ?? 'replies', 'levels' => $badge->levels, 'numbered' => (bool) $badge->numbered]);
        $usual = Rule::from($this->rule)->usual();
        $this->at = [0 => $badge->at1 ?? $usual[0], 1 => $badge->at1 ?? $usual[0], 2 => $badge->at2 ?? $usual[1], 3 => $badge->at3 ?? $usual[2]];
    }

    public function getTitle(): string
    {
        return $this->id === null ? 'New badge' : 'Change a badge';
    }

    public function updatedOwn(): void
    {
        $this->validate(['own' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:8192']], ['own.*' => __('badges::messages.own_wrong')]);
    }

    public function dropOwn(): void
    {
        $this->own = $this->ownPath = null;
    }

    public function setRule(string $rule): void
    {
        $this->rule = (Rule::tryFrom($rule) ?? Rule::Replies)->value;
        $usual = Rule::from($this->rule)->usual();
        $this->at = [0 => $usual[0], 1 => $usual[0], 2 => $usual[1], 3 => $usual[2]];
    }

    /** @return list<int>|null what each level takes; null when a number is missing or isn't more than the one before */
    private function steps(): ?array
    {
        $steps = array_map(fn ($n) => is_numeric($n) ? (int) $n : 0, $this->levels ? [$this->at[1] ?? 0, $this->at[2] ?? 0, $this->at[3] ?? 0] : [$this->at[0] ?? 0]);
        $before = 0;
        foreach ($steps as $n) {
            if ($n <= $before || $n > 100_000_000) {
                return null;
            }
            $before = $n;
        }

        return $steps;
    }

    /** A plate with a number lies where the stars of a level are. */
    private function plates(): bool
    {
        return $this->numbered && ! $this->auto && BadgeGift::numbers();
    }

    public function save(): void
    {
        $this->levels = $this->levels && ! $this->plates();
        $this->name = trim($this->name);
        $this->line = trim($this->line);
        $this->lineOthers = trim($this->lineOthers);
        $this->validate([
            'name' => ['required', 'string', 'max:40'], 'line' => ['nullable', 'string', 'max:160'], 'lineOthers' => ['nullable', 'string', 'max:160'],
            'shape' => ['required', 'in:'.implode(',', array_keys(Drawing::art()['shapes']))], 'picture' => ['required', 'in:'.implode(',', array_keys(Drawing::art()['pictures']))],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/D'], 'own' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
        ], ['name.required' => 'Give it a name.', 'color.*' => 'A color has six digits, such as #a85800.', 'own.*' => __('badges::messages.own_wrong')]);
        $steps = $this->auto ? $this->steps() : [null];
        if ($steps === null) {
            $this->addError('at', 'Each level needs more than the one before.');

            return;
        }
        $badge = $this->id === null ? new Badge(['position' => 1 + (int) Badge::query()->max('position'), 'enabled' => true]) : Badge::query()->findOrFail($this->id);
        $before = [$badge->rule, $badge->at1, $badge->at2, $badge->at3, $badge->levels];
        $was = $badge->own_picture;
        $own = $this->own instanceof UploadedFile ? Files::keep($this->own) : $this->ownPath;
        $badge->forceFill(['name' => $this->name, 'line' => $this->line, 'shape' => $this->shape, 'color' => strtolower($this->color), 'picture' => $this->picture, 'own_picture' => $own, 'levels' => $this->levels,
            'rule' => $this->auto ? Rule::from($this->rule) : null, 'at1' => $steps[0], 'at2' => $steps[1] ?? null, 'at3' => $steps[2] ?? null]
            + (Held::ready() ? ['line_others' => $this->lineOthers === $this->line ? '' : $this->lineOthers, 'numbered' => $this->numbered && ! $this->auto] : []));
        $badge->to_check = $badge->rule !== null && ($badge->to_check || $before !== [$badge->rule, $badge->at1, $badge->at2, $badge->at3, $badge->levels]);
        $badge->save();
        Files::draw($badge);
        $was !== $own && Files::removeOwn($was);
        Shelf::noteAny();
        Shelf::forgetCounts();
        Notification::make()->title($this->id === null ? "{$badge->name} is there." : 'Saved.')->body($badge->to_check ? 'Whoever has earned it gets it within a few minutes.' : null)->success()->send();
        $this->redirect(BadgesAdmin::getUrl());
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $color = preg_match('/^#[0-9a-fA-F]{6}$/D', $this->color) ? $this->color : '#2b59c3'; // look: the first of the badge colors
        $own = null;
        try {
            $own = match (true) {
                $this->own instanceof UploadedFile => 'data:image/webp;base64,'.base64_encode(Files::square((string) file_get_contents($this->own->getRealPath()), 280)),
                $this->ownPath !== null => 'data:image/webp;base64,'.base64_encode((string) \Illuminate\Support\Facades\Storage::disk('public')->get($this->ownPath)),
                default => null,
            };
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->own = null;
            $this->addError('own', $e->errors()['own'][0]);
        }
        $steps = $this->steps();
        $shelf = app(Shelf::class);

        return [
            'hero' => $this->id === null ? $this->hero('Make a badge of your own', 'A shape, a color and a picture. Then say how people get it.', null,
                [['v' => count(Drawing::art()['shapes']), 't' => 'shapes'], ['v' => count(Drawing::art()['pictures']), 't' => 'pictures, or your own'], ['v' => count(Rule::cases()), 't' => 'ways to earn it']]) : $this->now(Badge::query()->findOrFail($this->id)),
            'draw' => fn (int $level, bool $small = false, bool $off = false): string => 'data:image/svg+xml;base64,'.base64_encode(Drawing::svg($this->shape, $color, $this->picture, $level, $small, $off, $own)),
            'art' => Drawing::art(), 'hex' => $color, 'shows' => $this->levels && ! $this->plates() ? [1, 2, 3] : [0], 'plate' => $this->plates() ? Drawing::plate(17, $color) : null, 'sells' => class_exists(Gift::class) && app(Pro::class)->has('paid_groups'), 'ready' => $ready = Held::ready(), 'numbers' => $ready && BadgeGift::numbers(), 'hasOwn' => $own !== null,
            'would' => $this->auto && $steps !== null ? $shelf->would(Rule::from($this->rule), $steps) : null, 'wrong' => $this->auto && $steps === null,
            'counted' => $this->auto ? $shelf->counted() : [0, 0], 'whole' => app(Rounds::class)->whole(),
        ];
    }

    /** What's saved, not what somebody is trying out below. */
    private function now(Badge $badge): Hero
    {
        $by = app(Shelf::class)->counts()[$badge->id] ?? [];
        $n = array_sum($by);
        $rings = array_map(fn (int $level, string $name): array => ['v' => Hero::short($by[$level] ?? 0), 't' => $name], array_keys(Badge::LEVELS), Badge::LEVELS);

        return $this->hero($badge->name, trans_choice('{0} Nobody has it yet.|{1} One person has it. They get its new look too.|[2,*] :n people have it. They get its new look too.', $n, ['n' => number_format($n)]), $badge->enabled ? ['ok', 'On'] : ['off', 'Off'],
            $badge->levels ? $rings : [['v' => Hero::short($n), 't' => $n === 1 ? 'person' : 'people']]);
    }
}
