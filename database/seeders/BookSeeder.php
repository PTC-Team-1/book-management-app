<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BookSeeder extends Seeder
{
    // Place the supplied JPEGs in database/seeders/covers.
    private const BOOKS = [
        ['新編 銀河鉄道の夜', '9784101092058', '宮沢賢治', '新潮社', 'gingatetsudounoyoru', '小説'],
        ['やまなし', '9784910658032', '宮沢賢治', '今人舎', 'yamanashi', '小説'],
        ['吾輩は猫である', '9784800256799', '夏目漱石', '宝島社', 'wagahaihanekodearu', '小説'],
        ['細雪（上）', '9784101005126', '谷崎潤一郎', '新潮社', 'sasameyukil', '小説'],
        ['変な家', '9784864108454', '雨穴', '飛鳥新社', 'hennaie', '小説'],
        ['身近なキノコ図鑑', '9784259568122', '秋山弘之', '家の光協会', 'kinoko', 'その他'],
        ['海の本', '9784048538992', '吉野雄輔', '角川書店', 'umi', 'その他'],
        ['犬だもの。 増補改訂版', '9784838755936', null, 'マガジンハウス', 'inu', '雑誌・ムック'],
        ['告白', '9784575513448', '湊かなえ', null, 'kokuhaku', '小説'],
        ['人間失格', '9784101006055', '太宰治', '新潮社', 'ningen', '小説'],
        ['羅生門・鼻・芋粥', '9784041033159', '芥川龍之介', 'KADOKAWA', 'rashoumon', '小説'],
        ['走れメロス', '9784041148136', '太宰治', 'KADOKAWA', 'merosu', '小説'],
        ['猫専門医が教える 猫を飼う前に読む本', '9784416617540', '富田園子', '誠文堂新光社', 'neko', 'その他'],
        ['人間椅子', '9784041053287', '江戸川乱歩', 'KADOKAWA', 'isu_', '小説'],
        ['深海生物大事典', '9784415318738', '佐藤孝子', '成美堂出版', 'shinkai', 'その他'],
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

        foreach (self::BOOKS as [$title, $isbn, $author, $publisher, $filename, $category]) {
            $filename .= '.jpg';
            $path = "books/seeders/{$filename}";
            $source = __DIR__."/covers/{$filename}";
            $book = [
                'isbn' => $isbn,
                'normalized_isbn' => Book::normalizeIsbn($isbn),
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
