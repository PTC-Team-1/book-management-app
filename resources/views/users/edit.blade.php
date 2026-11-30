@extends('layouts.admin')
@section('title', '社員データ編集ページ')

@section('content')

    <div class="mb-4">
        <h1 class="fw-bold mb-2">社員データ編集</h1>
        <p class="text-secondary mb-0">社員IDまたは社員名で検索して、社員情報を編集できます。</p>
    </div>

    @error('id')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @if (isset($user))

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">社員情報編集</h5>
                <small class="text-secondary">
                    社員ID:{{ $user->id }}
                </small>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('admin.users.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="id" value="{{ $user->id }}">

                    <div class="mb-4">
                        <label for="name" class="form-label fw-semibold">社員名</label>
                        <input
                            type="text"
                            class="form-control"
                            id="name"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                        >
                    </div>

                    <div class="mb-4">
                        <label for="email" class="form-label fw-semibold">メールアドレス</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                        >
                    </div>

                    <div class="mb-4">
                        <label for="role" class="form-label fw-semibold">権限</label>
                        <select class="form-select" name="role" id="role" required>
                            <option value="general" @selected(old('role', $user->role) === 'general')>一般社員</option>
                            <option value="admin" @selected(old('role', $user->role) === 'admin')>管理者</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-between gap-2 pt-3 border-top">
                        {{-- 2026年11月26日追加: 編集中の社員を引き継いで削除確認画面へ進む。 --}}
                        <button
                            type="submit"
                            class="btn btn-outline-danger"
                            formaction="/admin/users/erase"
                            formmethod="POST"
                            formnovalidate
                        >
                            社員の削除確認へ
                        </button>

                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.users.edit') }}" class="btn btn-outline-secondary">
                                キャンセル
                            </a>
                            <input type="submit" class="btn btn-primary" value="社員情報更新">
                        </div>
                    </div>
                </form>
            </div>
        </div>

    @else

        @if (request()->filled('id'))
            <div class="alert alert-warning" role="alert">
                指定された社員ID（{{ request()->query('id') }}）の社員が見つかりませんでした。
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">編集する社員を検索</h5>
            </div>

            <div class="card-body p-4">
                <p class="text-secondary mb-4">
                    検索キーを選択し、検索キーワードを入力してください。
                </p>

                <div>
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-md-3">
                            <label for="search_key" class="form-label fw-semibold">検索キー</label>
                            <select class="form-select" id="search_key" name="search_key" required>
                                <option value="id">社員ID</option>
                                <option value="name">社員名</option>
                            </select>
                            @error('search_key')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-9">
                            <label for="keyword" class="form-label fw-semibold">検索キーワード</label>
                        <input
                            type="search"
                            class="form-control"
                            id="keyword"
                            name="keyword"
                            value=""
                            placeholder="社員IDまたは社員名を入力してください"
                            autofocus
                            autocomplete="off"
                            data-search-url="{{ route('admin.users.edit.lookup') }}"
                        >

                        @error('keyword')
                            <div class="text-danger small mt-1">
                                {{ $message }}
                            </div>
                        @enderror
                        </div>
                    </div>

                    <div id="user-search-status" class="small text-secondary mt-3" role="status" aria-live="polite">
                        最近登録された社員を表示しています。
                    </div>
                </div>
            </div>
        </div>

        <!-- 社員一覧 -->
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <h5 class="fw-bold mb-0">編集する社員を選択</h5>
                    <span class="badge bg-secondary" id="user-search-count">
                        最新10件
                    </span>
                </div>
            </div>

            <div class="card-body p-4">
                <div
                    class="list-group"
                    id="user-search-results"
                    data-delete-url="{{ route('admin.users.delete.search') }}"
                    data-csrf-token="{{ csrf_token() }}"
                >
                    @forelse ($users ?? [] as $candidate)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center gap-3">
                                <div class="flex-grow-1">
                                    <span class="d-block fw-semibold">
                                        社員ID: {{ $candidate->id }} {{ $candidate->name }}
                                    </span>
                                    <small class="text-secondary">
                                        {{ $candidate->email }}
                                        ・権限: {{ ($candidate->role ?? '') === 'admin' ? '管理者' : '一般社員' }}
                                    </small>
                                </div>

                                <div class="d-flex flex-shrink-0 gap-2">
                                    <a
                                        href="{{ route('admin.users.edit', ['id' => $candidate->id]) }}"
                                        class="btn btn-primary btn-sm"
                                    >
                                        編集
                                    </a>
                                    <form action="{{ route('admin.users.delete.confirm') }}" method="POST" class="m-0">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $candidate->id }}">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            削除
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="list-group-item text-center text-secondary py-4">
                            登録されている社員はありません。
                        </div>
                    @endforelse
                </div>
            </div>
            <div class="p-3" id="user-search-pagination">
                {{ $users->links('pagination::bootstrap-5') }}
            </div>
        </div>

    @endif

    @unless (isset($user))
        <script>
            (() => {
                const searchKey = document.getElementById('search_key');
                const searchInput = document.getElementById('keyword');
                const results = document.getElementById('user-search-results');
                const count = document.getElementById('user-search-count');
                const status = document.getElementById('user-search-status');
                const pagination = document.getElementById('user-search-pagination');
                let debounceTimer;
                let activeRequest;

                const renderResults = (users) => {
                    results.replaceChildren();
                    count.textContent = `${users.length} / 10件`;

                    if (users.length === 0) {
                        const emptyState = document.createElement('div');
                        emptyState.className = 'list-group-item text-center text-secondary py-4';
                        emptyState.textContent = '該当する社員が見つかりませんでした。';
                        results.appendChild(emptyState);
                        return;
                    }

                    users.forEach((user) => {
                        const item = document.createElement('div');
                        const row = document.createElement('div');
                        const details = document.createElement('div');
                        const name = document.createElement('span');
                        const metadata = document.createElement('small');
                        const actions = document.createElement('div');
                        const editLink = document.createElement('a');
                        const deleteForm = document.createElement('form');
                        const csrfInput = document.createElement('input');
                        const userIdInput = document.createElement('input');
                        const deleteButton = document.createElement('button');

                        item.className = 'list-group-item';
                        row.className = 'd-flex justify-content-between align-items-center gap-3';
                        details.className = 'flex-grow-1';
                        name.className = 'd-block fw-semibold';
                        name.textContent = `社員ID: ${user.id} ${user.name}`;
                        metadata.className = 'text-secondary';
                        metadata.textContent = `${user.email} ・権限: ${user.role === 'admin' ? '管理者' : '一般社員'}`;
                        actions.className = 'd-flex flex-shrink-0 gap-2';
                        editLink.href = user.url;
                        editLink.className = 'btn btn-primary btn-sm';
                        editLink.textContent = '編集';
                        deleteForm.action = results.dataset.deleteUrl;
                        deleteForm.method = 'POST';
                        deleteForm.className = 'm-0';
                        csrfInput.type = 'hidden';
                        csrfInput.name = '_token';
                        csrfInput.value = results.dataset.csrfToken;
                        userIdInput.type = 'hidden';
                        userIdInput.name = 'id';
                        userIdInput.value = user.id;
                        deleteButton.type = 'submit';
                        deleteButton.className = 'btn btn-outline-danger btn-sm';
                        deleteButton.textContent = '削除';

                        details.append(name, metadata);
                        deleteForm.append(csrfInput, userIdInput, deleteButton);
                        actions.append(editLink, deleteForm);
                        row.append(details, actions);
                        item.appendChild(row);
                        results.appendChild(item);
                    });
                };

                const search = () => {
                    clearTimeout(debounceTimer);
                    activeRequest?.abort();

                    const keyword = searchInput.value.trim();
                    const controller = new AbortController();
                    activeRequest = controller;
                    pagination.hidden = keyword !== '';
                    status.textContent = '検索しています…';

                    debounceTimer = setTimeout(async () => {
                        try {
                            const response = await fetch(
                                `${searchInput.dataset.searchUrl}?search_key=${encodeURIComponent(searchKey.value)}&keyword=${encodeURIComponent(keyword)}`,
                                { headers: { Accept: 'application/json' }, signal: controller.signal }
                            );
                            const users = await response.json();

                            if (!response.ok) {
                                throw new Error(users.message || '社員候補を取得できませんでした。');
                            }

                            renderResults(users);
                            status.textContent = keyword
                                ? '検索結果を表示しています。'
                                : '最近登録された社員を表示しています。';
                        } catch (error) {
                            if (error instanceof Error && error.name === 'AbortError') {
                                return;
                            }

                            status.textContent = error instanceof Error
                                ? error.message
                                : '社員候補を取得できませんでした。';
                        }
                    }, 250);
                };

                searchInput.addEventListener('input', search);
                searchKey.addEventListener('change', search);
            })();
        </script>
    @endunless

@endsection
