<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request, ActivityLogger $activityLogger)
    {
        $validatedData = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'role' => ['required', 'in:general,admin'],
        ], [
            'name.required' => '社員名を入力してください。',
            'name.string' => '社員名は文字列で入力してください。',
            'name.max' => '社員名は255文字以内で入力してください。',
            'email.required' => 'メールアドレスを入力してください。',
            'email.email' => 'メールアドレスの形式が正しくありません。',
            'email.max' => 'メールアドレスは255文字以内で入力してください。',
            'email.unique' => 'このメールアドレスはすでに登録されています。',
            'password.required' => 'パスワードを入力してください。',
            'password.min' => 'パスワードは8文字以上で入力してください。',
            'password.max' => 'パスワードは255文字以内で入力してください。',
            'password.confirmed' => 'パスワード確認が一致しません。',
            'role.required' => '権限を選択してください。',
            'role.in' => '権限の値が正しくありません。',
        ]);

        $user = User::create($validatedData);

        $activityLogger->record(
            $request->user(),
            ActivityLog::ACTION_CREATED,
            ActivityLog::SUBJECT_USER,
            $user->id,
        );

        $data = [
            'user' => $user,
        ];

        return view('users.store', $data);
    }

    public function edit(Request $request)
    {
        if ($request->filled('id')) {
            $userId = $request->query('id');
            $userData = User::find($userId);

            $data = [
                'user' => $userData,
            ];

            return view('users.edit', $data);
        }

        $users = User::query()
            ->latest()
            ->paginate(10);
        $data = [
            'users' => $users
        ];

        return view('users.edit', $data);
    }

    public function update(Request $request, ActivityLogger $activityLogger)
    {
        $validatedData = $request->validate([
            'id' => ['required', 'exists:users,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'role' => ['required', 'in:general,admin'],
        ]);

        $user = User::find($validatedData['id']);
        $user->name = $validatedData['name'];
        $user->email = $validatedData['email'];
        $user->role = $validatedData['role'];

        $user->save();

        $activityLogger->record(
            $request->user(),
            ActivityLog::ACTION_UPDATED,
            ActivityLog::SUBJECT_USER,
            $user->id,
        );

        $data = [
            'user' => $validatedData,
        ];

        return view('users.update', $data);
    }

    public function erase(Request $request)
    {

        if ($request->isMethod('get')) {
            return view('users.erase');
        }

        $userId = $request->input('id');
        $userData = User::find($userId);
        $data = [
            'user' => $userData
        ];
        return view('users.erase', $data);
    }

    public function delete(Request $request, ActivityLogger $activityLogger)
    {
        $validatedData = $request->validate([
            'id' => 'required | exists:users,id',
        ]);

        $user = User::find($validatedData['id']);
        $user->delete();

        $activityLogger->record(
            $request->user(),
            ActivityLog::ACTION_DELETED,
            ActivityLog::SUBJECT_USER,
            $user->id,
        );

        $data = [
            'user' => $user
        ];

        return view('users.delete', $data);
    }
}
