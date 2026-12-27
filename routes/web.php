<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ConcertDetailController;

Route::get('/', [\App\Http\Controllers\ConcertController::class, 'index']);
Route::get('/concerts/{slug}', ConcertDetailController::class)->name('concerts.show');