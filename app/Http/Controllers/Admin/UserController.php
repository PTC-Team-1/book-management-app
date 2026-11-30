<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
            'users' => $users,
        ];

        return view('users.edit', $data);
    }

    public function lookupEditCandidates(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'search_key' => ['nullable', 'in:id,name'],
            'keyword' => ['nullable', 'string', 'max:255'],
        ]);

        $searchKey = $validatedData['search_key'] ?? 'id';
        $keyword = trim($validatedData['keyword'] ?? '');

        if ($searchKey === 'id' && $keyword !== '' && ! ctype_digit($keyword)) {
            return response()->json([
                'message' => '社員IDは数字で入力してください。',
            ], 422);
        }

        $users = User::query()
            ->when($keyword !== '', function ($query) use ($searchKey, $keyword): void {
                if ($searchKey === 'id') {
                    $query->whereKey($keyword);
                } else {
                    $query->where('name', 'like', "%{$keyword}%");
                }
            })
            ->latest()
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'name', 'email', 'role'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'url' => route('admin.users.edit', ['id' => $user->id]),
            ]);

        return response()->json($users);
    }

    public function update(Request $request, ActivityLogger $activityLogger)
    {
        $validatedData = $request->validate([
            'id' => ['required', 'exists:users,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->input('id'))],
            'role' => ['required', 'in:general,admin'],
        ], [
            'id.required' => '社員を選択してください。',
            'id.exists' => '指定された社員が見つかりません。',
            'name.required' => '社員名を入力してください。',
            'name.max' => '社員名は255文字以内で入力してください。',
            'email.required' => 'メールアドレスを入力してください。',
            'email.email' => 'メールアドレスの形式が正しくありません。',
            'email.max' => 'メールアドレスは255文字以内で入力してください。',
            'email.unique' => 'このメールアドレスはすでに登録されています。',
            'role.required' => '権限を選択してください。',
            'role.in' => '権限の値が正しくありません。',
        ]);

        $result = DB::transaction(function () use ($validatedData, $request, $activityLogger): array {
            $adminUsers = User::query()
                ->where('role', User::ROLE_ADMIN)
                ->lockForUpdate()
                ->get();
            $user = User::query()
                ->whereKey($validatedData['id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $user->role === User::ROLE_ADMIN
                && $validatedData['role'] !== User::ROLE_ADMIN
                && $adminUsers->count() <= 1
            ) {
                return ['error' => '最後の管理者を一般社員へ変更することはできません。'];
            }

            $user->update([
                'name' => $validatedData['name'],
                'email' => $validatedData['email'],
                'role' => $validatedData['role'],
            ]);

            $activityLogger->record(
                $request->user(),
                ActivityLog::ACTION_UPDATED,
                ActivityLog::SUBJECT_USER,
                $user->id,
            );

            return ['user' => $user];
        });

        if (isset($result['error'])) {
            return back()
                ->withErrors(['role' => $result['error']])
                ->withInput();
        }

        $user = $result['user'];

        $data = [
            'user' => $user,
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
            'user' => $userData,
        ];

        return view('users.erase', $data);
    }

    public function delete(Request $request, ActivityLogger $activityLogger)
    {
        $validatedData = $request->validate([
            'id' => 'required | exists:users,id',
        ]);

        $actor = $request->user();

        $result = DB::transaction(function () use ($validatedData, $actor, $activityLogger): array {
            $adminUsers = User::query()
                ->where('role', User::ROLE_ADMIN)
                ->lockForUpdate()
                ->get();
            $user = User::query()
                ->whereKey($validatedData['id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->is($actor)) {
                return ['error' => '自分自身を削除することはできません。'];
            }

            if ($user->role === User::ROLE_ADMIN && $adminUsers->count() <= 1) {
                return ['error' => '最後の管理者を削除することはできません。'];
            }

            if ($user->bookRentalRequests()->exists()) {
                return ['error' => '貸出申請または貸出履歴がある社員は削除できません。'];
            }

            $user->delete();

            $activityLogger->record(
                $actor,
                ActivityLog::ACTION_DELETED,
                ActivityLog::SUBJECT_USER,
                $user->id,
            );

            return ['user' => $user];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['id' => $result['error']]);
        }

        $data = [
            'user' => $result['user'],
        ];

        return view('users.delete', $data);
    }
}
