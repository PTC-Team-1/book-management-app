<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        for ($number = 1; $number <= 50; $number++) {
            $createdAt = now()->subDays(51 - $number);
            $title = sprintf('図書管理システムからのお知らせ %03d', $number);

            DB::table('announcements')->updateOrInsert(
                ['title' => $title],
                [
                    'body' => sprintf('図書管理システムに関するお知らせ %03d です。内容をご確認ください。', $number),
                    'updated_at' => $createdAt,
                    'created_at' => $createdAt,
                ]
            );
        }
    }
}
