<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    
    // Users CRUD Routes
    // Route::get('users', [UserController::class, 'index'])->name('users.index');
    // Route::post('users', [UserController::class, 'store'])->name('users.store');
    // Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    // Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Members CRUD Routes
    Route::get('members', [MemberController::class, 'index'])->name('members.index');
    Route::post('members', [MemberController::class, 'store'])->name('members.store');
    Route::put('members/{member}', [MemberController::class, 'update'])->name('members.update');
    Route::delete('members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
});

require __DIR__.'/settings.php';
