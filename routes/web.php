<?php

use App\Http\Controllers\IdeaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisteredUserController;
use App\Http\Controllers\SessionsController;
use App\Http\Controllers\StepController;
use App\Http\Controllers\StepSuggestionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/ideas');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create']);
    Route::post('/register', [RegisteredUserController::class, 'store']);

    Route::get('/login', [SessionsController::class, 'create'])
        ->name('login');
    Route::post('/login', [SessionsController::class, 'store']);
});

Route::post('/logout', [SessionsController::class, 'destroy'])
    ->middleware('auth');

Route::get('/ideas', [IdeaController::class, 'index'])
    ->middleware('auth')
    ->name('idea.index');

Route::post('/ideas', [IdeaController::class, 'store'])
    ->middleware('auth');

Route::get('/ideas/{idea}', [IdeaController::class, 'show'])
    ->middleware('auth')
    ->name('idea.show');

Route::patch('/ideas/{idea}', [IdeaController::class, 'update'])
    ->middleware('auth');

Route::patch('/ideas/{idea}/complete', [IdeaController::class, 'complete'])
    ->middleware('auth')
    ->name('idea.complete');

Route::post('/ideas/{idea}/step-suggestions', [StepSuggestionController::class, 'store'])
    ->middleware('auth')
    ->name('step-suggestions.store');

Route::post('/ideas/{idea}/steps', [StepController::class, 'store'])
    ->middleware('auth')
    ->name('step.store');

Route::patch('/steps/{step}', [StepController::class, 'update'])
    ->middleware('auth')
    ->name('step.update');

Route::delete('/ideas/{idea}', [IdeaController::class, 'destroy'])
    ->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/profile/edit', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
});