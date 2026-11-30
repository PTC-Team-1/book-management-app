<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookRentalRequestSeeder extends Seeder
{
    public function run(): void
    {
        $bookIds = DB::table('books')->orderBy('id')->limit(50)->pluck('id');
        $userIds = DB::table('users')->where('role', 'general')->pluck('id');

        if ($bookIds->count() < 50 || $userIds->isEmpty()) {
            throw new RuntimeException('BookSeeder と UserSeeder を先に実行してください。');
        }

        foreach ($bookIds->values() as $index => $bookId) {
            $now = now()->subMinutes(50 - $index);
            $status = $index < 25 ? 'pending' : 'approved';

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
