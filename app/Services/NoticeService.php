<?php

namespace App\Services;

use App\Models\Notice;

class NoticeService
{
    public function create(int $userId, string $title, string $body): Notice
    {
        $notice = new Notice;
        $notice->user_id = $userId;
        $notice->title = $title;
        $notice->body = $body;
        $notice->save();

        return $notice;
    }
}
