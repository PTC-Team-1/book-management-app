<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Comment;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function create(Book $book)
    {
        $data = [
            'book_id' => $book->id,
        ];

        return view('comments.create', $data);
    }

    public function store(Request $request, Book $book, ActivityLogger $activityLogger): RedirectResponse
    {
        $validatedData = $request->validate([
            'content' => ['required', 'string', 'min:1', 'max:1000'],
            'rating' => ['required', 'integer', 'between:1,5'],
        ]);

        $user = $request->user();

        $comment = $book->comments()->create([
            'content' => $validatedData['content'],
            'rating' => $validatedData['rating'],
            'user_id' => $user->id,
        ]);

        $activityLogger->record(
            $user,
            ActivityLog::ACTION_CREATED,
            ActivityLog::SUBJECT_COMMENT,
            $comment->id,
        );

        return redirect()
            ->route('books.detail', ['book' => $book->id])
            ->with('success', 'コメントを投稿しました');
    }

    public function edit(Request $request, Comment $comment): View|RedirectResponse
    {
        // ページアクセスの権限のチェック
        $commentOwnerId = $comment->user_id;
        $user = $request->user();
        if (! $user->isAdmin() && $user->id !== $commentOwnerId) {
            return redirect()
                ->route('home');
        }

        $bookId = $comment->book->id;
        $data = [
            'comment' => $comment,
            'user_id' => $commentOwnerId,
            'book_id' => $bookId,
        ];

        return view('comments.edit', $data);
    }

    public function update(Request $request, Comment $comment, ActivityLogger $activityLogger): RedirectResponse
    {
        // アクションの権限チェック
        $commentOwnerId = $comment->user_id;
        $user = $request->user();
        if (! $user->isAdmin() && $user->id !== $commentOwnerId) {
            return redirect()
                ->route('home');
        }

        $validatedData = $request->validate([
            'content' => ['required', 'string', 'min:1', 'max:1000'],
            'rating' => ['required', 'integer', 'between:1,5'],
        ]);

        $comment->update($validatedData);

        $activityLogger->record(
            $request->user(),
            ActivityLog::ACTION_UPDATED,
            ActivityLog::SUBJECT_COMMENT,
            $comment->id,
        );

        $bookId = $comment->book->id;

        return redirect()
            ->route('books.detail', ['book' => $bookId])
            ->with('success', 'コメントを更新しました');
    }

    public function erase(Request $request, Comment $comment): View|RedirectResponse
    {
        // ページアクセスの権限のチェック
        $commentOwnerId = $comment->user_id;
        $user = $request->user();
        if (! $user->isAdmin() && $user->id !== $commentOwnerId) {
            return redirect()
                ->route('home');
        }

        $bookId = $comment->book->id;
        $data = [
            'comment' => $comment,
            'user_id' => $commentOwnerId,
            'book_id' => $bookId,
        ];

        return view('comments.erase', $data);
    }

    public function delete(Request $request, Comment $comment, ActivityLogger $activityLogger): RedirectResponse
    {
        // アクションの権限チェック
        $commentOwnerId = $comment->user_id;
        $user = $request->user();
        if (! $user->isAdmin() && $user->id !== $commentOwnerId) {
            return redirect()
                ->route('home');
        }

        $comment->delete();

        $activityLogger->record(
            $request->user(),
            ActivityLog::ACTION_DELETED,
            ActivityLog::SUBJECT_COMMENT,
            $comment->id,
        );

        $bookId = $comment->book->id;

        return redirect()
            ->route('books.detail', ['book' => $bookId])
            ->with('success', 'コメントを削除しました');
    }
}
