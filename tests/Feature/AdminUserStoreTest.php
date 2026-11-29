<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_create_a_user(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => '新規社員',
            'email' => 'new-user@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_GENERAL,
        ]);

        $response->assertOk()->assertViewIs('users.store');
        $user = User::query()->where('email', 'new-user@example.com')->firstOrFail();
        $this->assertSame('新規社員', $user->name);
        $this->assertSame(User::ROLE_GENERAL, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_validation_errors_are_returned_in_japanese(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->from(route('admin.users.create'))->post(route('admin.users.store'), [
            'name' => '',
            'email' => 'invalid-email',
            'password' => 'short',
            'password_confirmation' => 'different',
            'role' => 'invalid',
        ]);

        $response
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors([
                'name' => '社員名を入力してください。',
                'email' => 'メールアドレスの形式が正しくありません。',
                'password' => 'パスワードは8文字以上で入力してください。',
                'role' => '権限の値が正しくありません。',
            ]);
    }
}
