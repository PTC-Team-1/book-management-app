<?php

namespace Tests\Feature;

use App\Models\BookRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookRequestStatusFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_filter_book_requests_by_status(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $this->createBookRequest($user, '未確認のリクエスト', BookRequest::STATUS_PENDING);
        $this->createBookRequest($user, '見送りのリクエスト', BookRequest::STATUS_DECLINED);

        $this->actingAs($user)
            ->get(route('book-requests.index', ['status' => BookRequest::STATUS_DECLINED]))
            ->assertOk()
            ->assertSee('見送りのリクエスト')
            ->assertDontSee('未確認のリクエスト')
            ->assertSee('見送り', false);
    }

    public function test_a_status_filter_returns_only_the_list_html_for_an_async_request(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $this->createBookRequest($user, '検討中のリクエスト', BookRequest::STATUS_REVIEWING);

        $this->actingAs($user)
            ->getJson(route('book-requests.index', ['status' => BookRequest::STATUS_REVIEWING]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('html', fn (string $html) => str_contains($html, '検討中のリクエスト'));
    }

    private function createBookRequest(User $user, string $title, string $status): void
    {
        $bookRequest = new BookRequest;
        $bookRequest->user_id = $user->id;
        $bookRequest->title = $title;
        $bookRequest->reason = '業務で使用します。';
        $bookRequest->status = $status;
        $bookRequest->save();
    }
}
