<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BookSeeder extends Seeder
{
    // Place the supplied JPEGs in database/seeders/covers.
    private const BOOKS = [
        ['新編 銀河鉄道の夜', '宮沢賢治', '新潮社', 'gingatetsudounoyoru', '小説'],
        ['やまなし', '宮沢賢治', '今人舎', 'yamanashi', '小説'],
        ['吾輩は猫である', '夏目漱石', '宝島社', 'wagahaihanekodearu', '小説'],
        ['細雪（上）', '谷崎潤一郎', '新潮社', 'sasameyukil', '小説'],
        ['変な家', '雨穴', '飛鳥新社', 'hennaie', '小説'],
        ['身近なキノコ図鑑', '秋山弘之', '家の光協会', 'kinoko', 'その他'],
        ['海の本', '吉野雄輔', '角川書店', 'umi', 'その他'],
        ['犬だもの。 増補改訂版', null, 'マガジンハウス', 'inu', '雑誌・ムック'],
        ['告白', '湊かなえ', null, 'kokuhaku', '小説'],
        ['人間失格', '太宰治', '新潮社', 'ningen', '小説'],
        ['羅生門・鼻・芋粥', '芥川龍之介', 'KADOKAWA', 'rashoumon', '小説'],
        ['走れメロス', '太宰治', 'KADOKAWA', 'merosu', '小説'],
        ['猫専門医が教える 猫を飼う前に読む本', '富田園子', '誠文堂新光社', 'neko', 'その他'],
        ['人間椅子', '江戸川乱歩', 'KADOKAWA', 'isu_', '小説'],
        ['深海生物大事典', '佐藤孝子', '成美堂出版', 'shinkai', 'その他'],
    ];

    /** @return list<string> */
    public static function titles(): array
    {
        return array_column(self::BOOKS, 0);
    }

    public function run(): void
    {
        $categoryIds = DB::table('categories')->pluck('id', 'name');

        if (! isset($categoryIds['小説'])) {
            throw new RuntimeException('categories に name="小説" のレコードが見つかりません。先に CategorySeeder を実行してください。');
        }

        $coverDisk = Storage::disk('public');
        $now = now();

        foreach (self::BOOKS as [$title, $author, $publisher, $filename, $category]) {
            $filename .= '.jpg';
            $path = "books/seeders/{$filename}";
            $source = __DIR__."/covers/{$filename}";
            $book = [
                'author' => $author,
                'publisher' => $publisher,
                'category_id' => $categoryIds[$category] ?? $categoryIds['小説'],
                'updated_at' => $now,
            ];

            if (is_file($source) && $coverDisk->putFileAs('books/seeders', new File($source), $filename) === false) {
                throw new RuntimeException("表紙画像を保存できませんでした。 {$filename}");
            }

            if ($coverDisk->exists($path)) {
                $book['cover_image_path'] = $path;
            }

            DB::table('books')->updateOrInsert(
                ['title' => $title],
                fn (bool $exists) => $exists ? $book : $book + ['created_at' => $now],
            );
        }
    }
}
