<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookRentalController extends Controller
{
    public function index()
    {
        return view('book-rentals.index');
    }

    public function returnBatch(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $isbns = $request->input('isbns');
        if (is_array($isbns)) {
            $request->merge([
                'isbns' => array_map(
                    static fn($isbn) => is_string($isbn)
                        ? Book::normalizeIsbn($isbn) ?? ''
                        : $isbn,
                    $isbns
                ),
            ]);
        }

        $validatedData = $request->validate([
            'isbns' => ['required', 'array', 'min:1', 'max:10'],
            'isbns.*' => ['required', 'string', 'max:20', 'regex:/\A(?:\d{13}|\d{9}[\dX])\z/', 'distinct'],
        ], [
            'isbns.required' => '返却する書籍のISBNを読み取ってください。',
            'isbns.min' => '返却する書籍のISBNを読み取ってください。',
            'isbns.max' => '一度に返却できるのは10冊までです。',
            'isbns.*.required' => 'ISBNを入力してください。',
            'isbns.*.regex' => 'ISBNの形式が正しくありません。',
            'isbns.*.distinct' => '同じISBNが一覧に複数あります。',
        ]);

        $result = DB::transaction(function () use ($validatedData, $request, $activityLogger): array {
            $booksByIsbn = Book::query()
                ->whereIn('normalized_isbn', $validatedData['isbns'])
                ->lockForUpdate()
                ->get()
                ->keyBy('normalized_isbn');

            $targetBooks = [];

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

                $activityLogger->record(
                    $request->user(),
                    ActivityLog::ACTION_RETURNED,
                    ActivityLog::SUBJECT_BOOK,
                    $book->id,
                );
            }

            return ['count' => count($targetBooks)];
        });

        if (isset($result['error'])) {
            return back()
                ->withErrors($result['error'])
                ->withInput();
        }

        return redirect()
            ->route('admin.books.rentals.return.index')
            ->with('status', $result['count'] . '冊を返却しました。');
    }
}
