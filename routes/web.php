<?php

use App\Models\Quiz;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/quiz/{quiz}/timer', function (Quiz $quiz) {
    return view('timer', ['quiz' => $quiz->load(['rounds.teams', 'teams'])]);
})->name('quiz.timer');
