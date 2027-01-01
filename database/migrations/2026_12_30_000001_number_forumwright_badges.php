<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A badge can come with something people buy, and show the number of that purchase. And it can say another sentence to others. Cut off anywhere, it goes on where it was. */
return new class extends Migration
{
    private const NEW = ['forumwright_badges' => ['numbered', 'line_others'], 'forumwright_badges_held' => ['bought', 'number']];

    public function up(): void
    {
        foreach (self::NEW as $table => $columns) {
            foreach (array_diff($columns, Schema::getColumnListing($table)) as $column) {
                Schema::table($table, fn (Blueprint $t) => match ($column) {
                    'numbered' => $t->boolean('numbered')->default(false), // everyone's drawing shows their number
                    'line_others' => $t->string('line_others', 160)->default(''), // for whoever doesn't have it; empty: the same for everybody
                    'bought' => $t->boolean('bought')->default(false), // it came with a purchase: whoever sold it takes it back when the money goes back
                    'number' => $t->unsignedInteger('number')->nullable(), // the purchase's own: Badges never counts one itself
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::NEW as $table => $columns) {
            foreach (array_intersect($columns, Schema::hasTable($table) ? Schema::getColumnListing($table) : []) as $column) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($column));
            }
        }
    }
};
