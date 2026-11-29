<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoticeAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_only_sees_their_own_notices_in_the_index(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_GENERAL]);
        $otherUser = User::factory()->create(['role' => User::ROLE_GENERAL]);

        $ownNotice = new Notice;
        $ownNotice->user_id = $user->id;
        $ownNotice->title = '自分宛てのお知らせ';
        $ownNotice->body = '自分だけが閲覧できる内容です。';
        $ownNotice->save();

        $otherNotice = new Notice;
        $otherNotice->user_id = $otherUser->id;
        $otherNotice->title = '他ユーザー宛てのお知らせ';
        $otherNotice->body = '他ユーザーだけが閲覧できる内容です。';
        $otherNotice->save();

        $response = $this->actingAs($user)->get(route('notices.index'));

        $response
            ->assertOk()
            ->assertSee('自分宛てのお知らせ')
            ->assertDontSee('他ユーザー宛てのお知らせ');
    }
}
