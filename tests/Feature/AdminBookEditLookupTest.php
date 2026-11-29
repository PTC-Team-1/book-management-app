<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookEditLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_filter_edit_candidates_by_title(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::query()->create(['name' => '技術書']);
        $matchingBook = $this->createBook($category, 'Laravel入門', 'Taylor Otwell');
        $this->createBook($category, 'PHP実践ガイド', 'Laravel著者');

        $response = $this->actingAs($admin)->getJson(route('admin.books.edit.lookup', [
            'title' => 'Laravel',
        ]));

        $response
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $matchingBook->id)
            ->assertJsonPath('0.title', 'Laravel入門')
            ->assertJsonPath('0.url', route('admin.books.edit', ['id' => $matchingBook->id]))
            ->assertJsonPath('0.delete_url', route('admin.books.erase', ['book' => $matchingBook->id]));
    }

    public function test_an_empty_title_returns_the_ten_most_recent_books(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::query()->create(['name' => '技術書']);

        foreach (range(1, 11) as $number) {
            $this->createBook($category, "書籍 {$number}");
        }

        $response = $this->actingAs($admin)->getJson(route('admin.books.edit.lookup'));

        $response
            ->assertOk()
            ->assertJsonCount(10)
            ->assertJsonPath('0.title', '書籍 11')
            ->assertJsonMissing(['title' => '書籍 1']);
    }

    private function createBook(Category $category, string $title, ?string $author = null): Book
    {
        $book = new Book;
        $book->title = $title;
        $book->author = $author;
        $book->category_id = $category->id;
        $book->save();

        return $book;
    }
}
