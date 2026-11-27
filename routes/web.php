<?php

use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| GaneQ routes
|--------------------------------------------------------------------------
|
| Four endpoints, as small as the product:
|
|   GET  /               dashboard (courses, Mastery Quest, practice log)
|   POST /profile        save or clear the student profile in the session
|   POST /quiz/generate  run python/engine.py and store the active question
|   POST /quiz/submit    grade, record the attempt, compute the next level
|
| generate and submit also answer GET. Both POST handlers redirect to their
| own GET (Post/Redirect/Get), so refreshing the quiz arena or the feedback
| page never regenerates a question and never records an attempt twice.
|
*/

Route::get('/', [QuizController::class, 'index'])->name('quiz.index');

Route::post('/profile', [QuizController::class, 'saveProfile'])->name('quiz.saveProfile');

Route::match(['get', 'post'], '/quiz/generate', [QuizController::class, 'generate'])->name('quiz.generate');

Route::match(['get', 'post'], '/quiz/submit', [QuizController::class, 'submit'])->name('quiz.submit');
