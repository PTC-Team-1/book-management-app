<?php

namespace Tests\Unit;

use App\Services\CoverImageStorageService;
use App\Exceptions\CoverImageDownloadException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoverImageStorageServiceTest extends TestCase
{
    public function test_it_downloads_and_stores_a_cover_image(): void
    {
        Storage::fake('public');
        config()->set('services.book_cover.allowed_hosts', ['example.com']);
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScL9NwAAAABJRU5ErkJggg==');
        Http::fake(['https://example.com/cover.png' => Http::response($image)]);

        $path = app(CoverImageStorageService::class)->storeFromUrl('https://example.com/cover.png');

        Storage::disk('public')->assertExists($path);
        $this->assertStringStartsWith('books/', $path);
        $this->assertStringEndsWith('.png', $path);
    }

    public function test_it_rejects_an_image_url_from_an_unapproved_host(): void
    {
        config()->set('services.book_cover.allowed_hosts', ['books.google.com']);

        $this->expectException(CoverImageDownloadException::class);
        $this->expectExceptionMessage('許可されていない書籍画像URLです。');

        app(CoverImageStorageService::class)->storeFromUrl('https://example.com/cover.png');
    }
}
