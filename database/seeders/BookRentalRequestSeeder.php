<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookRentalRequest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookRentalRequestSeeder extends Seeder
{
    public function run(): void
    {
        $titles = BookSeeder::titles();
        $bookIds = DB::table('books')
            ->whereIn('title', array_slice($titles, 0, intdiv(count($titles), 2)))
            ->orderBy('id')
            ->pluck('id');
        $userIds = DB::table('users')->where('role', 'general')->pluck('id');

        if ($bookIds->isEmpty() || $userIds->isEmpty()) {
            throw new RuntimeException('BookSeeder と UserSeeder を先に実行してください。');
        }

        $availableCount = intdiv($bookIds->count(), 2);

        foreach ($bookIds->slice($availableCount) as $index => $bookId) {
            DB::transaction(function () use ($bookId, $bookIds, $index, $userIds): void {
                $book = Book::query()->lockForUpdate()->find($bookId);

                if ($book === null || ! $book->isAvailable() || $book->bookRentalRequests()->exists()) {
                    return;
                }

                $now = now()->subMinutes($bookIds->count() - $index);
                DB::table('book_rental_requests')->insert([
                    'book_id' => $bookId,
                    'user_id' => $userIds[$index % $userIds->count()],
                    'status' => BookRentalRequest::STATUS_APPROVED,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $book->update(['status' => Book::STATUS_RESERVED]);
            });
        }
    }
}
