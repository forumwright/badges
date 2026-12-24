@if (\Illuminate\Support\Facades\DB::table('forumwright_badges_held')->where('given_by', $member->id)->exists())<li>{{ __('badges::messages.erase_stays') }}</li>@endif
