<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CommentSeeder extends Seeder
{
    public function run(): void
    {
        $books = DB::table('books')
            ->whereIn('title', BookSeeder::titles())
            ->orderBy('id')
            ->get(['id', 'title']);
        $userIds = DB::table('users')->where('role', 'general')->pluck('id');

        foreach ($books as $bookIndex => $book) {
            $commentCount = 5 + ($bookIndex % 6);

            for ($commentNumber = 1; $commentNumber <= $commentCount; $commentNumber++) {
                $userId = $userIds->isNotEmpty()
                    ? $userIds[($bookIndex + $commentNumber - 1) % $userIds->count()]
                    : null;
                $content = sprintf(
                    '「%s」を読んだ感想です。参考になる内容でした。（コメント %d）',
                    $book->title,
                    $commentNumber,
                );
                $createdAt = now()->subMinutes(($bookIndex * 10) + $commentNumber);

                DB::table('comments')->updateOrInsert(
                    [
                        'book_id' => $book->id,
                        'user_id' => $userId,
                        'content' => $content,
                    ],
                    [
                        'rating' => (($bookIndex + $commentNumber - 1) % 5) + 1,
                        'updated_at' => $createdAt,
                        'created_at' => $createdAt,
                    ]
                );
            }
        }
    }
}
