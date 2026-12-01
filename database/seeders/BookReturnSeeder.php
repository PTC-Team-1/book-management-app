<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookRentalRequest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookReturnSeeder extends Seeder
{
    public function run(): void
    {
        $titles = BookSeeder::titles();
        $bookIds = DB::table('books')
            ->whereIn('title', array_slice($titles, intdiv(count($titles), 2)))
            ->pluck('id');

        if ($bookIds->isEmpty()) {
            throw new RuntimeException('BookSeeder を先に実行してください。');
        }

        $userIds = DB::table('users')->where('role', 'general')->pluck('id');

        if ($userIds->isEmpty()) {
            throw new RuntimeException('UserSeeder を先に実行してください。');
        }

        foreach ($bookIds->values() as $index => $bookId) {
            DB::transaction(function () use ($bookId, $bookIds, $index, $userIds): void {
                $book = Book::query()->lockForUpdate()->find($bookId);

                if ($book === null || ! $book->isAvailable() || $book->bookRentalRequests()->exists()) {
                    return;
                }

                $now = now()->subMinutes($bookIds->count() - $index);
                DB::table('book_rental_requests')->insert([
                    'book_id' => $bookId,
                    'user_id' => $userIds[$index % $userIds->count()],
                    'status' => BookRentalRequest::STATUS_LENT,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $book->update(['status' => Book::STATUS_RENTED]);
            });
        }
    }
}
