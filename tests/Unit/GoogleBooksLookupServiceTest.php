<?php

namespace Tests\Unit;

use App\Services\BookMetadataLookupService;
use App\Services\GoogleBooksLookupService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleBooksLookupServiceTest extends TestCase
{
    public function test_it_maps_a_google_books_volume_to_book_metadata(): void
    {
        config()->set('services.google_books.api_key', 'test-api-key');
        config()->set('services.google_books.base_url', 'https://www.googleapis.com/books/v1/volumes');

        Http::fake([
            'https://www.googleapis.com/books/v1/volumes*' => Http::response([
                'items' => [[
                    'volumeInfo' => [
                        'title' => 'Laravel入門',
                        'authors' => ['著者A', '著者B'],
                        'publisher' => '技術出版社',
                        'publishedDate' => '2026-11-29',
                        'description' => '書籍の説明',
                        'imageLinks' => ['thumbnail' => 'http://example.com/cover.jpg'],
                    ],
                ]],
            ]),
        ]);

        $book = app(GoogleBooksLookupService::class)->lookup('9781234567890');

        $this->assertSame([
            'title' => 'Laravel入門',
            'author' => '著者A、著者B',
            'publisher' => '技術出版社',
            'published_date' => '2026-11-29',
            'description' => '書籍の説明',
            'thumbnail' => 'https://example.com/cover.jpg',
        ], $book);
        Http::assertSent(fn ($request) => $request['q'] === 'isbn:9781234567890'
            && $request['key'] === 'test-api-key');
    }

    public function test_it_returns_null_when_google_books_has_no_matching_volume(): void
    {
        config()->set('services.google_books.api_key', 'test-api-key');
        Http::fake(['*' => Http::response(['totalItems' => 0])]);

        $book = app(GoogleBooksLookupService::class)->lookup('9781234567890');

        $this->assertNull($book);
    }

    public function test_the_configured_provider_is_used_for_metadata_lookups(): void
    {
        config()->set('services.book_metadata.provider', 'google_books');
        config()->set('services.google_books.api_key', 'test-api-key');
        Http::fake(['*' => Http::response([
            'items' => [['volumeInfo' => ['title' => 'Google Booksの書籍']]],
        ])]);

        $book = app(BookMetadataLookupService::class)->lookup('9781234567890');

        $this->assertSame('Google Booksの書籍', $book['title']);
    }
}
