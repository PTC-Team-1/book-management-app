<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookRentalRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)
            ->from(route('admin.users.delete.confirm'))
            ->followingRedirects()
            ->post(route('admin.users.destroy'), ['id' => $admin->id]);

        $response
            ->assertOk()
            ->assertViewIs('users.edit')
            ->assertViewHas('users')
            ->assertSee('自分自身を削除することはできません。');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_an_admin_cannot_delete_a_user_with_rental_history(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $category = Category::query()->create(['name' => '技術書']);
        $book = Book::query()->create([
            'title' => '貸出履歴のある書籍',
            'category_id' => $category->id,
        ]);
        BookRentalRequest::query()->create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'status' => BookRentalRequest::STATUS_RETURNED,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users.edit'))
            ->post(route('admin.users.destroy'), ['id' => $user->id])
            ->assertRedirect(route('admin.users.edit'))
            ->assertSessionHasErrors(['id' => '貸出申請または貸出履歴がある社員は削除できません。']);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}
