<?php

use Admin\Http\Controllers\ActivityController;
use Admin\Http\Controllers\ActivityReportController;
use Admin\Http\Controllers\AnnouncementController;
use Admin\Http\Controllers\ChallengeController;
use Admin\Http\Controllers\DashboardController;
use Admin\Http\Controllers\FriendshipController;
use Admin\Http\Controllers\LogController;
use Admin\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| Admin-dashboard. Geladen door Admin\AdminServiceProvider met prefix /admin, routenamen admin.*
| en middleware web + auth + admin (alleen gebruikers met users.is_admin).
*/

Route::get('/', DashboardController::class)->name('dashboard');

Route::resource('gebruikers', UserController::class)
    ->except('show')
    ->parameters(['gebruikers' => 'user'])
    ->names('users');
Route::post('/gebruikers/{user}/resetlink', [UserController::class, 'createProfileResetLink'])->name('users.profile-reset-link');

Route::resource('challenges', ChallengeController::class)->except('show');

Route::get('/activiteiten', [ActivityController::class, 'index'])->name('activities.index');
Route::delete('/activiteiten/{activity}', [ActivityController::class, 'destroy'])->name('activities.destroy');
Route::get('/meldingen', [ActivityReportController::class, 'index'])->name('reports.index');
Route::patch('/meldingen/{report}/afwijzen', [ActivityReportController::class, 'dismiss'])->name('reports.dismiss');

Route::resource('mededelingen', AnnouncementController::class)
    ->except('show')
    ->parameters(['mededelingen' => 'announcement'])
    ->names('announcements');
Route::patch('/mededelingen/{announcement}/aan-uit', [AnnouncementController::class, 'toggle'])->name('announcements.toggle');

Route::get('/vrienden', [FriendshipController::class, 'index'])->name('friendships.index');
Route::delete('/vrienden/{friendship}', [FriendshipController::class, 'destroy'])->name('friendships.destroy');

Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
