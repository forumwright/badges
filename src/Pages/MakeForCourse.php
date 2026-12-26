<?php

namespace Forumwright\Badges\Pages;

use Forumwright\Badges\CourseBadge;
use Forumwright\Badges\CourseBadges;
use Forumwright\Badges\Drawing;
use Forumwright\Badges\Files;
use Forumwright\Badges\Shelf;
use Forumwright\Badges\TakenNames;
use Forumwright\Models\Course;
use Forumwright\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Making the badge of a course, or changing it. Every step asks again whether they may. The preview is the real drawing, made by the
 * server after every click; what's typed shows right away, without asking.
 */
final class MakeForCourse extends Component
{
    use WithFileUploads {
        _startUpload as private beginUpload;
        _uploadErrored as private uploadFailed;
    }

    /** To begin with, in the course's color. */
    public const IDEAS = ['trophy' => 'sun', 'peak' => 'hexagon', 'star' => 'round', 'cap' => 'flower'];

    /** For one person and one day. */
    public const PICTURES = 20;

    public const CHANGES = 60;

    #[Locked]
    public int $courseId;

    /** The badge the course had when the page was opened. */
    #[Locked]
    public ?int $was = null;

    public string $name = '';

    public string $line = '';

    public string $shape = 'round';

    public string $color = '';

    public string $picture = 'star';

    /** @var UploadedFile|null only while it arrives */
    public $own = null;

    #[Locked]
    public ?string $saved = null;

    /** One that isn't saved yet. */
    #[Locked]
    public ?string $tried = null;

    public bool $mine = false;

    public bool $earlier = true;

    public function mount(int $course, string $start = ''): void
    {
        $this->courseId = $course;
        $course = $this->course();
        $badge = CourseBadge::query()->where('course_id', $course->id)->with('badge')->first()?->badge;
        if ($badge !== null) {
            $this->fill(['was' => $badge->id, 'name' => $badge->name, 'line' => $badge->line, 'shape' => $badge->shape, 'color' => $badge->color, 'picture' => $badge->picture,
                'saved' => $badge->own_picture, 'mine' => $badge->own_picture !== null]);

            return;
        }
        $this->color = strtolower((string) $course->color);
        if (isset(self::IDEAS[$start])) {
            [$this->picture, $this->shape] = [$start, self::IDEAS[$start]];
        }
    }

    /** What was wrong with it isn't said about what stands there now. */
    public function updated(string $what): void
    {
        $what !== 'own' && $this->resetErrorBag([$what, 'save']);
    }

    public function pick(string $picture): void
    {
        if (isset(CourseBadges::art()['pictures'][$picture])) {
            [$this->picture, $this->mine] = [$picture, false];
            $this->resetErrorBag(['picture', 'own']);
        }
    }

    /** Back to their own picture, after trying one of ours. */
    public function pickOwn(): void
    {
        $this->mine = $this->tried !== null || $this->saved !== null;
    }

    // ---- a picture of their own -------------------------------------------------------------------------------------------------

    /** Asked before anything is sent. */
    public function _startUpload($name, $fileInfo, $isMultiple): void
    {
        abort_unless($name === 'own' && ! $isMultiple, 422);
        try {
            $this->mayUpload();
        } catch (ValidationException $e) {
            $this->dispatch('upload:errored', name: $name)->self();
            throw $e;
        }
        $this->beginUpload($name, $fileInfo, $isMultiple);
    }

    public function _uploadErrored($name, $errorsInJson, $isMultiple): void
    {
        $this->dispatch('upload:errored', name: $name)->self();
        throw ValidationException::withMessages(['own' => __('badges::messages.own_failed')]);
    }

    public function updatedOwn(): void
    {
        [$file, $this->own] = [$this->own, null];
        if (! $file instanceof UploadedFile) {
            return;
        }
        try {
            $key = $this->mayUpload();
            RateLimiter::hit($key, 86400);
            Validator::make(['own' => $file], ['own' => ['file', 'mimes:png,jpg,jpeg,webp', 'max:8192']], ['own.*' => __('badges::messages.own_wrong')])->validate();
            $tried = Files::tryOut($file);
        } finally {
            $file instanceof TemporaryUploadedFile && $file->delete(); // the photo itself, with all that's in it
        }
        $this->tried === null || Files::forgetTried($this->tried);
        [$this->tried, $this->mine] = [$tried, true];
        $this->resetErrorBag('own');
    }

    /** @return string what counts today's pictures */
    private function mayUpload(): string
    {
        $me = $this->me();
        $this->course();
        $key = 'forumwright-badges-pictures:'.$me->id;
        if (! app(CourseBadges::class)->pictures($me)) {
            throw ValidationException::withMessages(['own' => __('badges::messages.course.own_off')]);
        }
        if (RateLimiter::tooManyAttempts($key, self::PICTURES)) {
            throw ValidationException::withMessages(['own' => __('badges::messages.course.own_enough', ['n' => self::PICTURES])]);
        }

        return $key;
    }

