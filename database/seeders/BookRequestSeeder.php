<?php

namespace Database\Seeders;

use App\Models\BookRequest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookRequestSeeder extends Seeder
{
    public function run(): void
    {
        $userIds = DB::table('users')->where('role', 'general')->pluck('id');

        if ($userIds->isEmpty()) {
            throw new RuntimeException('UserSeeder を先に実行してください。');
        }

        $statuses = array_keys(BookRequest::STATUSES);

        for ($number = 1; $number <= 50; $number++) {
            $status = $statuses[($number - 1) % count($statuses)];
            $createdAt = now()->subDays(51 - $number);
            $title = sprintf('リクエスト書籍 %03d', $number);

            DB::table('book_requests')->updateOrInsert(
                [
                    'user_id' => $userIds[($number - 1) % $userIds->count()],
                    'title' => $title,
                ],
                [
                    'author' => sprintf('希望著者 %02d', (($number - 1) % 20) + 1),
                    'isbn' => sprintf('978500%07d', $number),
                    'reason' => sprintf('業務知識の習得のため、リクエスト書籍 %03d の購入を希望します。', $number),
                    'status' => $status,
                    'admin_note' => $status === BookRequest::STATUS_PENDING
                        ? null
                        : '内容を確認しました。',
                    'updated_at' => $createdAt,
                    'created_at' => $createdAt,
                ]
            );
        }
    }
}
