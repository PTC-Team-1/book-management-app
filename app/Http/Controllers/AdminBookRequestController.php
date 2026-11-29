<?php

namespace App\Http\Controllers;

use App\Models\BookRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminBookRequestController extends Controller
{
    public function index(): View
    {
        $bookRequests = BookRequest::query()
            ->with('user')
            ->withCount('likes')
            ->latest()
            ->paginate(10);

        $data = [
            'bookRequests' =>  $bookRequests,
            'statuses' => BookRequest::STATUSES,
        ];

        return view('book-requests.admin.index', $data);
    }

    public function update(Request $request, BookRequest $bookRequest): RedirectResponse
    {
        $validatedData = $request->validate([
            'status' => ['required', Rule::in(array_keys(BookRequest::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        error_log($validatedData['status']);
        $bookRequest->update([
            'status' => $validatedData['status'],
            'admin_note' => $validatedData['admin_note'] ?? null,
        ]);
        
        if ($bookRequest->isPurchased()) {
            return redirect()
                ->route('admin.books.create');
        }

        return redirect()
            ->route('admin.book-requests.index')
            ->with('status', 'リクエストの対応状況を更新しました。');
    }
}
