<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookRentalRequest;
use App\Services\ActivityLogger;
use App\Services\NoticeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookRentalController extends Controller
{
    public function index()
    {
        return view('book-rentals.index');
    }

    public function lendIndex()
    {
        return view('book-rentals.lend');
    }

    public function lendBatch(
        Request $request,
        ActivityLogger $activityLogger,
        NoticeService $noticeService,
    ): RedirectResponse {
        $validatedData = $this->validateIsbns($request, '貸出する書籍');

        $result = DB::transaction(function () use ($validatedData, $request, $activityLogger, $noticeService): array {
            $booksByIsbn = Book::query()
                ->whereIn('normalized_isbn', $validatedData['isbns'])
                ->lockForUpdate()
                ->get()
                ->keyBy('normalized_isbn');
            $rentalRequests = BookRentalRequest::query()
                ->whereIn('book_id', $booksByIsbn->pluck('id'))
                ->where('status', BookRentalRequest::STATUS_APPROVED)
                ->with('user')
                ->lockForUpdate()
                ->get()
                ->keyBy('book_id');
            $targets = [];

            foreach ($validatedData['isbns'] as $index => $isbn) {
                $book = $booksByIsbn->get($isbn);
                if (! $book) {
                    return ['error' => ["isbns.{$index}" => "ISBN「{$isbn}」の書籍が見つかりません。"]];
                }
                if ($book->status !== Book::STATUS_RESERVED) {
                    return ['error' => ["isbns.{$index}" => "「{$book->title}」は貸出準備中ではありません。"]];
                }
                $rentalRequest = $rentalRequests->get($book->id);
                if (! $rentalRequest) {
                    return ['error' => ["isbns.{$index}" => "「{$book->title}」の承認済み貸出申請が見つかりません。"]];
                }
                $targets[] = [$book, $rentalRequest];
            }

            foreach ($targets as [$book, $rentalRequest]) {
                $book->update(['status' => Book::STATUS_RENTED]);
                $rentalRequest->update(['status' => BookRentalRequest::STATUS_LENT]);
                $activityLogger->record($request->user(), ActivityLog::ACTION_LENT, ActivityLog::SUBJECT_BOOK, $book->id);
                $noticeService->create(
                    $rentalRequest->user_id,
                    '書籍の貸出が完了しました',
                    "「{$book->title}」を貸し出しました。返却時は管理者へ書籍をお渡しください。",
                );
            }

            return ['titles' => array_map(fn (array $target) => $target[0]->title, $targets)];
        });

        if (isset($result['error'])) {
            return back()->withErrors($result['error'])->withInput();
        }

        $titles = $result['titles'];
        $count = count($titles);

        return redirect()->route('admin.books.rentals.lend.index')
            ->with('status', $count === 1 ? "「{$titles[0]}」を貸し出しました。" : "{$count}冊を貸し出しました。")
            ->with('lent_book_titles', $titles);
    }

    public function returnBatch(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $validatedData = $this->validateIsbns($request, '返却する書籍');

        $result = DB::transaction(function () use ($validatedData, $request, $activityLogger): array {
            $booksByIsbn = Book::query()
                ->whereIn('normalized_isbn', $validatedData['isbns'])
                ->lockForUpdate()
                ->get()
                ->keyBy('normalized_isbn');

            $targetBooks = [];
            $rentalRequests = BookRentalRequest::query()
                ->whereIn('book_id', $booksByIsbn->pluck('id'))
                ->where('status', BookRentalRequest::STATUS_LENT)
                ->lockForUpdate()
                ->get()
                ->keyBy('book_id');

            foreach ($validatedData['isbns'] as $index => $isbn) {
                $book = $booksByIsbn->get($isbn);

                if (! $book) {
                    return ['error' => ["isbns.{$index}" => "ISBN「{$isbn}」の書籍が見つかりません。"]];
                }

                if ($book->status !== Book::STATUS_RENTED) {
                    return ['error' => ["isbns.{$index}" => "「{$book->title}」は現在貸出中ではありません。"]];
                }

                $targetBooks[] = $book;
            }

            foreach ($targetBooks as $book) {
                $book->status = Book::STATUS_AVAILABLE;
                $book->save();
                $rentalRequests->get($book->id)?->update(['status' => BookRentalRequest::STATUS_RETURNED]);

                $activityLogger->record(
                    $request->user(),
                    ActivityLog::ACTION_RETURNED,
                    ActivityLog::SUBJECT_BOOK,
                    $book->id,
                );
            }

            return ['titles' => array_map(fn (Book $book) => $book->title, $targetBooks)];
        });

        if (isset($result['error'])) {
            return back()
                ->withErrors($result['error'])
                ->withInput();
        }

        $titles = $result['titles'];
        $count = count($titles);

        return redirect()
            ->route('admin.books.rentals.return.index')
            ->with('status', $count === 1 ? "「{$titles[0]}」を返却しました。" : "{$count}冊を返却しました。")
            ->with('returned_book_titles', $titles);
    }

    private function validateIsbns(Request $request, string $action): array
    {
        $isbns = $request->input('isbns');
        if (is_array($isbns)) {
            $request->merge(['isbns' => array_map(
                static fn ($isbn) => is_string($isbn) ? Book::normalizeIsbn($isbn) ?? '' : $isbn,
                $isbns,
            )]);
        }

        return $request->validate([
            'isbns' => ['required', 'array', 'min:1', 'max:10'],
            'isbns.*' => ['required', 'string', 'max:20', 'regex:/\A(?:\d{13}|\d{9}[\dX])\z/', 'distinct'],
        ], [
            'isbns.required' => "{$action}のISBNを読み取ってください。",
            'isbns.min' => "{$action}のISBNを読み取ってください。",
            'isbns.max' => '一度に処理できるのは10冊までです。',
            'isbns.*.required' => 'ISBNを入力してください。',
            'isbns.*.regex' => 'ISBNの形式が正しくありません。',
            'isbns.*.distinct' => '同じISBNが一覧に複数あります。',
        ]);
    }
}
