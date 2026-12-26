<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which badge a course gives. The badge itself is a row in forumwright_badges like any other, but with `enabled` off: so whatever asks for
 * the team's badges never finds a course's, also not in 1.1 and 1.2, if an owner goes back to them. Whether a course gives its badge out
 * stands here.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->down(); // cut off before it was through: begin anew, nothing has written here yet

        Schema::create('forumwright_badges_courses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->nullable()->unique()->constrained('courses')->nullOnDelete(); // one badge for each course. Its title is read there: a deleted course keeps its row, and an admin can take the title out
            $t->foreignId('badge_id')->nullable()->unique()->constrained('forumwright_badges')->nullOnDelete(); // empty: the team took it away
            $t->foreignId('made_by')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('enabled')->default(true); // off: nobody new gets it, and whoever has it keeps it
            $t->boolean('also_before')->default(true); // whoever made it chose: also for people who had finished before there was a badge
            $t->unsignedBigInteger('earlier')->nullable(); // looking for people who finished and don't have it yet: the last enrollment looked at. Empty: through
            $t->string('said', 280)->nullable(); // why the team took it away, for whoever runs the course
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forumwright_badges_courses');
    }
};
