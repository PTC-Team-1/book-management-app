<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookRentalRequest;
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

    public function test_an_approved_book_is_returned_as_a_lending_candidate(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $requester = User::factory()->create(['role' => User::ROLE_GENERAL, 'name' => '申請者']);
        $book = $this->createBook('9781234567890', Book::STATUS_RESERVED);
        BookRentalRequest::query()->create([
            'book_id' => $book->id,
            'user_id' => $requester->id,
            'status' => BookRentalRequest::STATUS_APPROVED,
        ]);

        $this->actingAs($admin)->getJson(route('admin.books.isbn-lookup', [
            'isbn' => '9781234567890',
            'mode' => 'lend',
        ]))->assertOk()
            ->assertJsonPath('id', $book->id)
            ->assertJsonPath('user_name', '申請者');
    }

    public function test_an_existing_isbn_cannot_be_looked_up_for_registration(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->createBook('9781234567890', Book::STATUS_AVAILABLE);

        $response = $this->actingAs($admin)->getJson(route('admin.books.isbn-lookup', [
            'isbn' => '978-1234567890',
        ]));

        $response
            ->assertConflict()
            ->assertJsonPath('message', 'このISBNはすでに登録されています。');
    }

    public function test_an_existing_isbn_cannot_be_registered_from_the_single_book_form(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = $this->createBook('9781234567890', Book::STATUS_AVAILABLE);

        $response = $this->actingAs($admin)->post(route('admin.books.store'), [
            'title' => '別の書名',
            'isbn' => '978-1234567890',
            'category_id' => $book->category_id,
        ]);

        $response
            ->assertRedirect()
            ->assertSessionHasErrors(['isbn' => 'このISBNはすでに登録されています。']);
    }

    public function test_an_existing_isbn_cannot_be_assigned_during_book_editing(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $existingBook = $this->createBook('9781234567890', Book::STATUS_AVAILABLE);
        $book = $this->createBook('9780987654321', Book::STATUS_AVAILABLE);

        $response = $this->actingAs($admin)->post(route('admin.books.update', $book), [
            'title' => $book->title,
            'isbn' => '978-1234567890',
            'category_id' => $book->category_id,
        ]);

        $response
            ->assertRedirect()
            ->assertSessionHasErrors(['isbn' => 'このISBNはすでに登録されています。']);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'normalized_isbn' => '9780987654321',
        ]);
        $this->assertDatabaseHas('books', ['id' => $existingBook->id]);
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
