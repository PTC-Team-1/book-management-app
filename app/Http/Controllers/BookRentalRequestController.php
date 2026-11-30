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

            if (! $lockedBook->hasLendableIsbn()) {
                return ['created' => false, 'message' => '貸出にはISBNの登録が必要です。'];
            }

            if (! $lockedBook->isAvailable()) {
                return ['created' => false, 'message' => 'この書籍は現在貸出中です。'];
            }

            if ($lockedBook->bookRentalRequests()->active()->exists()) {
                return ['created' => false, 'message' => 'この書籍にはすでに貸出申請があります。'];
            }

            $request->user()->bookRentalRequests()->create([
                'book_id' => $lockedBook->id,
                'status' => BookRentalRequest::STATUS_PENDING,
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
            ->where('status', BookRentalRequest::STATUS_PENDING)
            ->with(['book', 'user'])
            ->latest()
            ->paginate(10);

        $data = [
            'bookRentalRequests' => $bookRentalRequests,
        ];

        return view('book-rental-requests.index', $data);
    }

    public function approve(
        Request $request,
        BookRentalRequest $bookRentalRequest,
        ActivityLogger $activityLogger,
        NoticeService $noticeService,
    ): RedirectResponse {
        $result = DB::transaction(function () use ($request, $bookRentalRequest, $activityLogger, $noticeService) {
            $rentalRequest = BookRentalRequest::query()
                ->whereKey($bookRentalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();
            $book = Book::query()
                ->whereKey($rentalRequest->book_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $book->hasLendableIsbn()) {
                return ['approved' => false, 'error' => '承認するには書籍のISBNを登録してください。'];
            }

            if ($rentalRequest->status !== BookRentalRequest::STATUS_PENDING || ! $book->isAvailable()) {
                return [
                    'approved' => false,
                    'error' => "「{$book->title}」の貸出申請は承認できませんでした。",
                ];
            }

            $book->update([
                'status' => Book::STATUS_RESERVED,
            ]);

            $rentalRequest->update(['status' => BookRentalRequest::STATUS_APPROVED]);
            $activityLogger->record(
                $request->user(),
                ActivityLog::ACTION_APPROVED,
                ActivityLog::SUBJECT_BOOK,
                $book->id,
            );
            $noticeService->create(
                $rentalRequest->user_id,
                '貸出申請が承認されました',
                "「{$book->title}」の貸出申請を承認しました。管理者から書籍を受け取ってください。",
            );

            return [
                'approved' => true,
                'title' => $book->title,
            ];
        });

        if (! $result['approved']) {
            return redirect()
                ->route('admin.books.rentals.request.index')
                ->with('error', $result['error']);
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
    ): RedirectResponse {
        $result = DB::transaction(function () use ($request, $bookRentalRequest, $activityLogger, $noticeService): array {
            $rentalRequest = BookRentalRequest::query()
                ->with('book')
                ->whereKey($bookRentalRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($rentalRequest->status !== BookRentalRequest::STATUS_PENDING) {
                return ['rejected' => false, 'title' => $rentalRequest->book->title];
            }

            $title = $rentalRequest->book->title;
            $bookId = $rentalRequest->book_id;
            $rentalRequest->update(['status' => BookRentalRequest::STATUS_REJECTED]);

            $activityLogger->record(
                $request->user(),
                ActivityLog::ACTION_REJECTED,
                ActivityLog::SUBJECT_BOOK,
                $bookId,
            );
            $noticeService->create(
                $rentalRequest->user_id,
                '貸出申請が却下されました',
                "「{$title}」の貸出申請は却下されました。",
            );

            return ['rejected' => true, 'title' => $title];
        });

        if (! $result['rejected']) {
            return redirect()
                ->route('admin.books.rentals.request.index')
                ->with('error', "「{$result['title']}」の貸出申請はすでに処理済みです。");
        }

        return redirect()
            ->route('admin.books.rentals.request.index')
            ->with('status', "「{$result['title']}」の貸出申請を却下しました。");
    }
}
