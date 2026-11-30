<?php

namespace App\Services;

use App\Exceptions\CoverImageDownloadException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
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
        $response = $this->fetchImage($url);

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

    /**
     * @throws CoverImageDownloadException
     */
    private function fetchImage(string $url): Response
    {
        $options = ['allow_redirects' => false];
        $proxy = config('services.book_cover.proxy');
        if (is_string($proxy) && $proxy !== '') {
            $options['proxy'] = $proxy;
        }

        for ($redirects = 0; $redirects <= 3; $redirects++) {
            $this->ensureAllowedUrl($url);

            try {
                $response = Http::withOptions($options)
                    ->timeout(config('services.book_cover.timeout'))
                    ->get($url);
            } catch (ConnectionException) {
                throw new CoverImageDownloadException('書籍画像に接続できませんでした。');
            }

            if ($response->status() >= 300 && $response->status() < 400) {
                $location = $response->header('Location');
                if (! is_string($location) || $location === '') {
                    throw new CoverImageDownloadException('書籍画像のリダイレクト先が正しくありません。');
                }

                $url = $this->resolveRedirectUrl($url, $location);

                continue;
            }

            if ($response->successful()) {
                return $response;
            }

            throw new CoverImageDownloadException('書籍画像を取得できませんでした。');
        }

        throw new CoverImageDownloadException('書籍画像のリダイレクト回数が上限を超えました。');
    }

    /**
     * @throws CoverImageDownloadException
     */
    private function ensureAllowedUrl(string $url): void
    {
        $host = parse_url($url, PHP_URL_HOST);
        $allowedHosts = array_map(
            'strtolower',
            config('services.book_cover.allowed_hosts', []),
        );

        if (
            filter_var($url, FILTER_VALIDATE_URL) === false
            || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || ! is_string($host)
            || ! in_array(strtolower($host), $allowedHosts, true)
        ) {
            throw new CoverImageDownloadException('許可されていない書籍画像URLです。');
        }
    }

    /**
     * @throws CoverImageDownloadException
     */
    private function resolveRedirectUrl(string $url, string $location): string
    {
        if (filter_var($location, FILTER_VALIDATE_URL) !== false) {
            return $location;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            throw new CoverImageDownloadException('書籍画像のリダイレクト先が正しくありません。');
        }

        $authority = $parts['scheme'] . '://' . $parts['host'];
        if (isset($parts['port'])) {
            $authority .= ':' . $parts['port'];
        }

        if (str_starts_with($location, '/')) {
            return $authority . $location;
        }

        $path = $parts['path'] ?? '/';

        return $authority . rtrim(dirname($path), '/') . '/' . $location;
    }
}
