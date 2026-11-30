<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookRentalRequest;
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
        $pendingCount = intdiv($requestCount, 2);
        $approvedCount = $requestCount - $pendingCount;
        $lentCount = $bookCount - $requestCount;

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseCount('book_rental_requests', $bookCount);
        $this->assertSame($pendingCount, BookRentalRequest::query()->where('status', BookRentalRequest::STATUS_PENDING)->count());
        $this->assertSame($approvedCount, BookRentalRequest::query()->where('status', BookRentalRequest::STATUS_APPROVED)->count());
        $this->assertSame($lentCount, BookRentalRequest::query()->where('status', BookRentalRequest::STATUS_LENT)->count());
        $this->assertSame($approvedCount, Book::query()->where('status', Book::STATUS_RESERVED)->count());
        $this->assertSame($lentCount, Book::query()->where('status', Book::STATUS_RENTED)->count());
    }
}
