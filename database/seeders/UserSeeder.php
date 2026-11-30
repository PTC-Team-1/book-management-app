<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => '管理者',
                'email' => 'admin@example.com',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ],
            [
                'name' => '山田太郎',
                'email' => 'yamada@example.com',
                'password' => Hash::make('password'),
                'role' => 'general',
            ],
            [
                'name' => '佐藤花子',
                'email' => 'sato@example.com',
                'password' => Hash::make('password'),
                'role' => 'general',
            ],
        ];

        $employeeNames = [
            '鈴木一郎',
            '田中美咲',
            '高橋健太',
            '伊藤彩',
            '渡辺直樹',
            '小林由佳',
            '加藤大輔',
            '吉田真由',
        ];

        foreach ($employeeNames as $index => $name) {
            $users[] = [
                'name' => $name,
                'email' => sprintf('employee%02d@example.com', $index + 3),
                'password' => Hash::make('password'),
                'role' => 'general',
            ];
        }

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => $user['password'],
                    'role' => $user['role'],
                    'email_verified_at' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
