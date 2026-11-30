<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookRentalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalLifecycleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_rental_data_matches_the_book_statuses(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseCount('book_rental_requests', 100);
        $this->assertSame(25, BookRentalRequest::query()->where('status', BookRentalRequest::STATUS_PENDING)->count());
        $this->assertSame(25, BookRentalRequest::query()->where('status', BookRentalRequest::STATUS_APPROVED)->count());
        $this->assertSame(50, BookRentalRequest::query()->where('status', BookRentalRequest::STATUS_LENT)->count());
        $this->assertSame(25, Book::query()->where('status', Book::STATUS_RESERVED)->count());
        $this->assertSame(50, Book::query()->where('status', Book::STATUS_RENTED)->count());
    }
}
