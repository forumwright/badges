@php $on = (bool) (\Illuminate\Support\Facades\DB::table('forumwright_badges_members')->where('user_id', auth()->id())->value('moment') ?? true); @endphp
@if (app(\Forumwright\Settings\Settings::class)->get('forumwright-badges.moment'))
    <x-fw::card style="margin-block-end: 20px">
        <form method="POST" action="{{ route('badges.moment') }}" style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px">@csrf
            <div style="flex: 1 1 260px"><x-fw::switch :label="__('badges::messages.moment')" :help="__('badges::messages.moment_help')" name="moment" :checked="$on" onchange="this.form.requestSubmit()" /></div>
            <noscript><x-fw::button type="submit">{{ __('badges::messages.moment_save') }}</x-fw::button></noscript>
        </form>
    </x-fw::card>
@endif
