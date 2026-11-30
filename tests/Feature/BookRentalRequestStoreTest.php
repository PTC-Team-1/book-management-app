<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookRentalRequestStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_general_user_can_create_one_rental_request_for_an_available_book(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $book = $this->createBook();

        $response = $this->actingAs($user)->post(route('books.rentals.request.store', $book));

        $response
            ->assertRedirect(route('books.detail', $book))
            ->assertSessionHas('status', '貸出申請を送信しました。');
        $this->assertDatabaseHas('book_rental_requests', [
            'book_id' => $book->id,
            'user_id' => $user->id,
            'status' => 'pending',
        ]);
    }

    public function test_a_duplicate_rental_request_is_rejected(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $book = $this->createBook();

        $this->actingAs($user)->post(route('books.rentals.request.store', $book));
        $response = $this->actingAs($user)->post(route('books.rentals.request.store', $book));

        $response
            ->assertRedirect(route('books.detail', $book))
            ->assertSessionHas('error', 'この書籍にはすでに貸出申請があります。');
        $this->assertDatabaseCount('book_rental_requests', 1);
    }

    public function test_an_admin_cannot_create_a_rental_request(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = $this->createBook();

        $this->actingAs($admin)
            ->post(route('books.rentals.request.store', $book))
            ->assertForbidden();
    }

    private function createBook(): Book
    {
        $category = Category::query()->firstOrCreate(['name' => '技術書']);
        $book = new Book;
        $book->title = '貸出申請対象書籍';
        $book->isbn = '9781234567890';
        $book->category_id = $category->id;
        $book->save();

        return $book;
    }
}
