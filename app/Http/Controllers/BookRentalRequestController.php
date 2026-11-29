<?php

namespace App\Http\Controllers;

use App\Constants\RentalStatus as ConstantsRentalStatus;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookRentalRequest;
use App\Models\RentalRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookRentalRequestController extends Controller
{
    // 一般社員用
    public function store(Request $request, Book $book): RedirectResponse
    {
        $request->user()->bookRentalRequests()->create([
            'book_id' => $book->id,
        ]);

        return redirect()
            ->route('books.detail', ['book' => $book->id]);
    }

    // 管理者用
    public function index()
    {
        $bookRentalRequests = BookRentalRequest::query()
            ->latest()
            ->paginate(10);

        $data = [
            'bookRentalRequests' => $bookRentalRequests
        ];

        return view('book-rental-requests.index', $data);
    }

    public function approve(Request $request, BookRentalRequest $bookRentalRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $bookRentalRequest, $activityLogger) {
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

    public function reject(Request $request, BookRentalRequest $bookRentalRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $title = $bookRentalRequest->book->title;
        $bookId = $bookRentalRequest->book_id;

        DB::transaction(function () use ($request, $bookRentalRequest, $activityLogger, $bookId): void {
            $bookRentalRequest->delete();

            $activityLogger->record(
                $request->user(),
                ActivityLog::ACTION_REJECTED,
                ActivityLog::SUBJECT_BOOK,
                $bookId,
            );
        });

        return redirect()
            ->route('admin.books.rentals.request.index')
            ->with('status', "「{$title}」の貸出申請を却下しました。");
    }
}
