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
}
