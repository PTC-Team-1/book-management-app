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

        DB::table('books')
            ->whereIn('id', $bookIds)
            ->update([
                'status' => Book::STATUS_RENTED,
                'updated_at' => now(),
            ]);
    }
}
