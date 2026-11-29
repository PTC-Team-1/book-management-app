<?php

namespace App\Http\Controllers;

use App\Models\BookRequest;
use App\Services\NoticeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminBookRequestController extends Controller
{
    public function index(): View
    {
        $bookRequests = BookRequest::query()
            ->with('user')
            ->withCount('likes')
            ->latest()
            ->paginate(10);

        $data = [
            'bookRequests' =>  $bookRequests,
            'statuses' => BookRequest::STATUSES,
        ];

        return view('book-requests.admin.index', $data);
    }

    public function update(Request $request, BookRequest $bookRequest, NoticeService $noticeService): RedirectResponse
    {
        $validatedData = $request->validate([
            'status' => ['required', Rule::in(array_keys(BookRequest::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $result = DB::transaction(function () use ($bookRequest, $validatedData, $noticeService): array {
            $lockedBookRequest = BookRequest::query()
                ->whereKey($bookRequest->id)
                ->lockForUpdate()
                ->firstOrFail();
            $statusChanged = $lockedBookRequest->status !== $validatedData['status'];

            $lockedBookRequest->update([
                'status' => $validatedData['status'],
                'admin_note' => $validatedData['admin_note'] ?? null,
            ]);

            if ($statusChanged) {
                $statusLabel = BookRequest::STATUSES[$lockedBookRequest->status];
                $body = "「{$lockedBookRequest->title}」の対応状況は「{$statusLabel}」です。";
                if ($lockedBookRequest->admin_note) {
                    $body .= "\n\n管理者からのコメント：{$lockedBookRequest->admin_note}";
                }

                $noticeService->create(
                    $lockedBookRequest->user_id,
                    '書籍リクエストの対応状況が更新されました',
                    $body,
                );
            }

            return [
                'purchased' => $lockedBookRequest->isPurchased(),
            ];
        });
        
        if ($result['purchased']) {
            return redirect()
                ->route('admin.books.create');
        }

        return redirect()
            ->route('admin.book-requests.index')
            ->with('status', 'リクエストの対応状況を更新しました。');
    }
}
