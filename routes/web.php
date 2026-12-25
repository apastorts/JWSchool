<?php

use App\Http\Controllers\ImportPublishersController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SendMailController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WeekController;
use App\Http\Middleware\SetLocale;
use App\Role;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes();

Route::post('/language/{locale}', function ($locale) {
    return back()->withCookie(cookie()->forever('locale', $locale));
})->whereIn('locale', SetLocale::LANGUAGES)->name('language');

Route::middleware('auth')->group(function () {
    Route::get('/', [WeekController::class, 'show'])->name('home');
    Route::get('/week/{date}', [WeekController::class, 'show'])->where('date', '\d{4}-\d{2}-\d{2}')->name('week');
    Route::get('/weeks', [WeekController::class, 'index'])->name('weeks');
    Route::get('/weeks/pdf', [WeekController::class, 'pdf'])->name('weeks.pdf');

    Route::redirect('/meeting/new', '/');
    Route::post('/meeting/save', [MeetingController::class, 'store'])->name('meeting.save');
    Route::get('/meeting/show/{meeting}', [MeetingController::class, 'show']);
    Route::get('/meeting/pdf/{meeting}', [MeetingController::class, 'toPDF'])->name('meeting.pdf');
    Route::post('/meeting/send/{meeting}', SendMailController::class)->name('meeting.send');
    Route::delete('/meeting/delete/{meeting}', [MeetingController::class, 'delete'])->name('meeting.delete');

    Route::get('/user/create', function () {
        return view('auth.register', ['roles' => Role::all()]);
    })->name('user.create');
    Route::get('/profile', function () {
        return view('auth.profile', ['users' => User::with('roles')->orderBy('name')->paginate(20)]);
    })->name('people');
    Route::get('/profile/import', [ImportPublishersController::class, 'show'])->name('people.import');
    Route::post('/profile/import', [ImportPublishersController::class, 'store']);
    Route::get('/profile/import/template', [ImportPublishersController::class, 'template'])->name('people.template');
    Route::get('/profile/{user}', function (User $user) {
        return view('auth.user', ['user' => $user, 'roles' => Role::all()]);
    })->name('user.edit');
    Route::post('/profile/update/{user}', [UserController::class, 'update'])->name('user.update');
    Route::get('/roles', [RoleController::class, 'index'])->name('roles');
    Route::post('/roles', [RoleController::class, 'store']);
    Route::get('/roles/{role}', [RoleController::class, 'edit'])->name('role.edit');
    Route::post('/roles/{role}', [RoleController::class, 'update'])->name('role.update');
    Route::delete('/roles/{role}', [RoleController::class, 'delete'])->name('role.delete');
    Route::get('/congregation/{user}', function (User $user) {
        return view('auth.congregation', compact('user'));
    })->name('congregation.edit');
    Route::post('/congregation/update/{cong}', [UserController::class, 'congregation'])->name('congregation.update');
});
