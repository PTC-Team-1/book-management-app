<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBookBatchStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_batch_registration_message_includes_the_first_book_title_and_remaining_count(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::query()->create(['name' => '技術書']);

        $this->actingAs($admin)
            ->post(route('admin.books.batch-store'), [
                'books' => [
                    [
                        'isbn' => '9781234567890',
                        'title' => '一冊目の書籍',
                        'category_id' => $category->id,
                    ],
                    [
                        'isbn' => '9780987654321',
                        'title' => '二冊目の書籍',
                        'category_id' => $category->id,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.books.create'))
            ->assertSessionHas('status', '「一冊目の書籍」と、ほか1冊を登録しました。');
    }
}
