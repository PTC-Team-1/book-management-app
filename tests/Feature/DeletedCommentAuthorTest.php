<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeletedCommentAuthorTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_comment_with_a_deleted_author_can_be_viewed_by_an_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $author = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $category = Category::query()->create(['name' => '技術書']);
        $book = new Book;
        $book->title = 'コメント対象書籍';
        $book->category_id = $category->id;
        $book->save();
        $comment = new Comment;
        $comment->book_id = $book->id;
        $comment->user_id = $author->id;
        $comment->content = '削除済み投稿者のコメント';
        $comment->rating = 5;
        $comment->save();

        $author->delete();

        $response = $this->actingAs($admin)->get(route('books.detail', $book));

        $response
            ->assertOk()
            ->assertSee('退職済み社員')
            ->assertSee('削除済み投稿者のコメント');
        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'user_id' => null,
        ]);
    }
}
