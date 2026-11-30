<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_keep_their_own_email_address_when_updated(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create([
            'email' => 'employee@example.com',
            'role' => User::ROLE_GENERAL,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.users.update'), [
            'id' => $user->id,
            'name' => '更新後の社員名',
            'email' => 'employee@example.com',
            'role' => User::ROLE_GENERAL,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => '更新後の社員名',
            'email' => 'employee@example.com',
        ]);
    }

    public function test_a_user_cannot_be_updated_to_another_users_email_address(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $otherUser = User::factory()->create([
            'email' => 'already-used@example.com',
            'role' => User::ROLE_GENERAL,
        ]);

        $response = $this->actingAs($admin)->from(route('admin.users.edit', ['id' => $user->id]))
            ->post(route('admin.users.update'), [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $otherUser->email,
                'role' => User::ROLE_GENERAL,
            ]);

        $response
            ->assertRedirect(route('admin.users.edit', ['id' => $user->id]))
            ->assertSessionHasErrors(['email' => 'このメールアドレスはすでに登録されています。']);
    }

    public function test_the_last_admin_cannot_be_changed_to_a_general_user(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->from(route('admin.users.edit', ['id' => $admin->id]))
            ->post(route('admin.users.update'), [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => User::ROLE_GENERAL,
            ])
            ->assertRedirect(route('admin.users.edit', ['id' => $admin->id]))
            ->assertSessionHasErrors(['role' => '最後の管理者を一般社員へ変更することはできません。']);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => User::ROLE_ADMIN]);
    }
}
