<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->from(route('admin.users.edit'))
            ->post(route('admin.users.destroy'), ['id' => $admin->id]);

        $response
            ->assertRedirect(route('admin.users.edit'))
            ->assertSessionHasErrors(['id' => '自分自身を削除することはできません。']);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
