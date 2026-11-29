@extends('layouts.general')

@section('title', '書籍リクエスト')

@section('content')
    <x-home-return-link />

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-2">書籍リクエスト</h1>
            <p class="text-secondary mb-0">蔵書に追加してほしい本をリクエストできます。</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="fw-semibold mb-1">入力内容を確認してください。</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-5">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">新しいリクエスト</h2>
            <form action="{{ route('book-requests.store') }}" method="POST">
                @csrf
                <div class="row g-4">
                    <div class="col-12 col-md-6">
                        <label for="title" class="form-label fw-semibold">
                            書名 <span class="required-mark" aria-hidden="true">*</span><span class="visually-hidden">必須</span>
                        </label>
                        <input id="title" name="title" type="text" class="form-control"
                            value="{{ old('title') }}" maxlength="255" placeholder="書名を入力してください" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="author" class="form-label fw-semibold">著者</label>
                        <input id="author" name="author" type="text" class="form-control"
                            value="{{ old('author') }}" maxlength="255" placeholder="著者名を入力してください">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="isbn" class="form-label fw-semibold">ISBN</label>
                        <input id="isbn" name="isbn" type="text" class="form-control"
                            value="{{ old('isbn') }}" maxlength="20" placeholder="ISBNを入力してください">
                    </div>
                    <div class="col-12">
                        <label for="reason" class="form-label fw-semibold">
                            リクエスト理由 <span class="required-mark" aria-hidden="true">*</span><span class="visually-hidden">必須</span>
                        </label>
                        <textarea id="reason" name="reason" class="form-control" rows="4"
                            maxlength="2000" required>{{ old('reason') }}</textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-primary">リクエストを送信</button>
                </div>
            </form>
        </div>
    </div>

    <section aria-labelledby="my-requests-title">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <div class="d-flex align-items-center gap-2">
                <h2 id="my-requests-title" class="h4 fw-bold mb-0">リクエスト一覧</h2>
                <span class="text-secondary small" id="book-request-total">全{{ $bookRequests->total() }}件</span>
            </div>
            <form action="{{ route('book-requests.index') }}" method="GET" class="d-flex align-items-center gap-2" id="book-request-status-filter">
                <label for="request-status-filter" class="small fw-semibold text-nowrap">対応状況</label>
                <select id="request-status-filter" name="status" class="form-select form-select-sm">
                    <option value="">すべて</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-outline-secondary btn-sm text-nowrap">絞り込む</button>
            </form>
        </div>

        <div id="book-request-list" aria-live="polite">
            @include('partials.book-request-list', ['bookRequests' => $bookRequests, 'statuses' => $statuses])
        </div>
        <p id="book-request-filter-status" class="visually-hidden" role="status" aria-live="polite"></p>
    </section>

    <script>
        (() => {
            const filterForm = document.getElementById('book-request-status-filter');
            const filterSelect = document.getElementById('request-status-filter');
            const list = document.getElementById('book-request-list');
            const total = document.getElementById('book-request-total');
            const filterStatus = document.getElementById('book-request-filter-status');

            const bindLikeForms = () => list.querySelectorAll('[data-like-form]').forEach((form) => {
                form.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    const button = form.querySelector('[data-like-button]');
                    const icon = form.querySelector('.book-request-like-icon');
                    const count = form.querySelector('[data-like-count]');
                    const status = form.querySelector('[data-like-status]');

                    if (!button || !icon || !count || !status || button.disabled) return;

                    button.disabled = true;
                    status.textContent = '';

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: new FormData(form),
                        });
                        const result = await response.json();

                        if (!response.ok || typeof result.liked !== 'boolean' || !Number.isInteger(result.likes_count)) {
                            throw new Error('The like request returned an invalid response.');
                        }

                        const label = result.liked ? 'いいねを取り消す' : 'いいね';
                        button.setAttribute('aria-pressed', String(result.liked));
                        button.setAttribute('aria-label', label);
                        button.title = label;
                        button.classList.toggle('btn-primary', result.liked);
                        button.classList.toggle('btn-outline-primary', !result.liked);
                        count.textContent = result.likes_count + '人';
                        icon.classList.remove('is-animating');
                        count.classList.remove('is-animating');
                        void icon.offsetWidth;
                        icon.classList.add('is-animating');
                        count.classList.add('is-animating');
                        status.textContent = result.liked ? 'いいねしました。' : 'いいねを取り消しました。';
                    } catch (error) {
                        status.textContent = 'いいねを更新できませんでした。時間をおいてもう一度お試しください。';
                        console.error('Failed to update book request like.', error);
                    } finally {
                        button.disabled = false;
                    }
                });
            });

            const loadList = async (url, updateHistory = true) => {
                filterStatus.textContent = 'リクエスト一覧を更新しています。';
                list.setAttribute('aria-busy', 'true');

                try {
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await response.json();
                    if (!response.ok || typeof data.html !== 'string' || !Number.isInteger(data.total)) {
                        throw new Error('The book request filter returned an invalid response.');
                    }

                    list.innerHTML = data.html;
                    total.textContent = '全' + data.total + '件';
                    bindLikeForms();
                    filterStatus.textContent = 'リクエスト一覧を更新しました。';
                    if (updateHistory) window.history.replaceState({}, '', url);
                } catch (error) {
                    filterStatus.textContent = 'リクエスト一覧を更新できませんでした。時間をおいてもう一度お試しください。';
                    console.error('Failed to filter book requests.', error);
                } finally {
                    list.removeAttribute('aria-busy');
                }
            };

            filterForm.addEventListener('submit', (event) => {
                event.preventDefault();
                const url = new URL(filterForm.action, window.location.origin);
                if (filterSelect.value) url.searchParams.set('status', filterSelect.value);
                loadList(url.toString());
            });
            filterSelect.addEventListener('change', () => filterForm.requestSubmit());
            list.addEventListener('click', (event) => {
                const link = event.target.closest('.pagination a');
                if (!link) return;
                event.preventDefault();
                loadList(link.href);
            });

            bindLikeForms();
        })();
    </script>
@endsection
