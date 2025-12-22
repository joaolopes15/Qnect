<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnswerController;
use App\Http\Controllers\AppealController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VoteController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Home Route
Route::get('/', function () {
    if (Auth::check()) {
        return app(QuestionController::class)->index(request());
    }
    return redirect()->route('questions.popular');
})->name('home');

// Authentication Routes
Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'loginForm')->name('login');
    Route::post('/login', 'login');
    Route::get('/register', 'registerForm')->name('register');
    Route::post('/register', 'register');
    Route::post('/logout', 'logout')->name('logout');
    Route::get('/recover-password', 'showRecoverPasswordForm')->name('recover');
    Route::get('/reset-password/{token}', 'showResetForm')->name('password.reset.form');
    Route::post('/reset-password', 'resetPassword')->name('password.reset');
});

Route::post('/recover-password', [MailController::class, 'sendPasswordRecovery'])->name('sendPasswordRecoveryEmail');

// Google OAuth Routes
Route::controller(GoogleController::class)->group(function () {
    Route::get('auth/google', 'redirect')->name('google-auth');
    Route::get('auth/google/link', 'redirectForLink')->name('google-link')->middleware('auth');
    Route::get('auth/google/call-back', 'callbackGoogle')->name('google-call-back');
    Route::delete('auth/google/disconnect', 'disconnectGoogle')->name('google.disconnect')->middleware('auth');
});

// User Routes
Route::controller(UserController::class)->group(function () {
    Route::get('/users', 'index')->name('users.index');
    Route::get('/users/{user}', 'show')->name('users.show');
});

// Profile Routes (Authenticated)
Route::controller(ProfileController::class)->middleware('auth')->group(function () {
    Route::get('/profile', 'show')->name('profile.show');
    Route::get('/profile/edit', 'edit')->name('profile.edit');
    Route::patch('/profile', 'update')->name('profile.update');
    Route::put('/profile/password', 'updatePassword')->name('profile.update.password');
    Route::post('/profile/picture', 'updateProfilePicture')->name('profile.update.picture');
    Route::delete('/profile', 'destroy')->name('profile.destroy');
});

// Appeal Routes (Authenticated)
Route::post('/appeals', [AppealController::class, 'store'])->name('appeals.store')->middleware('auth');

// Question Routes
Route::controller(QuestionController::class)->group(function () {
    // Public routes
    Route::get('/popular', 'popular')->name('questions.popular');
    Route::get('/questions/{id}', 'show')->name('questions.show');

    // Authenticated routes
    Route::middleware('auth')->group(function () {
        Route::post('/questions', 'store')->name('questions.store');
        Route::patch('/questions/{question}', 'update')->name('questions.update');
        Route::delete('/questions/{question}', 'destroy')->name('questions.destroy');
        Route::post('/questions/{question}/follow', 'toggleFollow')->name('questions.follow');
    });
});

// Answer Routes (Authenticated)
Route::controller(AnswerController::class)->middleware('auth')->group(function () {
    Route::post('/answers', 'store')->name('answers.store');
    Route::patch('/answers/{answer}', 'update')->name('answers.update');
    Route::delete('/answers/{answer}', 'destroy')->name('answers.destroy');
    Route::post('/answers/{answer}/accept', 'accept')->name('answers.accept');
    Route::delete('/answers/{answer}/accept', 'unaccept')->name('answers.unaccept');
});

// Comment Routes (Authenticated)
Route::controller(CommentController::class)->middleware('auth')->group(function () {
    Route::post('/comments', 'store')->name('comments.store');
    Route::post('/comments/{comment}/reply', 'storeReply')->name('comments.reply');
    Route::patch('/comments/{comment}', 'update')->name('comments.update');
    Route::delete('/comments/{comment}', 'destroy')->name('comments.destroy');
});

// Vote Routes (Authenticated)
Route::controller(VoteController::class)->middleware('auth')->group(function () {
    Route::post('/questions/{question}/vote', 'voteQuestion')->name('questions.vote');
    Route::post('/answers/{answer}/vote', 'voteAnswer')->name('answers.vote');
});

// Tag Routes
Route::controller(TagController::class)->group(function () {
    Route::get('/tags', 'index')->name('tags.index');
    Route::post('/tags/{tag}/follow', 'toggleFollow')->name('tags.follow')->middleware('auth');
});

// Notification Routes (Authenticated)
Route::controller(NotificationController::class)->middleware('auth')->group(function () {
    Route::get('/notifications', 'index')->name('notifications.index');
    Route::post('/notifications/{notification}/read', 'markAsRead')->name('notifications.read');
    Route::post('/notifications/read-all', 'markAllAsRead')->name('notifications.readAll');
    Route::delete('/notifications/{notification}', 'destroy')->name('notifications.destroy');
    Route::get('/notifications/unread-count', 'unreadCount')->name('notifications.unreadCount');
});

// Search Routes
Route::controller(SearchController::class)->group(function () {
    Route::get('/search', 'show')->name('search');
    Route::get('/search/results', 'results')->name('search.results');
    Route::get('/search/autocomplete', 'autocomplete')->name('search.autocomplete');
});

// File Upload Routes
Route::post('/file/upload', [FileController::class, 'upload'])->name('files.upload')->middleware('auth');

// Static Pages
Route::get('/about', fn() => view('static.about'))->name('about');
Route::get('/features', fn() => view('static.features'))->name('features');
Route::get('/contact', fn() => view('static.contact'))->name('contact');

// Admin Routes
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', EnsureUserIsAdmin::class])
    ->group(function () {
        // Appeal Management
        Route::controller(AppealController::class)->group(function () {
            Route::get('/appeals', 'index')->name('appeals.index');
            Route::post('/appeals/{appeal}/handle', 'handle')->name('appeals.handle');
        });

        // User Management
        Route::controller(AdminController::class)->group(function () {
            Route::get('/users', 'usersIndex')->name('users.index');
            Route::post('/users', 'storeUser')->name('users.store');
            Route::get('/users/{user}/edit', 'editUserPage')->name('users.edit');
            Route::patch('/users/{user}', 'updateUser')->name('users.update');
            Route::delete('/users/{user}', 'deleteUser')->name('users.destroy');
            Route::post('/users/{user}/make-moderator', 'makeModerator')->name('users.make-moderator');
            Route::post('/users/{user}/make-administrator', 'makeAdministrator')->name('users.make-administrator');
            Route::delete('/users/{user}/remove-moderator', 'removeModerator')->name('users.remove-moderator');
            Route::delete('/users/{user}/remove-administrator', 'removeAdministrator')->name('users.remove-administrator');
            Route::post('/users/{user}/ban', 'banUser')->name('users.ban');
            Route::post('/users/{user}/unban', 'unbanUser')->name('users.unban');
        });

        // Tag Management
        Route::controller(TagController::class)->group(function () {
            Route::get('/tags', 'adminIndex')->name('tags.index');
            Route::post('/tags', 'store')->name('tags.store');
            Route::delete('/tags/{tag}', 'destroy')->name('tags.destroy');
        });
    });
