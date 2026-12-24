@php $author = $reply?->author ?? ($reply === null ? $post->author : null); @endphp
@if ($viewer && $author && $author->id !== $viewer->id && ! ($reply ?? $post)->via && $viewer->can('badges.give'))
    <a href="{{ route('badges.give', ['to' => $author->handle, 'back' => '/'.ltrim(parse_url($post->url(), PHP_URL_PATH) ?: '', '/')]) }}" class="w-full rounded-lg px-3 py-2 text-start font-semibold text-fw-text no-underline hover:bg-fw-bg">{{ __('badges::messages.give_menu') }}</a>
@endif
