<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookRentalRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookLendingBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_lend_an_approved_book(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $requester = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $book = $this->createBook(Book::STATUS_RESERVED);
        $rentalRequest = BookRentalRequest::query()->create([
            'book_id' => $book->id,
            'user_id' => $requester->id,
            'status' => BookRentalRequest::STATUS_APPROVED,
        ]);

        $this->actingAs($admin)->post(route('admin.books.rentals.lend.batch-store'), [
            'isbns' => ['978-1234567890'],
        ])->assertRedirect(route('admin.books.rentals.lend.index'))
            ->assertSessionHas('status', '「貸出確定対象書籍」を貸し出しました。');

        $this->assertDatabaseHas('books', ['id' => $book->id, 'status' => Book::STATUS_RENTED]);
        $this->assertDatabaseHas('book_rental_requests', [
            'id' => $rentalRequest->id,
            'status' => BookRentalRequest::STATUS_LENT,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => ActivityLog::ACTION_LENT, 'subject_id' => $book->id]);
        $this->assertDatabaseHas('notices', [
            'user_id' => $requester->id,
            'title' => '書籍の貸出が完了しました',
        ]);
    }

    public function test_a_book_that_is_not_reserved_cannot_be_lent(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $book = $this->createBook(Book::STATUS_AVAILABLE);

        $this->actingAs($admin)->from(route('admin.books.rentals.lend.index'))
            ->post(route('admin.books.rentals.lend.batch-store'), ['isbns' => ['9781234567890']])
            ->assertRedirect(route('admin.books.rentals.lend.index'))
            ->assertSessionHasErrors(['isbns.0' => '「貸出確定対象書籍」は貸出準備中ではありません。']);
    }

    public function test_lending_by_id_is_rejected_and_existing_loans_can_be_returned_by_id(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $requester = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $book = $this->createBook(Book::STATUS_RESERVED);
        $book->update(['isbn' => null]);
        $loan = BookRentalRequest::create([
            'book_id' => $book->id,
            'user_id' => $requester->id,
            'status' => BookRentalRequest::STATUS_APPROVED,
        ]);

        $this->actingAs($admin);
        $this->get(route('admin.books.rentals.lend.index'))->assertOk()->assertDontSee('name="book_id"', false);
        $this->post(route('admin.books.rentals.lend.batch-store'), ['book_id' => $book->id])
            ->assertSessionHasErrors(['isbns']);
        $this->assertSame(Book::STATUS_RESERVED, $book->fresh()->status);

        $book->update(['status' => Book::STATUS_RENTED]);
        $loan->update(['status' => BookRentalRequest::STATUS_LENT]);
        $this->post(route('admin.books.rentals.return.batch-store'), ['book_id' => $book->id])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.books.rentals.return.index'));

        $this->assertSame(Book::STATUS_AVAILABLE, $book->fresh()->status);
        $this->assertSame(BookRentalRequest::STATUS_RETURNED, $loan->fresh()->status);
    }

    private function createBook(string $status): Book
    {
        $category = Category::query()->firstOrCreate(['name' => '技術書']);
        $book = new Book;
        $book->title = '貸出確定対象書籍';
        $book->isbn = '9781234567890';
        $book->status = $status;
        $book->category_id = $category->id;
        $book->save();

        return $book;
    }
}
