<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookRentalRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\NoticeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookRentalRequestController extends Controller
{
    // 一般社員用
    public function store(Request $request, Book $book): RedirectResponse
    {
        abort_unless($request->user()->role === User::ROLE_GENERAL, 403);

        $result = DB::transaction(function () use ($book, $request): array {
            $lockedBook = Book::query()
                ->whereKey($book->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedBook->isAvailable()) {
                return ['created' => false, 'message' => 'この書籍は現在貸出中です。'];
            }

            if ($lockedBook->bookRentalRequests()->exists()) {
                return ['created' => false, 'message' => 'この書籍にはすでに貸出申請があります。'];
            }

            $request->user()->bookRentalRequests()->create([
                'book_id' => $lockedBook->id,
                'status' => 'pending',
            ]);

            return ['created' => true, 'message' => '貸出申請を送信しました。'];
        });

        return redirect()
            ->route('books.detail', ['book' => $book->id])
            ->with($result['created'] ? 'status' : 'error', $result['message']);
    }

    // 管理者用
    public function index()
    {
        $bookRentalRequests = BookRentalRequest::query()
            ->with(['book', 'user'])
            ->latest()
            ->paginate(10);

        $data = [
            'bookRentalRequests' => $bookRentalRequests
        ];

        return view('book-rental-requests.index', $data);
    }

    public function approve(
        Request $request,
        BookRentalRequest $bookRentalRequest,
        ActivityLogger $activityLogger,
        NoticeService $noticeService,
    ): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $bookRentalRequest, $activityLogger, $noticeService) {
            $book = Book::query()
                ->whereKey($bookRentalRequest->book_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $book->isAvailable()) {
                return [
                    'approved' => false,
                    'title' => $book->title,
                ];
            }

            $book->update([
                'status' => Book::STATUS_RENTED,
            ]);

            $bookRentalRequest->delete();
            $activityLogger->record(
                $request->user(),
                ActivityLog::ACTION_APPROVED,
                ActivityLog::SUBJECT_BOOK,
                $book->id,
            );
            $noticeService->create(
                $bookRentalRequest->user_id,
                '貸出申請が承認されました',
                "「{$book->title}」の貸出申請が承認されました。",
            );

            return [
                'approved' => true,
                'title' => $book->title,
            ];
        });

        if (! $result['approved']) {
            return redirect()
                ->route('admin.books.rentals.request.index')
                ->with('status', "「{$result['title']}」はすでに貸出中のため、承認できませんでした。");
        }

        return redirect()
            ->route('admin.books.rentals.request.index')
            ->with('status', "「{$result['title']}」の貸出申請を承認しました。");
    }

    public function reject(
        Request $request,
        BookRentalRequest $bookRentalRequest,
        ActivityLogger $activityLogger,
        NoticeService $noticeService,
    ): RedirectResponse
    {
        $title = $bookRentalRequest->book->title;
        $bookId = $bookRentalRequest->book_id;

        DB::transaction(function () use ($request, $bookRentalRequest, $activityLogger, $noticeService, $bookId, $title): void {
            $bookRentalRequest->delete();

            $activityLogger->record(
                $request->user(),
                ActivityLog::ACTION_REJECTED,
                ActivityLog::SUBJECT_BOOK,
                $bookId,
            );
            $noticeService->create(
                $bookRentalRequest->user_id,
                '貸出申請が却下されました',
                "「{$title}」の貸出申請は却下されました。",
            );
        });

        return redirect()
            ->route('admin.books.rentals.request.index')
            ->with('status', "「{$title}」の貸出申請を却下しました。");
    }
}
