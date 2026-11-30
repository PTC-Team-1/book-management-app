<?php

namespace App\Http\Controllers;

use App\Models\BookRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookRequestController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $validatedData = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(BookRequest::STATUSES))],
        ]);
        $selectedStatus = $validatedData['status'] ?? null;

        $bookRequests = BookRequest::query()
            ->withCount('likes')
            ->withExists([
                'likes as liked_by_me' => fn (Builder $query) => $query
                    ->where('user_id', $request->user()->id),
            ])
            ->when($selectedStatus, fn (Builder $query) => $query->where('status', $selectedStatus))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statuses = BookRequest::STATUSES;

        $data = [
            'bookRequests' => $bookRequests,
            'statuses' => $statuses,
            'selectedStatus' => $selectedStatus,
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('partials.book-request-list', $data)->render(),
                'total' => $bookRequests->total(),
            ]);
        }

        return view('book-requests.index', $data);
    }

    public function store(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $request->user()->bookRequests()->create($validatedData);

        return redirect()
            ->route('book-requests.index')
            ->with('status', '書籍リクエストを送信しました。');
    }
}
