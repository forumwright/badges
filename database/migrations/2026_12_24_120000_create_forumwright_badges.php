<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Can be cut off anywhere and run again: nothing writes to these tables before it's through, so it begins by clearing what's half there. */
return new class extends Migration
{
    public function up(): void
    {
        $this->down();

        Schema::create('forumwright_badges', function (Blueprint $t) {
            $t->id();
            $t->string('name', 40);
            $t->string('line', 160)->default('');
            $t->string('shape', 12);
            $t->string('color', 7);
            $t->string('picture', 12);
            $t->string('own_picture', 120)->nullable(); // a file on the public disk, instead of the drawn one
            $t->string('rule', 12)->nullable(); // Rule; empty: given by hand
            $t->boolean('levels')->default(false); // bronze, silver and gold
            $t->unsignedInteger('at1')->nullable();
            $t->unsignedInteger('at2')->nullable();
            $t->unsignedInteger('at3')->nullable();
            $t->boolean('enabled')->default(true);
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('drawn', 12)->default(''); // changes with the look, so an old picture is never shown from a cache
            $t->string('flat', 12)->default(''); // the same as drawn once its JPEG and PNG are made too, for emails
            $t->boolean('to_check')->default(false); // its rule is new: look at everybody's numbers once
            $t->string('from', 20)->nullable(); // brought along from another forum, later
            $t->unsignedBigInteger('from_id')->nullable();
            $t->timestamps();
        });

        Schema::create('forumwright_badges_held', function (Blueprint $t) {
            $t->id();
            $t->foreignId('badge_id')->constrained('forumwright_badges')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->unsignedTinyInteger('level')->default(0); // 0: it has none; 1 bronze, 2 silver, 3 gold
            $t->timestamp('since')->useCurrent();
            $t->foreignId('given_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('words', 280)->nullable(); // why, in the giver's words; everyone can read it
            $t->boolean('hidden')->default(false);
            $t->unsignedTinyInteger('place')->nullable(); // beside the name: 1 to 3
            $t->boolean('seen')->default(false); // the moment was shown
            $t->timestamp('taken_at')->nullable(); // taken back: the row stays, so the rule doesn't give it again
            $t->unique(['badge_id', 'user_id']);
            $t->index(['user_id', 'place']);
            $t->index(['badge_id', 'level', 'since']);
        });

        // One row for each member who has been counted. Empty numbers: not counted yet, which isn't the same as none.
        Schema::create('forumwright_badges_members', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            foreach (['posts', 'replies', 'discussions', 'answers', 'reactions', 'courses', 'group_size'] as $number) {
                $t->unsignedInteger($number)->nullable();
            }
            $t->timestamp('counted_at')->nullable();
            $t->boolean('chose')->default(false); // they picked what stands beside their name, or that nothing does
            $t->boolean('moment')->default(true);
            $t->unsignedTinyInteger('news')->default(0); // how many new badges they haven't seen
        });

        Schema::create('forumwright_badges_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('badge_id')->constrained('forumwright_badges')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('what', 8); // earned | given | taken
            $t->unsignedTinyInteger('level')->default(0);
            $t->unsignedInteger('number')->nullable(); // what they had when they earned it
            $t->foreignId('by_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('why', 280)->nullable();
            $t->boolean('before')->default(false); // for what they did before there was this badge: one line in the bell for all of them
            $t->timestamp('created_at')->useCurrent();
            $t->index(['user_id', 'id']);
            $t->index('created_at');
        });

        // Rows to look at again: written and waiting for approval, or a number that was skipped because its row may still be on its way.
        Schema::create('forumwright_badges_again', function (Blueprint $t) {
            $t->id();
            $t->string('source', 16); // posts | replies | reactions | group_members
            $t->unsignedBigInteger('row_id');
            $t->boolean('waiting')->default(false); // for approval; otherwise it's a gap, forgotten after ten minutes
            $t->timestamp('at')->useCurrent();
            $t->unique(['source', 'row_id']);
        });
    }

    public function down(): void
    {
        foreach (['again', 'history', 'members', 'held'] as $table) {
            Schema::dropIfExists('forumwright_badges_'.$table);
        }
        Schema::dropIfExists('forumwright_badges');
    }
};
