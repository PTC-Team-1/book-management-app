<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
                        ? strtoupper(preg_replace('/[\s-]+/', '', trim($isbn)) ?? '')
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

        // DB内のISBN（ハイフン・空白除去）と照合するために全対象ISBNの書籍を取得
        $booksByIsbn = Book::query()
            ->whereNotNull('isbn')
            ->whereRaw(
                "UPPER(REPLACE(REPLACE(isbn, '-', ''), ' ', '')) IN (" . implode(',', array_fill(0, count($validatedData['isbns']), '?')) . ')',
                $validatedData['isbns']
            )
            ->get()
            ->keyBy(static fn(Book $book) => strtoupper(preg_replace('/[\s-]+/', '', (string) $book->isbn) ?? ''));

        $targetBooks = [];

        foreach ($validatedData['isbns'] as $index => $isbn) {
            /** @var \APP\Models\Book | null $book */
            $book = $booksByIsbn->get($isbn);

            if (!$book) {
                return back()
                    ->withErrors(["isbns.{$index}" => "ISBN「{$isbn}」の書籍が見つかりません。"])
                    ->withInput();
            }

            if ((int) $book->status !== ConstantsRentalStatus::RENTED) {
                return back()
                    ->withErrors(["isbns.{$index}" => "「{$book->title}」は現在貸出中ではありません。"])
                    ->withInput();
            }

            $targetBooks[$index] = $book;
        }

        DB::transaction(function () use ($targetBooks, $request, $activityLogger): void {
            foreach ($targetBooks as $book) {
                $book->rental_status_id = ConstantsRentalStatus::AVAILABLE;
                $book->save();

                // 必要に応じて貸出中レコード（rental_requests 等）を削除または完了状態にする場合
                RentalRequest::query()
                    ->where('book_id', $book->id)
                    ->delete();

                $activityLogger->record(
                    $request->user(),
                    ActivityLog::ACTION_RETURNED ?? 'returned',
                    ActivityLog::SUBJECT_BOOK,
                    $book->id,
                );
            }
        });

        return redirect()
            ->route('admin.books.rentals.return.create')
            ->with('status', count($targetBooks) . '冊を返却しました。');
    }
}
