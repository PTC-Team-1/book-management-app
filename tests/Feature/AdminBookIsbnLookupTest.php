<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookIsbnLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_rented_book_is_returned_as_a_return_candidate(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = $this->createBook('9781234567890', Book::STATUS_RENTED);

        $response = $this->actingAs($admin)->getJson(route('admin.books.isbn-lookup', [
            'isbn' => '978-1234567890',
            'mode' => 'return',
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('id', $book->id)
            ->assertJsonPath('title', '返却対象書籍');
    }

    public function test_a_book_missing_from_the_database_returns_a_not_found_error(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->getJson(route('admin.books.isbn-lookup', [
            'isbn' => '9781234567890',
            'mode' => 'return',
        ]));

        $response
            ->assertNotFound()
            ->assertJsonPath('message', 'このISBNの書籍は登録されていません。');
    }

    public function test_a_book_that_is_not_rented_cannot_be_added_as_a_return_candidate(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createBook('9781234567890', Book::STATUS_AVAILABLE);

        $response = $this->actingAs($admin)->getJson(route('admin.books.isbn-lookup', [
            'isbn' => '9781234567890',
            'mode' => 'return',
        ]));

        $response
            ->assertUnprocessable()
            ->assertJsonPath('message', 'この書籍は現在貸出中ではありません。');
    }

    private function createBook(string $isbn, string $status): Book
    {
        $category = Category::query()->firstOrCreate(['name' => '技術書']);
        $book = new Book;
        $book->title = '返却対象書籍';
        $book->isbn = $isbn;
        $book->status = $status;
        $book->category_id = $category->id;
        $book->save();

        return $book;
    }
}
