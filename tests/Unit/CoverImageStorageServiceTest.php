<?php

namespace Tests\Unit;

use App\Services\CoverImageStorageService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoverImageStorageServiceTest extends TestCase
{
    public function test_it_downloads_and_stores_a_cover_image(): void
    {
        Storage::fake('public');
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScL9NwAAAABJRU5ErkJggg==');
        Http::fake(['https://example.com/cover.png' => Http::response($image)]);

        $path = app(CoverImageStorageService::class)->storeFromUrl('https://example.com/cover.png');

        Storage::disk('public')->assertExists($path);
        $this->assertStringStartsWith('books/', $path);
        $this->assertStringEndsWith('.png', $path);
    }
}
