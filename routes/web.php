<?php

use Illuminate\Support\Facades\Route;


use App\Http\Controllers\AuthController;


use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\AnswerController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\SuccessfulController;
use App\Http\Controllers\DashboardController;



Route::redirect('/', '/questions');

// Auth related endpoints
Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'loginForm')->name('login');
    Route::post('/login', 'login');
    Route::get('/register', 'registerForm')->name('register');
    Route::post('/register', 'register');
    Route::post('/logout', 'logout')->name('logout');
});

// User related endpoints
Route::controller(UserController::class)->group(function () {
    Route::get('/users', 'index')->name('users.index');
    Route::get('/users/{user}', 'show')->name('users.show');
});

// Profile related endpoints
Route::middleware('auth')->controller(ProfileController::class)->group(function () {
    Route::get('/profile', 'show')->name('profile.show');
    Route::get('/profile/edit', 'edit')->name('profile.edit');
    Route::patch('/profile', 'update')->name('profile.update');
    Route::put('/profile/password', 'updatePassword')->name('profile.update.password');
});

Route::get('/questions', [QuestionController::class, 'index'])->name('questions.list');

Route::get('/questions/{id}', [QuestionController::class, 'show'])->name('questions.show');

Route::post('/questions', [QuestionController::class, 'store'])
    ->name('questions.store')
    ->middleware('auth');


Route::patch('questions/{question}', [QuestionController::class, 'update'])
     ->name('questions.update')
     ->middleware('auth');


Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])
     ->name('questions.destroy')
     ->middleware('auth');



Route::post('/questions/{question}/answers', [AnswerController::class, 'store'])
    ->name('answers.store')
    ->middleware('auth');

Route::patch('/answers/{answer}', [AnswerController::class, 'update'])
    ->name('answers.update')
    ->middleware('auth');

Route::delete('/questions/{question}/answers/{answer}', [AnswerController::class, 'destroy'])
    ->name('answers.destroy')
    ->middleware('auth');



Route::middleware('auth')->controller(CardController::class)->group(function () {
    Route::get('/cards', 'index')->name('cards.index');
    Route::get('/cards/{card}', 'show')->name('cards.show');
});

Route::middleware('auth')->controller(SuccessfulController::class)->group(function () {
    Route::get('/successful', 'index')->name('successful.index');
});

Route::middleware('auth')->controller(CardController::class)->group(function () {
    Route::post('/api/cards', 'store');              // create card
    Route::delete('/api/cards/{card}', 'destroy');   // delete card
});

Route::middleware('auth')->controller(ItemController::class)->group(function () {
    Route::post('/api/cards/{card}/items', 'store'); // add item to card
    Route::patch('/api/items/{item}', 'update');     // update item
    Route::delete('/api/items/{item}', 'destroy');   // delete item
});

Route::middleware(['auth'])->group(function () {

    Route::get('/my-questions', [DashboardController::class, 'myQuestions'])
         ->name('dashboard.questions');

    Route::get('/my-answers', [DashboardController::class, 'myAnswers'])
         ->name('dashboard.answers');

});
