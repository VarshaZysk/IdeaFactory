<?php

use App\Http\Controllers\IdeaController;
use App\Http\Controllers\IdeaDraftController;
use App\Http\Controllers\NewPasswordController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetLinkController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisteredUserController;
use App\Http\Controllers\SessionsController;
use App\Http\Controllers\StepController;
use App\Http\Controllers\StepSuggestionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/ideas');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create']);
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:5,1');

    Route::get('/login', [SessionsController::class, 'create'])
        ->name('login');
    Route::post('/login', [SessionsController::class, 'store'])
        ->middleware('throttle:5,1');

    // Forgot password: 1) ask for a link by email, 2) open the link and choose a new password.
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionsController::class, 'destroy']);

    // "Speak an idea": turns what you said into a draft (JSON). Nothing is saved.
    Route::post('/ideas/draft', [IdeaDraftController::class, 'store'])
        ->name('idea-draft.store');

    Route::resource('ideas', IdeaController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy'])
        ->names('idea');

    Route::patch('/ideas/{idea}/complete', [IdeaController::class, 'complete'])
        ->name('idea.complete');

    Route::post('/ideas/{idea}/step-suggestions', [StepSuggestionController::class, 'store'])
        ->name('step-suggestions.store');

    Route::post('/ideas/{idea}/steps', [StepController::class, 'store'])
        ->name('step.store');

    Route::patch('/steps/{step}', [StepController::class, 'update'])
        ->name('step.update');

    // The bell: open one reminder (marks it read), or mark them all as read.
    // Both are POST because they change something. "read-all" must come first.
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])
        ->name('notifications.read-all');
    Route::post('/notifications/{notification}', [NotificationController::class, 'open'])
        ->name('notifications.open');

    Route::get('/profile/edit', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
});