    // ---- saving -----------------------------------------------------------------------------------------------------------------

    public function save(CourseBadges $badges): void
    {
        $course = $this->course();
        $me = $this->me();
        $art = CourseBadges::art();
        $name = TakenNames::clean($this->name);
        $this->name = $name ?? '';
        $this->line = TakenNames::clean($this->line) ?? '';
        $this->validate([
            'name' => ['required', 'string', 'max:40'], 'line' => ['nullable', 'string', 'max:160'],
            'shape' => ['required', 'in:'.implode(',', array_keys($art['shapes']))], 'picture' => ['required', 'in:'.implode(',', array_keys($art['pictures']))],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/D'],
        ], ['name.required' => __('badges::messages.course.name_none'), 'name.max' => __('badges::messages.course.name_long'), 'line.max' => __('badges::messages.course.line_long'), 'shape.*' => __('badges::messages.course.kept'), 'picture.*' => __('badges::messages.course.kept'),
            'color.*' => __('badges::messages.course.color_wrong')]);
        if (($wrong = TakenNames::wrong($this->name)) !== null) {
            throw ValidationException::withMessages(['name' => $wrong]);
        }
        $key = 'forumwright-badges-changes:'.$me->id;
        if (RateLimiter::tooManyAttempts($key, self::CHANGES)) {
            throw ValidationException::withMessages(['save' => __('badges::messages.course.enough')]);
        }
        RateLimiter::hit($key, 86400);

        $before = $this->saved;
        $own = ! $this->mine ? null : ($this->tried === null ? $this->saved : Files::keepTried($this->tried));
        if ($this->mine && $own === null) { // tried out more than a day ago
            [$this->tried, $this->mine] = [null, false];
            throw ValidationException::withMessages(['own' => __('badges::messages.course.own_gone')]);
        }
        $badge = $badges->save($course, $me, $this->was, ['name' => $this->name, 'line' => $this->line, 'shape' => $this->shape, 'color' => strtolower($this->color), 'picture' => $this->picture, 'own_picture' => $own], $this->earlier);
        if ($badge === null) {
            $own !== $before && Files::removeOwn($own);
            $this->tried = null;
            throw ValidationException::withMessages(['save' => __('badges::messages.course.changed')]);
        }
        Files::draw($badge);
        $this->was === null && Shelf::noteAny();
        $own !== $before && Files::removeOwn($before);
        ! $this->mine && $this->tried !== null && Files::forgetTried($this->tried);
        $more = $this->was === null && $this->earlier ? $badges->finished($course)->count() : 0;
        session()->flash('badges.course', $this->was !== null ? __('badges::messages.course.is_saved') : trans_choice('badges::messages.course.made', $more, ['badge' => $badge->name, 'count' => number_format($more)]));
        $this->redirect(route('badges.course', $course->slug));
    }

    public function render(CourseBadges $badges): View
    {
        $course = $this->course();
        $color = preg_match('/^#[0-9a-fA-F]{6}$/D', $this->color) ? strtolower($this->color) : Drawing::COLORS['blue'];
        $own = match (true) {
            $this->tried !== null => Files::tried($this->tried),
            $this->saved !== null => Storage::disk('public')->get($this->saved),
            default => null,
        };
        $art = CourseBadges::art();
        [$shape, $picture] = [isset($art['shapes'][$this->shape]) ? $this->shape : 'round', isset($art['pictures'][$this->picture]) ? $this->picture : 'star'];
        $mine = $this->mine && $own !== null;
        $data = fn (string $type, string $raw): string => 'data:image/'.$type.';base64,'.base64_encode($raw);

        return view('badges::course-make', [
            'course' => $course, 'art' => $art, 'all' => Drawing::art(), 'hex' => $color, 'theirs' => $own === null ? null : $data('webp', $own), 'isOwn' => $mine, 'may' => $badges->pictures($this->me()),
            'look' => $data('svg+xml', Drawing::svg($shape, $color, $picture, own: $mine ? $data('webp', $own) : null, course: true)),
            'pale' => $data('svg+xml', Drawing::svg($shape, $color, $picture, off: true, own: $mine ? $data('webp', Files::pale($own, $color)) : null, course: true)),
            'finished' => $this->was === null ? $badges->finished($course)->count() : 0,
        ]);
    }

    private function course(): Course
    {
        $course = Course::query()->findOrFail($this->courseId);
        abort_unless(app(CourseBadges::class)->may($this->me(), $course), 404);

        return $course;
    }

    private function me(): User
    {
        $me = auth()->user();
        abort_unless($me instanceof User, 404);

        return $me;
    }
}
