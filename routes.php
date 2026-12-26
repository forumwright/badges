<?php

use Forumwright\Badges\Pages\BadgesController;
use Forumwright\Badges\Pages\CourseController;
use Forumwright\Badges\Pages\MineController;
use Forumwright\Badges\Pages\TakeController;
use Illuminate\Support\Facades\Route;

Route::get('/badges', [BadgesController::class, 'index'])->name('badges.index');
Route::get('/badges/of/{handle}', [BadgesController::class, 'of'])->name('badges.of');
Route::get('/badges/card/{member}', [BadgesController::class, 'card'])->whereNumber('member')->middleware('throttle:120,1,forumwright-badges-card')->name('badges.card');
Route::get('/badges/{badge}', [BadgesController::class, 'show'])->where('badge', '[0-9]+(-[^/]*)?')->name('badges.show');

Route::middleware('auth')->group(function () {
    Route::get('/badges/mine', [MineController::class, 'edit'])->name('badges.mine');
    Route::post('/badges/mine', [MineController::class, 'update'])->middleware('throttle:60,1,forumwright-badges-mine')->name('badges.choose');
    Route::post('/badges/moment', [MineController::class, 'moment'])->middleware('throttle:60,1,forumwright-badges-mine')->name('badges.moment');
    Route::post('/badges/seen', [MineController::class, 'seen'])->middleware('throttle:60,1,forumwright-badges-seen')->name('badges.seen');
    Route::get('/badges/finished/{course}', [CourseController::class, 'finished'])->where('course', '[a-z0-9-]+')->name('badges.finished');
    Route::get('/badges/course/{course}', [CourseController::class, 'edit'])->where('course', '[a-z0-9-]+')->name('badges.course');
    Route::post('/badges/course/{course}', [CourseController::class, 'update'])->where('course', '[a-z0-9-]+')->middleware('throttle:60,1,forumwright-badges-course')->name('badges.course.update');
    Route::view('/badges/give', 'badges::give')->middleware('can:badges.give')->name('badges.give');
    Route::post('/badges/{badge}/back', [TakeController::class, 'back'])->whereNumber('badge')->middleware(['can:badges.give', 'throttle:60,1,forumwright-badges-take'])->name('badges.back');
    Route::post('/badges/{badge}/take', TakeController::class)->whereNumber('badge')->middleware(['can:badges.give', 'throttle:60,1,forumwright-badges-take'])->name('badges.take');
});
