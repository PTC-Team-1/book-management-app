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
        $titles = BookSeeder::titles();
        $bookIds = DB::table('books')
            ->whereIn('title', array_slice($titles, intdiv(count($titles), 2)))
            ->pluck('id');

        if ($bookIds->isEmpty()) {
            throw new RuntimeException('BookSeeder を先に実行してください。');
        }

        DB::table('books')
            ->whereIn('id', $bookIds)
            ->update([
                'status' => Book::STATUS_RENTED,
                'updated_at' => now(),
            ]);
    }
}
