<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookRentalRequest;
use App\Models\BookRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoticeCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_approving_a_rental_request_creates_a_notice_for_the_requester(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $requester = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $category = Category::query()->create(['name' => '技術書']);
        $book = new Book;
        $book->title = '承認対象書籍';
        $book->isbn = '9781234567890';
        $book->category_id = $category->id;
        $book->save();
        $rentalRequest = new BookRentalRequest;
        $rentalRequest->book_id = $book->id;
        $rentalRequest->user_id = $requester->id;
        $rentalRequest->save();

        $this->actingAs($admin)->post(route('admin.books.rentals.request.approve', $rentalRequest))
            ->assertRedirect(route('admin.books.rentals.request.index'));

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'status' => Book::STATUS_RESERVED,
        ]);
        $this->assertDatabaseHas('book_rental_requests', [
            'id' => $rentalRequest->id,
            'status' => BookRentalRequest::STATUS_APPROVED,
        ]);

        $this->assertDatabaseHas('notices', [
            'user_id' => $requester->id,
            'title' => '貸出申請が承認されました',
            'body' => '「承認対象書籍」の貸出申請を承認しました。管理者から書籍を受け取ってください。',
        ]);
    }

    public function test_changing_a_book_request_status_creates_a_notice_for_the_requester(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $requester = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $bookRequest = new BookRequest;
        $bookRequest->user_id = $requester->id;
        $bookRequest->title = '希望書籍';
        $bookRequest->reason = '業務のため';
        $bookRequest->status = BookRequest::STATUS_PENDING;
        $bookRequest->save();

        $this->actingAs($admin)->post(route('admin.book-requests.update', $bookRequest), [
            'status' => BookRequest::STATUS_PURCHASED,
            'admin_note' => '購入手配済みです。',
        ])->assertRedirect(route('admin.books.create'));

        $this->assertDatabaseHas('notices', [
            'user_id' => $requester->id,
            'title' => '書籍リクエストの対応状況が更新されました',
            'body' => "「希望書籍」の対応状況は「購入済み」です。\n\n管理者からのコメント：購入手配済みです。",
        ]);
    }
}
