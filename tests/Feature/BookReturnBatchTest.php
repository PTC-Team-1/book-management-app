<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookReturnBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_single_return_shows_the_book_title_in_the_message(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = $this->createBook(Book::STATUS_RENTED);

        $this->actingAs($admin)
            ->followingRedirects()
            ->post(route('admin.books.rentals.return.batch-store'), ['isbns' => [$book->isbn]])
            ->assertOk()
            ->assertSee('「返却対象書籍」を返却しました。');
    }

    public function test_an_admin_can_return_multiple_books_and_see_their_titles(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = $this->createBook(Book::STATUS_RENTED);
        $secondBook = $book->replicate()->fill([
            'title' => 'もう一冊の書籍',
            'isbn' => '9781234567891',
        ]);
        $secondBook->save();

        $response = $this->actingAs($admin)
            ->followingRedirects()
            ->post(route('admin.books.rentals.return.batch-store'), [
                'isbns' => ['978-1234567890', $secondBook->isbn],
            ]);

        $response
            ->assertOk()
            ->assertViewIs('book-rentals.index')
            ->assertSee('2冊を返却しました。')
            ->assertSeeInOrder(['<li>返却対象書籍</li>', '<li>もう一冊の書籍</li>'], false);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'status' => Book::STATUS_AVAILABLE,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => ActivityLog::ACTION_RETURNED,
            'subject_id' => $book->id,
        ]);
    }

    public function test_a_book_that_is_not_rented_is_not_returned(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = $this->createBook(Book::STATUS_AVAILABLE);

        $response = $this->actingAs($admin)->from(route('admin.books.rentals.return.index'))
            ->post(route('admin.books.rentals.return.batch-store'), [
                'isbns' => ['9781234567890'],
            ]);

        $response
            ->assertRedirect(route('admin.books.rentals.return.index'))
            ->assertSessionHasErrors(['isbns.0' => '「返却対象書籍」は現在貸出中ではありません。']);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'status' => Book::STATUS_AVAILABLE,
        ]);
    }

    private function createBook(string $status): Book
    {
        $category = Category::query()->firstOrCreate(['name' => '技術書']);
        $book = new Book;
        $book->title = '返却対象書籍';
        $book->isbn = '9781234567890';
        $book->status = $status;
        $book->category_id = $category->id;
        $book->save();

        return $book;
    }
}
