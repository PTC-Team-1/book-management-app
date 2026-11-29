<?php

namespace App\Services;

use App\Exceptions\CoverImageDownloadException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CoverImageStorageService
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    /**
     * @throws CoverImageDownloadException
     */
    public function storeFromUrl(string $url): string
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new CoverImageDownloadException('書籍画像のURLが正しくありません。');
        }

        $response = Http::timeout(config('services.book_cover.timeout'))->get($url);
        if (! $response->successful()) {
            throw new CoverImageDownloadException('書籍画像を取得できませんでした。');
        }

        $contents = $response->body();
        if ($contents === '' || strlen($contents) > self::MAX_BYTES) {
            throw new CoverImageDownloadException('書籍画像のサイズが正しくありません。');
        }

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };

        if ($extension === null) {
            throw new CoverImageDownloadException('書籍画像の形式が正しくありません。');
        }

        $path = 'books/' . Str::uuid() . ".{$extension}";
        Storage::disk('public')->put($path, $contents);

        return $path;
    }
}
