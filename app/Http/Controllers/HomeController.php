<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Book;
use App\Models\Notice;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $books = Book::query()
            ->with('category')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate(10);

        $hasUnreadNotices = Notice::where('user_id', Auth::id())
            ->whereNull('read_at')
            ->exists();

        $bookNews = Book::query()
            ->latest()
            ->take(3)
            ->get()
            ->map(static fn (Book $book): array => [
                'type' => 'book',
                'id' => $book->id,
                'title' => $book->title,
                'created_at' => $book->created_at,
            ]);
        $announcementNews = Announcement::query()
            ->latest()
            ->take(3)
            ->get(['id', 'title', 'created_at'])
            ->map(static fn (Announcement $announcement): array => [
                'type' => 'announcement',
                'id' => $announcement->id,
                'title' => $announcement->title,
                'created_at' => $announcement->created_at,
            ]);

        $news = $bookNews
            ->concat($announcementNews)
            ->sortByDesc('created_at')
            ->take(3)
            ->values();

        $data = [
            'books' => $books,
            'hasUnreadNotices' => $hasUnreadNotices,
            'news' => $news,
        ];

        return view('index', $data);
    }

    public function loadBooks(): JsonResponse
    {
        $books = Book::query()
            ->with('category')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate(10);

        return response()->json([
            'html' => view('partials.book-cards', ['books' => $books])->render(),
            'next_cursor' => $books->nextCursor()?->encode(),
            'has_more' => $books->hasMorePages(),
        ]);
    }
}
