<?php

use App\Http\Controllers\BookRentalRequestController;
use Illuminate\Support\Facades\Route;

Route::post('/books/{book}/rentals/request', [BookRentalRequestController::class, 'store'])
    ->name('books.rentals.request.store');
