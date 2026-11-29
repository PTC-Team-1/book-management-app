<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBookDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_book_removes_its_cover_image_file(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::query()->create(['name' => '技術書']);
        $coverPath = 'books/cover.jpg';
        Storage::disk('public')->put($coverPath, 'cover image');
        $book = new Book;
        $book->title = '削除対象書籍';
        $book->category_id = $category->id;
        $book->cover_image_path = $coverPath;
        $book->save();

        $response = $this->actingAs($admin)->post(route('admin.books.destroy', $book));

        $response->assertOk();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        Storage::disk('public')->assertMissing($coverPath);
    }
}
