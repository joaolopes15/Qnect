<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnswerController;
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
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/questions')->name('home');

// Auth related endpoints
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

// Password recovery email
Route::post('/recover-password', [MailController::class, 'sendPasswordRecovery'])->name('sendPasswordRecoveryEmail');

Route::controller(GoogleController::class)->group(function () {
    Route::get('auth/google', 'redirect')->name('google-auth');
    Route::get('auth/google/call-back', 'callbackGoogle')->name('google-call-back');
    Route::delete('auth/google/disconnect', 'disconnectGoogle')->name('google.disconnect')->middleware('auth');
});

// User related endpoints
Route::controller(UserController::class)->group(function () {
    Route::get('/users', 'index')->name('users.index');
    Route::get('/users/{user}', 'show')->name('users.show');
});

// Profile related endpoints
Route::controller(ProfileController::class)->group(function () {
    Route::get('/profile', 'show')->name('profile.show');
    Route::get('/profile/edit', 'edit')->name('profile.edit');
    Route::patch('/profile', 'update')->name('profile.update');
    Route::put('/profile/password', 'updatePassword')->name('profile.update.password');
    Route::post('/profile/picture', 'updateProfilePicture')->name('profile.update.picture');
    Route::delete('/profile', 'destroy')->name('profile.destroy');
})->middleware('auth');

// Question related endpoints
Route::controller(QuestionController::class)->group(function () {
    Route::get('/questions', 'index')->name('questions.list');
    Route::get('/popular', 'popular')->name('questions.popular');
    Route::get('/questions/{id}', 'show')->name('questions.show');
});

Route::controller(QuestionController::class)->group(function () {
    Route::post('/questions', 'store')->name('questions.store');
    Route::patch('questions/{question}', 'update')->name('questions.update');
    Route::delete('/questions/{question}', 'destroy')->name('questions.destroy');
    Route::post('/questions/{question}/follow', 'toggleFollow')->name('questions.follow');
})->middleware('auth');

// Tag related endpoints
Route::controller(TagController::class)->group(function () {
    Route::get('/tags', 'index')->name('tags.index');
    Route::post('/tags/{tag}/follow', 'toggleFollow')->name('tags.follow');
})->middleware('auth');

// Answer related endpoints

Route::controller(AnswerController::class)->group(function () {
    Route::post('/questions/{question}/answers', 'store')->name('answers.store');
    Route::patch('/answers/{answer}', 'update')->name('answers.update');
    Route::delete('/questions/{question}/answers/{answer}', 'destroy')->name('answers.destroy');
    Route::post('/answers/{answer}/accept', 'accept')->name('answers.accept');
    Route::delete('/answers/{answer}/accept', 'unaccept')->name('answers.unaccept');
})->middleware('auth');

// Vote related endpoints
Route::controller(VoteController::class)->group(function () {
    Route::post('/answers/{answer}/vote', 'voteAnswer')->name('answers.vote');
    Route::post('/questions/{question}/vote', 'voteQuestion')->name('questions.vote');
})->middleware('auth');

// Comment related endpoints
Route::controller(CommentController::class)->middleware('auth')->group(function () {
    Route::post('/answers/{answer}/comments', 'storeAnswerComment')->name('answers.comments.store');
    Route::post('/comments/{comment}/comments', 'storeCommentReply')->name('comments.comments.store');
    Route::patch('/comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
});

// Notification related endpoints
Route::controller(NotificationController::class)->middleware('auth')->group(function () {
    Route::get('/notifications', 'index')->name('notifications.index');
    Route::post('/notifications/{notification}/read', 'markAsRead')->name('notifications.read');
    Route::post('/notifications/read-all', 'markAllAsRead')->name('notifications.readAll');
    Route::delete('/notifications/{notification}', 'destroy')->name('notifications.destroy');
    Route::get('/notifications/unread-count', 'unreadCount')->name('notifications.unreadCount');
});

// Admin related endpoints
Route::controller(AdminController::class)
    ->prefix('admin')
    ->name('admin.')
    ->middleware(['auth', \App\Http\Middleware\EnsureUserIsAdmin::class])
    ->group(function () {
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

        Route::get('/tags', [App\Http\Controllers\TagController::class, 'adminIndex'])->name('tags.index');
        Route::post('/tags', [App\Http\Controllers\TagController::class, 'store'])->name('tags.store');
        Route::delete('/tags/{tag}', [App\Http\Controllers\TagController::class, 'destroy'])->name('tags.destroy');
    });

// File related endpoints
Route::post('/file/upload', [FileController::class, 'upload']);

Route::get('/about', function () {
    return view('pages.about');
})->name('about');

Route::get('/features', function () {
    return view('pages.features');
})->name('features');

Route::get('/contact', function () {
    return view('pages.contact');
})->name('contact');

// Search related endpoints
Route::controller(SearchController::class)->group(function () {
    Route::get('/search', 'show')->name('search');
    Route::get('/search/results', 'results')->name('search.results');
    Route::get('/search/autocomplete', 'autocomplete')->name('search.autocomplete');
});
