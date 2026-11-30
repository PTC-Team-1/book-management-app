<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookMetadataProviderConfigurationException;
use App\Exceptions\CoverImageDownloadException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookRentalRequest;
use App\Models\Category;
use App\Services\ActivityLogger;
use App\Services\BookMetadataLookupService;
use App\Services\CoverImageStorageService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function create()
    {
        $categories = Category::all();

        $data = [
            'categories' => $categories,
        ];

        return view('books.create', $data);
    }

    public function store(Request $request, ActivityLogger $activityLogger)
    {
        if (is_string($request->input('isbn'))) {
            $request->merge(['isbn' => Book::normalizeIsbn($request->input('isbn'))]);
        }

        $validatedData = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'author' => ['nullable', 'string'],
            'publisher' => ['nullable', 'string'],
            'published_date' => ['nullable', 'date'],
            'isbn' => ['nullable', 'string', 'regex:/\A(?:\d{13}|\d{9}[\dX])\z/'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'max:2048'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ], ['isbn.regex' => 'ISBNは10桁または13桁で入力してください。']);

        if (! empty($validatedData['isbn'])) {
            $isbnExists = Book::query()
                ->where('normalized_isbn', $validatedData['isbn'])
                ->exists();

            if ($isbnExists) {
                return back()
                    ->withErrors(['isbn' => 'このISBNはすでに登録されています。'])
                    ->withInput();
            }
        }

        $path = null;
        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('books', 'public');
        }

        try {
            $book = Book::create([
                'title' => $validatedData['title'],
                'author' => $validatedData['author'] ?? null,
                'publisher' => $validatedData['publisher'] ?? null,
                'published_date' => $validatedData['published_date'] ?? null,
                'isbn' => $validatedData['isbn'] ?? null,
                'description' => $validatedData['description'] ?? null,
                'category_id' => $validatedData['category_id'],
                'cover_image_path' => $path,
            ]);
        } catch (QueryException $exception) {
            if (! $this->isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            if ($path) {
                Storage::disk('public')->delete($path);
            }

            return back()
                ->withErrors(['isbn' => 'このISBNはすでに登録されています。'])
                ->withInput();
        }

        $activityLogger->record(
            $request->user(),
            ActivityLog::ACTION_CREATED,
            ActivityLog::SUBJECT_BOOK,
            $book->id,
        );

        $data = [
            'book' => $book,
        ];

        return view('books.store', $data);
    }

    public function lookupIsbn(Request $request, BookMetadataLookupService $bookMetadataLookupService): JsonResponse
    {
        $rawIsbn = $request->query('isbn');
        $isbn = Book::normalizeIsbn(is_string($rawIsbn) ? $rawIsbn : '') ?? '';
        $mode = $request->query('mode', 'create');

        $request->merge([
            'isbn' => $isbn,
            'mode' => $mode,
        ]);
        $validatedData = $request->validate([
            'isbn' => ['required', 'regex:/\A(?:\d{13}|\d{9}[\dX])\z/'],
            'mode' => ['nullable', 'in:create,return,lend'],
        ], [
            'isbn.required' => 'ISBNを読み取ってください。',
            'isbn.regex' => 'ISBNを正しく読み取れませんでした。',
        ]);

        if (in_array($validatedData['mode'] ?? 'create', ['return', 'lend'], true)) {
            $book = Book::query()
                ->where('normalized_isbn', $validatedData['isbn'])
                ->first();

            if (! $book) {
                return response()->json([
                    'message' => 'このISBNの書籍は登録されていません。',
                ], 404);
            }

            $isReturn = ($validatedData['mode'] ?? 'create') === 'return';
            $expectedStatus = $isReturn ? Book::STATUS_RENTED : Book::STATUS_RESERVED;
            if ($book->status !== $expectedStatus) {
                return response()->json([
                    'message' => $isReturn
                        ? 'この書籍は現在貸出中ではありません。'
                        : 'この書籍は現在貸出準備中ではありません。',
                ], 422);
            }

            $rentalRequest = BookRentalRequest::query()
                ->where('book_id', $book->id)
                ->where('status', $isReturn ? BookRentalRequest::STATUS_LENT : BookRentalRequest::STATUS_APPROVED)
                ->with('user')
                ->latest('id')
                ->first();

            if (! $isReturn && ! $rentalRequest) {
                return response()->json([
                    'message' => $isReturn
                        ? 'この書籍の貸出記録が見つかりません。'
                        : 'この書籍の承認済み貸出申請が見つかりません。',
                ], 422);
            }

            return response()->json([
                'id' => $book->id,
                'title' => $book->title,
                'user_name' => $rentalRequest?->user?->name,
            ]);
        }

        $isbnExists = Book::query()
            ->where('normalized_isbn', $validatedData['isbn'])
            ->exists();

        if ($isbnExists) {
            return response()->json([
                'message' => 'このISBNはすでに登録されています。',
            ], 409);
        }

        try {
            $bookInfo = $bookMetadataLookupService->lookup($validatedData['isbn']);
        } catch (BookMetadataProviderConfigurationException $exception) {
            Log::error('Book metadata provider is misconfigured.', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => '書誌情報APIの設定に問題があります。管理者にお問い合わせください。',
            ], 503);
        } catch (ConnectionException $exception) {
            Log::warning('Book metadata API connection failed.', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => '書誌情報APIに接続できませんでした。時間をおいて再度お試しください。',
            ], 503);
        } catch (RequestException $exception) {
            Log::warning('Book metadata API returned an unsuccessful response.', [
                'status' => $exception->response->status(),
            ]);

            return response()->json([
                'message' => '書誌情報APIから書籍情報を取得できませんでした。',
            ], 502);
        }

        if ($bookInfo === null) {
            return response()->json([
                'message' => '書誌情報APIに該当する書籍情報が見つかりませんでした。手入力してください。',
            ], 404);
        }

        return response()->json($bookInfo);
    }

    public function storeBatch(
        Request $request,
        ActivityLogger $activityLogger,
        CoverImageStorageService $coverImageStorageService,
    ): RedirectResponse {
        $books = $request->input('books');
        if (is_array($books)) {
            foreach ($books as $index => $book) {
                if (is_array($book) && is_string($book['isbn'] ?? null)) {
                    $books[$index]['isbn'] = Book::normalizeIsbn($book['isbn']) ?? '';
                }
            }

            $request->merge(['books' => $books]);
        }
        $validatedData = $request->validate([
            'books' => ['required', 'array', 'min:1', 'max:10'],
            'books.*' => ['required', 'array'],
            'books.*.isbn' => ['required', 'string', 'max:20', 'regex:/\A(?:\d{13}|\d{9}[\dX])\z/', 'distinct'],
            'books.*.title' => ['required', 'string', 'min:1', 'max:255'],
            'books.*.author' => ['nullable', 'string', 'max:255'],
            'books.*.publisher' => ['nullable', 'string', 'max:255'],
            'books.*.published_date' => ['nullable', 'date'],
            'books.*.description' => ['nullable', 'string'],
            'books.*.cover_image' => ['nullable', 'url', 'max:255'],
            'books.*.category_id' => ['required', 'integer', 'exists:categories,id'],
        ], [
            'books.required' => '登録する書籍を読み取ってください。',
            'books.min' => '登録する書籍を読み取ってください。',
            'books.max' => '一度に登録できるのは10冊までです。',
            'books.*.isbn.distinct' => '同じISBNが一覧に複数あります。',
            'books.*.title.required' => '書名を入力してください。',
        ]);

        foreach ($validatedData['books'] as $index => $bookData) {
            $existingBook = Book::query()
                ->where('normalized_isbn', $bookData['isbn'])
                ->exists();

            if ($existingBook) {
                return back()
                    ->withErrors(["books.{$index}.isbn" => 'このISBNはすでに登録されています。'])
                    ->withInput();
            }
        }

        $coverImagePaths = [];

        try {
            foreach ($validatedData['books'] as $index => $bookData) {
                if (! empty($bookData['cover_image'])) {
                    $coverImagePaths[$index] = $coverImageStorageService->storeFromUrl($bookData['cover_image']);
                }
            }
        } catch (CoverImageDownloadException $exception) {
            foreach ($coverImagePaths as $path) {
                Storage::disk('public')->delete($path);
            }

            return back()
                ->withErrors(["books.{$index}.cover_image" => $exception->getMessage()])
                ->withInput();
        }

        try {
            // 2026年11月25日追加: 一括登録と各書籍の操作履歴を同じトランザクションで保存する。
            DB::transaction(function () use ($validatedData, $coverImagePaths, $request, $activityLogger): void {
                foreach ($validatedData['books'] as $index => $bookData) {
                    $book = new Book;
                    $book->title = $bookData['title'];
                    $book->author = $bookData['author'] ?? null;
                    $book->publisher = $bookData['publisher'] ?? null;
                    $book->isbn = $bookData['isbn'];
                    $book->published_date = $bookData['published_date'] ?? null;
                    $book->description = $bookData['description'] ?? null;
                    $book->category_id = $bookData['category_id'];
                    $book->cover_image_path = $coverImagePaths[$index] ?? null;
                    $book->save();

                    $activityLogger->record(
                        $request->user(),
                        ActivityLog::ACTION_CREATED,
                        ActivityLog::SUBJECT_BOOK,
                        $book->id,
                    );
                }
            });
        } catch (QueryException $exception) {
            foreach ($coverImagePaths as $path) {
                Storage::disk('public')->delete($path);
            }

            if ($this->isUniqueConstraintViolation($exception)) {
                return back()
                    ->withErrors(['books' => 'このISBNはすでに登録されています。'])
                    ->withInput();
            }

            throw $exception;
        } catch (\Throwable $exception) {
            foreach ($coverImagePaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        $firstBookTitle = $validatedData['books'][0]['title'];
        $additionalBookCount = count($validatedData['books']) - 1;
        $statusMessage = $additionalBookCount > 0
            ? "「{$firstBookTitle}」と、ほか{$additionalBookCount}冊を登録しました。"
            : "「{$firstBookTitle}」を登録しました。";

        return redirect()
            ->route('admin.books.create')
            ->with('active_tab', 'batch')
            ->with('status', $statusMessage);
    }

    public function edit(Request $request)
    {
        if ($request->filled('id')) {
            $validatedData = $request->validate([
                'id' => ['required', 'integer', 'exists:books,id'],
            ]);

            $data = [
                'book' => Book::find($validatedData['id']),
                'categories' => Category::all(),
            ];

            return view('books.edit', $data);
        }

        $books = Book::query()
            ->latest()
            ->paginate(10);

        $data = [
            'books' => $books,
        ];

        return view('books.edit', $data);
    }

    /**
     * 編集対象の書籍候補をタイトルで取得する。
     */
    public function lookupEditCandidates(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $title = trim($validatedData['title'] ?? '');

        $books = Book::query()
            ->when($title !== '', fn ($query) => $query->where('title', 'like', "%{$title}%"))
            ->latest()
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'title', 'author', 'isbn'])
            ->map(fn (Book $book) => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'isbn' => $book->isbn,
                'url' => route('admin.books.edit', ['id' => $book->id]),
                'delete_url' => route('admin.books.erase', ['book' => $book->id]),
            ]);

        return response()->json($books);
    }

    public function update(Request $request, Book $book, ActivityLogger $activityLogger)
    {
        if (is_string($request->input('isbn'))) {
            $request->merge(['isbn' => Book::normalizeIsbn($request->input('isbn'))]);
        }

        $validatedData = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'author' => ['nullable', 'string'],
            'publisher' => ['nullable', 'string'],
            'published_date' => ['nullable', 'date'],
            'isbn' => ['nullable', 'string', 'regex:/\A(?:\d{13}|\d{9}[\dX])\z/'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'max:2048'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ], ['isbn.regex' => 'ISBNは10桁または13桁で入力してください。']);

        if (! empty($validatedData['isbn'])) {
            $isbnExists = Book::query()
                ->where('normalized_isbn', $validatedData['isbn'])
                ->whereKeyNot($book->id)
                ->exists();

            if ($isbnExists) {
                return back()
                    ->withErrors(['isbn' => 'このISBNはすでに登録されています。'])
                    ->withInput();
            }
        }

        $newPath = null;
        if ($request->hasFile('cover_image')) {
            $newPath = $request->file('cover_image')->store('books', 'public');
            if (! $newPath) {
                return back()->withErrors(['cover_image' => '表紙を保存できませんでした。'])->withInput();
            }
        }

        unset($validatedData['cover_image']);
        $validatedData['isbn'] = $validatedData['isbn'] ?? null;
        try {
            [$book, $oldPath] = DB::transaction(function () use ($book, $validatedData, $newPath, $request, $activityLogger) {
                $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();
                $oldPath = $lockedBook->cover_image_path;
                if ($newPath !== null) {
                    $lockedBook->cover_image_path = $newPath;
                }
                $lockedBook->update($validatedData);
                $activityLogger->record($request->user(), ActivityLog::ACTION_UPDATED, ActivityLog::SUBJECT_BOOK, $lockedBook->id);

                return [$lockedBook, $oldPath];
            });
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }
            if ($exception instanceof QueryException && $this->isUniqueConstraintViolation($exception)) {
                return back()->withErrors(['isbn' => 'このISBNはすでに登録されています。'])->withInput();
            }

            throw $exception;
        }

        if ($newPath !== null && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $data = [
            'book' => $book,
        ];

        return view('books.update', $data);
    }

    public function erase(Book $book)
    {
        $data = [
            'book' => $book,
        ];

        return view('books.erase', $data);
    }

    public function delete(Request $request, Book $book, ActivityLogger $activityLogger)
    {
        $result = DB::transaction(function () use ($book, $request, $activityLogger): array {
            $lockedBook = Book::query()
                ->whereKey($book->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBook->bookRentalRequests()->exists()) {
                return ['error' => '貸出申請または貸出履歴がある書籍は削除できません。'];
            }

            $lockedBook->delete();

            $activityLogger->record(
                $request->user(),
                ActivityLog::ACTION_DELETED,
                ActivityLog::SUBJECT_BOOK,
                $lockedBook->id,
            );

            return [
                'book' => $lockedBook,
                'cover_image_path' => $lockedBook->cover_image_path,
            ];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['book' => $result['error']]);
        }

        if ($result['cover_image_path']) {
            Storage::disk('public')->delete($result['cover_image_path']);
        }

        return redirect()
            ->route('admin.books.edit')
            ->with('status', "「{$result['book']->title}」を削除しました。");
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? $exception->getCode();

        return in_array((string) $sqlState, ['23000', '23505'], true);
    }
}
