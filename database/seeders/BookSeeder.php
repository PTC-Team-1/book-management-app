<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $categoryIds = DB::table('categories')->pluck('id', 'name');

        if (! isset($categoryIds['小説'])) {
            throw new RuntimeException('categories に name="小説" のレコードが見つかりません。先に CategorySeeder を実行してください。');
        }

        $books = [
            [
                'title' => '吾輩は猫である',
                'author' => '夏目漱石',
                'publisher' => '岩波書店',
                'isbn' => '9784003101018',
                'published_date' => '1905-10-06',
                'description' => '猫の視点から人間社会を描いた夏目漱石の代表作。',
                'cover_image_path' => null,
                'category_name' => '小説',
            ],
            [
                'title' => 'こころ',
                'author' => '夏目漱石',
                'publisher' => '岩波書店',
                'isbn' => '9784003101117',
                'published_date' => '1914-09-20',
                'description' => '人間の孤独や罪悪感を描いた小説。',
                'cover_image_path' => null,
                'category_name' => '小説',
            ],
            [
                'title' => '人間失格',
                'author' => '太宰治',
                'publisher' => '新潮社',
                'isbn' => '9784101006055',
                'published_date' => '1948-07-25',
                'description' => '主人公の人生を通して人間の内面を描いた作品。',
                'cover_image_path' => null,
                'category_name' => '小説',
            ],
            [
                'title' => '走れメロス',
                'author' => '太宰治',
                'publisher' => '新潮社',
                'isbn' => '9784101006062',
                'published_date' => '1940-05-01',
                'description' => '友情と信頼をテーマにした短編小説。',
                'cover_image_path' => null,
                'status' => 'available',
                'category_name' => '小説',
            ],
            [
                'title' => '羅生門',
                'author' => '芥川龍之介',
                'publisher' => '新潮社',
                'isbn' => '9784101025019',
                'published_date' => '1915-11-01',
                'description' => '極限状態に置かれた人間の心理を描いた短編小説。',
                'cover_image_path' => null,
                'category_name' => '小説',
            ],
        ];

        $categoryNames = array_keys($categoryIds->all());

        for ($number = 6; $number <= 100; $number++) {
            $books[] = [
                'title' => sprintf('サンプル書籍 %03d', $number),
                'author' => sprintf('著者 %02d', (($number - 1) % 20) + 1),
                'publisher' => sprintf('出版社 %02d', (($number - 1) % 10) + 1),
                'isbn' => sprintf('978400%07d', $number),
                'published_date' => sprintf(
                    '2020-%02d-%02d',
                    (($number - 1) % 12) + 1,
                    (($number - 1) % 28) + 1,
                ),
                'description' => sprintf('無限スクロール表示の確認用に登録するサンプル書籍 %03d。', $number),
                'cover_image_path' => null,
                'category_name' => $categoryNames[($number - 1) % count($categoryNames)],
            ];
        }

        $now = now();

        foreach ($books as $book) {
            $categoryName = $book['category_name'] ?? '小説';
            $categoryId = $categoryIds[$categoryName] ?? $categoryIds['小説'];

            unset($book['status_code'], $book['category_name']);
            $book['normalized_isbn'] = strtoupper(preg_replace('/[\s-]+/', '', $book['isbn']) ?? '');

            DB::table('books')->updateOrInsert(
                ['title' => $book['title']],
                array_merge($book, [
                    'category_id' => $categoryId,
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );
        }
    }
}
