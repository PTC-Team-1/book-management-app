<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoticeController extends Controller
{
    public function index()
    {
        $notices = Notice::query()
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('notices.index', [
            'notices' => $notices,
        ]);
    }

    public function show(Notice $notice)
    {
        $notice = Notice::where('user_id', Auth::id())->findOrFail($notice->id);
        if ($notice->user_id === Auth::id() && is_null($notice->read_at)) {
            $notice->read_at = now();
            $notice->save();
        }

        return view('notices.show', [
            'notice' => $notice,
        ]);
    }

    public function edit(Notice $notice)
    {
        return view('notices.edit', [
            'notice' => $notice,
        ]);
    }

    public function update(Request $request, Notice $notice): RedirectResponse
    {
        $validatedData = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ], [
            'title.required' => 'タイトルを入力してください。',
            'title.max' => 'タイトルは255文字以内で入力してください。',
            'body.required' => '本文を入力してください。',
            'body.max' => '本文は5000文字以内で入力してください。',
        ]);

        $notice->title = $validatedData['title'];
        $notice->body = $validatedData['body'];
        $notice->save();

        return redirect(route('notices.index'));
    }

    public function delete(Notice $notice): RedirectResponse
    {
        $notice->delete();

        return redirect(route('notices.index'));
    }
}
