<?php

namespace Database\Seeders;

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

        $pendingCount = intdiv($bookIds->count(), 2);

        foreach ($bookIds->values() as $index => $bookId) {
            $now = now()->subMinutes($bookIds->count() - $index);
            $status = $index < $pendingCount ? 'pending' : 'approved';

            DB::table('book_rental_requests')->updateOrInsert(
                [
                    'book_id' => $bookId,
                    'user_id' => $userIds[$index % $userIds->count()],
                ],
                [
                    'status' => $status,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            if ($status === 'approved') {
                DB::table('books')
                    ->where('id', $bookId)
                    ->update([
                        'status' => 'reserved',
                        'updated_at' => $now,
                    ]);
            }
        }
    }
}
