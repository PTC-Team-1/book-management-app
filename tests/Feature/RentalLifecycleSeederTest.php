<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookRentalRequest;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalLifecycleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_rental_data_matches_the_book_statuses(): void
    {
        $this->seed();

        $bookCount = count(BookSeeder::titles());
        $requestCount = intdiv($bookCount, 2);
        $availableCount = intdiv($requestCount, 2);
        $approvedCount = $requestCount - $availableCount;
        $lentCount = $bookCount - $requestCount;

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseCount('book_rental_requests', $approvedCount + $lentCount);
        $this->assertDatabaseMissing('book_rental_requests', ['status' => BookRentalRequest::STATUS_PENDING]);
        $this->assertSame($availableCount, Book::query()->where('status', Book::STATUS_AVAILABLE)->count());
        $this->assertSame($approvedCount, BookRentalRequest::query()->where('status', BookRentalRequest::STATUS_APPROVED)->count());
        $this->assertSame($lentCount, BookRentalRequest::query()->where('status', BookRentalRequest::STATUS_LENT)->count());
        $this->assertSame($approvedCount, Book::query()->where('status', Book::STATUS_RESERVED)->count());
        $this->assertSame($lentCount, Book::query()->where('status', Book::STATUS_RENTED)->count());
    }

    public function test_reseeding_preserves_a_returned_book_and_its_request_button(): void
    {
        $this->withoutVite();
        $this->seed();

        $rental = BookRentalRequest::query()->where('status', BookRentalRequest::STATUS_LENT)->firstOrFail();
        $book = $rental->book;
        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.books.rentals.return.batch-store'), ['isbns' => [$book->isbn]])
            ->assertSessionHasNoErrors();

        $this->seed();

        $this->assertSame(Book::STATUS_AVAILABLE, $book->refresh()->status);
        $this->assertSame(BookRentalRequest::STATUS_RETURNED, $rental->refresh()->status);
        $this->assertSame(1, $book->bookRentalRequests()->count());

        $requestUrl = route('books.rentals.request.store', $book);
        $this->actingAs($rental->user)->get(route('books.detail', $book))
            ->assertOk()
            ->assertSee('action="'.$requestUrl.'"', false)
            ->assertDontSee('貸出申請中');
    }
}
