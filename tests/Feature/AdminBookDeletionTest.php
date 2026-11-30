<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookRentalRequest;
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

        $response->assertRedirect(route('admin.books.edit'))
            ->assertSessionHas('status', '「削除対象書籍」を削除しました。');
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        Storage::disk('public')->assertMissing($coverPath);
    }

    public function test_a_book_with_rental_history_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $requester = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $category = Category::query()->create(['name' => '技術書']);
        $book = Book::query()->create([
            'title' => '貸出履歴のある書籍',
            'category_id' => $category->id,
        ]);
        BookRentalRequest::query()->create([
            'book_id' => $book->id,
            'user_id' => $requester->id,
            'status' => BookRentalRequest::STATUS_RETURNED,
        ]);

        $this->actingAs($admin)->followingRedirects()
            ->from(route('admin.books.erase', $book))
            ->post(route('admin.books.destroy', $book))
            ->assertSee('貸出申請または貸出履歴がある書籍は削除できません。');

        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}
