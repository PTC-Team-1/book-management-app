<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookReturnSeeder extends Seeder
{
    public function run(): void
    {
        $bookIds = DB::table('books')
            ->orderBy('id')
            ->offset(50)
            ->limit(50)
            ->pluck('id');

        if ($bookIds->count() < 50) {
            throw new RuntimeException('BookSeeder を先に実行してください。');
        }

        $userIds = DB::table('users')->where('role', 'general')->pluck('id');

        if ($userIds->isEmpty()) {
            throw new RuntimeException('UserSeeder を先に実行してください。');
        }

        foreach ($bookIds->values() as $index => $bookId) {
            $now = now()->subMinutes(50 - $index);

            DB::table('books')
                ->where('id', $bookId)
                ->update([
                    'status' => Book::STATUS_RENTED,
                    'updated_at' => $now,
                ]);

            DB::table('book_rental_requests')->updateOrInsert(
                [
                    'book_id' => $bookId,
                    'user_id' => $userIds[$index % $userIds->count()],
                ],
                [
                    'status' => 'lent',
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }
}
