<?php

use Illuminate\Support\Facades\Route;


use App\Http\Controllers\Auth\SignInController;
use App\Http\Controllers\Auth\SignOutController;
use App\Http\Controllers\Auth\SignUpController;


use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\AnswerController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\SuccessfulController;
use App\Http\Controllers\DashboardController;



Route::redirect('/', '/questions');

Route::controller(SignUpController::class)->group(function () {
    Route::get('/signup', 'signUpPage')->name('sign-up-page');
    Route::post('/auth/signup', 'signUp')->name('sign-up');
});

Route::controller(SignInController::class)->group(function () {
    Route::get('/signin', 'signInPage')->name('sign-in-page');
    Route::post('/auth/signin', 'signIn')->name('sign-in');
});

Route::controller(SignOutController::class)->group(function () {
    Route::get('/auth/signout', 'signOut')->name('sign-out');
});

Route::get('/users', [UserController::class, 'index'])->name('users.index');
Route::get('/users/{user}', [UserController::class, 'show'])->name('profile.show');

Route::middleware('auth')->group(function () {
    Route::get('/users/me/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/users/me', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/users/me/password', [ProfileController::class, 'updatePassword'])->name('profile.update.password');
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
