<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserEditSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_search_users_by_id(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $target = User::factory()->create(['name' => '対象社員', 'role' => User::ROLE_GENERAL]);
        $other = User::factory()->create(['name' => '別の社員', 'role' => User::ROLE_GENERAL]);

        $response = $this->actingAs($admin)->getJson(route('admin.users.edit.lookup', [
            'search_key' => 'id',
            'keyword' => $target->id,
        ]));

        $response
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $target->id)
            ->assertJsonPath('0.name', '対象社員');
    }

    public function test_an_admin_can_search_users_by_name(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        User::factory()->create(['name' => '山田太郎', 'role' => User::ROLE_GENERAL]);
        User::factory()->create(['name' => '山田花子', 'role' => User::ROLE_GENERAL]);
        User::factory()->create(['name' => '佐藤次郎', 'role' => User::ROLE_GENERAL]);

        $response = $this->actingAs($admin)->getJson(route('admin.users.edit.lookup', [
            'search_key' => 'name',
            'keyword' => '山田',
        ]));

        $response
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.name', '山田花子')
            ->assertJsonPath('1.name', '山田太郎');
    }
}
