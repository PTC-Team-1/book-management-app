<?php

use App\Http\Controllers\BookRentalController;
use App\Http\Controllers\BookRentalRequestController;
use Illuminate\Support\Facades\Route;

// 書籍貸出申請ページ
Route::get('/books/rentals/request', [BookRentalRequestController::class, 'index'])
    ->name('books.rentals.request.index');

// 書籍貸出承認アクション
Route::post('/books/rentals/requests/{bookRentalRequest}/approve', [BookRentalRequestController::class, 'approve'])
    ->name('books.rentals.request.approve');

Route::post('/books/rentals/requests/{bookRentalRequest}/reject', [BookRentalRequestController::class, 'reject'])
    ->name('books.rentals.request.reject');

// 承認済み書籍の貸出確定ページ・アクション
Route::get('/books/rentals/lend', [BookRentalController::class, 'lendIndex'])
    ->name('books.rentals.lend.index');
Route::post('/books/rentals/lend/batch-store', [BookRentalController::class, 'lendBatch'])
    ->name('books.rentals.lend.batch-store');

// 書籍返却入力フォームページ
Route::get('/books/rentals/return', [BookRentalController::class, 'index'])
    ->name('books.rentals.return.index');

// 一括書籍返却アクション
Route::post('/books/rentals/return/batch-store', [BookRentalController::class, 'returnBatch'])
    ->name('books.rentals.return.batch-store');
