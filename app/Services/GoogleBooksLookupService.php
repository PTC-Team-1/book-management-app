<?php

namespace App\Services;

use App\Contracts\BookMetadataProvider;
use App\Exceptions\BookMetadataProviderConfigurationException;
use Illuminate\Support\Facades\Http;

class GoogleBooksLookupService implements BookMetadataProvider
{
    /**
     * @return array{title: string, author: string, publisher: string, published_date: string, description: string, thumbnail: string}|null
     */
    public function lookup(string $isbn): ?array
    {
        $apiKey = config('services.google_books.api_key');
        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new BookMetadataProviderConfigurationException('Google Books APIキーが設定されていません。');
        }

        $request = Http::timeout(config('services.google_books.timeout'));
        $proxy = config('services.google_books.proxy');
        if (is_string($proxy) && $proxy !== '') {
            $request->withOptions(['proxy' => $proxy]);
        }

        $response = $request->get(config('services.google_books.base_url'), [
            'q' => "isbn:{$isbn}",
            'maxResults' => 1,
            'printType' => 'books',
            'key' => $apiKey,
        ]);
        $response->throw();

        $volumeInfo = $response->json('items.0.volumeInfo');
        if (! is_array($volumeInfo)) {
            return null;
        }

        $title = $this->textValue($volumeInfo, 'title');
        if ($title === '') {
            return null;
        }

        return [
            'title' => $title,
            'author' => $this->authors($volumeInfo['authors'] ?? []),
            'publisher' => $this->textValue($volumeInfo, 'publisher'),
            'published_date' => $this->fullPublishedDate($volumeInfo['publishedDate'] ?? null),
            'description' => $this->textValue($volumeInfo, 'description'),
            'thumbnail' => $this->thumbnailUrl($volumeInfo['imageLinks']['thumbnail'] ?? ''),
        ];
    }

    /** @param array<string, mixed> $values */
    private function textValue(array $values, string $key): string
    {
        $value = $values[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function authors(mixed $authors): string
    {
        if (! is_array($authors)) {
            return '';
        }

        return implode('、', array_filter(
            array_map(static fn (mixed $author) => is_string($author) ? trim($author) : '', $authors),
            static fn (string $author) => $author !== '',
        ));
    }

    private function fullPublishedDate(mixed $publishedDate): string
    {
        if (! is_string($publishedDate)) {
            return '';
        }

        if (! preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $publishedDate, $matches)
            || ! checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return '';
        }

        return $publishedDate;
    }

    private function thumbnailUrl(mixed $thumbnail): string
    {
        if (! is_string($thumbnail)) {
            return '';
        }

        $thumbnail = preg_replace('/\Ahttp:/i', 'https:', trim($thumbnail)) ?? '';

        return filter_var($thumbnail, FILTER_VALIDATE_URL) !== false
            && parse_url($thumbnail, PHP_URL_SCHEME) === 'https'
            ? $thumbnail
            : '';
    }
}
