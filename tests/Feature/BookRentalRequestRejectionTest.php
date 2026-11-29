<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookRentalRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookRentalRequestRejectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_reject_a_rental_request(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $requester = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $category = Category::query()->create(['name' => '技術書']);
        $book = new Book;
        $book->title = '却下対象書籍';
        $book->category_id = $category->id;
        $book->save();
        $rentalRequest = new BookRentalRequest;
        $rentalRequest->book_id = $book->id;
        $rentalRequest->user_id = $requester->id;
        $rentalRequest->save();

        $response = $this->actingAs($admin)->post(route('admin.books.rentals.request.reject', [
            'bookRentalRequest' => $rentalRequest,
        ]));

        $response
            ->assertRedirect(route('admin.books.rentals.request.index'))
            ->assertSessionHas('status', '「却下対象書籍」の貸出申請を却下しました。');
        $this->assertDatabaseHas('book_rental_requests', [
            'id' => $rentalRequest->id,
            'status' => BookRentalRequest::STATUS_REJECTED,
        ]);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'status' => Book::STATUS_AVAILABLE,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => ActivityLog::ACTION_REJECTED,
            'subject_type' => ActivityLog::SUBJECT_BOOK,
            'subject_id' => $book->id,
        ]);
        $this->assertDatabaseHas('notices', [
            'user_id' => $requester->id,
            'title' => '貸出申請が却下されました',
            'body' => '「却下対象書籍」の貸出申請は却下されました。',
        ]);
    }
}
