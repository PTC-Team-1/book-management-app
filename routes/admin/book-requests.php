<?php

use App\Http\Controllers\AdminBookRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/books/book-requests', [AdminBookRequestController::class, 'index'])->name('book-requests.index');
Route::post('/books/book-requests/{bookRequest}', [AdminBookRequestController::class, 'update'])->name('book-requests.update');
