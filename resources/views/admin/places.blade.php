{{-- From one of our pages to the other, below the band. Newer versions of Forumwright have a row for that above it. --}}
@php use Forumwright\Badges\Admin\{BadgesAdmin, CourseBadgesAdmin, HistoryAdmin, SettingsAdmin}; @endphp
@unless (BadgesAdmin::hasRow())
    <nav class="bga-tabs" aria-label="Badges">@foreach ([BadgesAdmin::class, CourseBadgesAdmin::class, HistoryAdmin::class, SettingsAdmin::class] as $page)<a href="{{ $page::getUrl() }}" @if ($here === $page) aria-current="page" @endif>{{ $page::getNavigationLabel() }}</a>@endforeach</nav>
@endunless
