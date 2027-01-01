<?php

namespace Forumwright\Badges;

use Forumwright\Extend\BaseExtender;
use Forumwright\Extensions\Extension;
use Forumwright\Members\ExportingAccount;
use Forumwright\Models\User;
use Forumwright\Privacy\PersonalData as Data;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\DB;

/** What's kept about members: in their own download, and what erasing an account does with it. */
final class MembersData extends BaseExtender
{
    public static function declare(Data $data): Data
    {
        return $data
            ->table('forumwright_badges_held', ['user_id' => Data::DELETE, 'given_by' => Data::CLEAR])
            ->table('forumwright_badges_members', ['user_id' => Data::DELETE])
            ->table('forumwright_badges_history', ['user_id' => Data::DELETE, 'by_id' => Data::CLEAR])
            ->table('forumwright_badges_courses', ['made_by' => Data::CLEAR])
            ->notAbout('The badges themselves.', 'forumwright_badges')
            ->notAbout('Numbers of posts to look at again, for ten minutes or until they’re approved.', 'forumwright_badges_again')
            ->during(self::forgetTheName(...))
            ->inDownload('badges/', 'forumwright_badges_held', 'forumwright_badges_members', 'forumwright_badges_courses')
            ->notInDownload('What happened with each badge, for the team. The badges themselves are in the download.', 'forumwright_badges_history');
    }

    /**
     * What somebody wrote with another member's badge was for that member, so it stays, without the name of who wrote it. When
     * the name is in the words too, they go: a sentence with a hole in it helps nobody.
     */
    public static function forgetTheName(User $user): void
    {
        $names = array_filter(array_unique([$user->display_name, $user->firstName(), $user->handle]), fn (string $n) => mb_strlen($n) > 1);
        $named = '/(?<![\p{L}\p{N}])('.implode('|', array_map(fn (string $n) => preg_quote($n, '/'), $names)).')(?![\p{L}\p{N}])/iu';
        foreach ([['forumwright_badges_held', 'given_by', 'words'], ['forumwright_badges_history', 'by_id', 'why']] as [$table, $who, $text]) {
            DB::table($table)->where($who, $user->id)->whereNotNull($text)->select(['id', $text])->lazyById(500)
                ->filter(fn (object $row) => $names !== [] && preg_match($named, $row->{$text}) !== 0)->chunk(200)
                ->each(fn ($rows) => DB::table($table)->whereIn('id', $rows->pluck('id')->all())->update([$text => null]));
        }
    }

    public function boot(Application $app, Extension $extension): void
    {
        $app['events']->listen(ExportingAccount::class, function (ExportingAccount $export): void {
            $me = $export->user->id;
            $day = fn (?string $at): ?string => $at === null ? null : (string) \Illuminate\Support\Carbon::parse($at)->toIso8601String();
            $level = fn (int $n): ?string => Badge::LEVELS[$n] ?? null;
            $badges = Badge::query()->pluck('name', 'id');
            $courses = CourseBadge::query()->whereNotNull('badge_id')->whereIn('badge_id', DB::table('forumwright_badges_held')->where('user_id', $me)->select('badge_id'))->with('of')->get()->keyBy('badge_id')->map(fn (CourseBadge $c) => $c->title());
            $mine = $given = [];
            foreach (DB::table('forumwright_badges_held')->where('user_id', $me)->lazyById(500) as $h) {
                $mine[] = ['badge' => $badges[$h->badge_id], 'level' => $level((int) $h->level), 'since' => $day($h->since), ...($courses->has($h->badge_id) ? ['for_finishing' => $courses[$h->badge_id]] : []), 'given_by_the_team' => $h->given_by !== null, 'came_with_a_purchase' => (bool) ($h->bought ?? false), 'its_number' => isset($h->number) ? (int) $h->number : null,
                    'beside_your_name' => $h->place === null ? null : (int) $h->place, 'hidden' => (bool) $h->hidden, 'taken_back' => $day($h->taken_at)];
            }
            foreach (DB::table('forumwright_badges_held as h')->join('users as u', 'u.id', '=', 'h.user_id')->where('h.given_by', $me)->whereNull('u.anonymized_at')
                ->select(['h.id', 'h.badge_id', 'h.level', 'h.since', 'h.words', 'u.handle'])->lazyById(500, 'h.id', 'id') as $h) {
                $given[] = ['badge' => $badges[$h->badge_id], 'level' => $level((int) $h->level), 'to' => '@'.$h->handle, 'on' => $day($h->since), 'your_words' => $h->words];
            }
            $made = DB::table('forumwright_badges_courses as c')->join('forumwright_badges as b', 'b.id', '=', 'c.badge_id')->leftJoin('courses as k', 'k.id', '=', 'c.course_id')
                ->where('c.made_by', $me)->orderBy('c.id')->get(['b.name as badge', 'b.line as sentence', 'k.title as course'])->map(fn (object $row): array => (array) $row)->all();
            $counted = (array) DB::table('forumwright_badges_members')->where('user_id', $me)->first();
            $numbers = $counted === [] ? null : array_intersect_key($counted, array_flip(Rule::columns())) + ['counted' => $day($counted['counted_at']), 'celebrate_new_badges' => (bool) $counted['moment']];
            $write = fn (string $name, array $what) => $what !== [] && $export->zip->addFromString('badges/'.$name, (string) json_encode($what, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $write('badges.json', $mine);
            $write('given-to-others.json', $given);
            $write('made-for-courses.json', $made);
            $write('numbers.json', $numbers ?? []);
        });
    }
}
