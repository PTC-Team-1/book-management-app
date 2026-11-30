@extends('layouts.admin')

@section('title', '書籍貸出')

@section('content')

    <div class="mb-4">
        <h1 class="fw-bold mb-2">書籍貸出</h1>
        <p class="text-secondary mb-0">承認済みの書籍をISBNで読み取り、実際の受け渡しを確定します。</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success mb-4" role="alert">
            {{ session('status') }}
            @if (count(session('lent_book_titles', [])) > 1)
                <ul class="mb-0 mt-2">
                    @foreach (session('lent_book_titles') as $title)
                        <li>{{ $title }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mb-4" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <label for="lend-batch-isbn" class="form-label fw-semibold">ISBNバーコード</label>
            <div class="input-group">
                <input type="text" class="form-control" id="lend-batch-isbn"
                       placeholder="バーコードリーダーで読み取ってください" autocomplete="off" autofocus>
                <button type="button" class="btn btn-primary" id="add-lend-isbn">ISBNを追加</button>
            </div>
            <div class="form-text">
                承認済みで貸出準備中の書籍だけを追加できます。リーダーがEnterを送る設定なら自動で追加されます。
            </div>
            <div id="lend-scan-status" class="small mt-2" role="status" aria-live="polite"></div>
        </div>
    </div>

    <form action="{{ route('admin.books.rentals.lend.batch-store') }}" method="POST" id="lend-batch-form"
          data-lookup-url="{{ route('admin.books.isbn-lookup') }}"
          data-restored-books="{{ json_encode(old('isbns', [])) }}">
        @csrf
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0">貸出対象の確認</h2>
                <span class="text-secondary small" id="lend-queue-count">0 / 10冊</span>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">ISBN</th>
                            <th scope="col">書名</th>
                            <th scope="col">申請者</th>
                            <th scope="col">状態</th>
                            <th scope="col">操作</th>
                        </tr>
                    </thead>
                    <tbody id="lend-book-queue"></tbody>
                </table>
            </div>
            <div class="card-body d-flex justify-content-end">
                <button type="submit" class="btn btn-primary" id="save-lend-batch" disabled>確認した書籍を一括貸出</button>
            </div>
        </div>
    </form>

    <script>
        (() => {
            const maxBooks = 10;
            const input = document.getElementById('lend-batch-isbn');
            const addButton = document.getElementById('add-lend-isbn');
            const queueBody = document.getElementById('lend-book-queue');
            const count = document.getElementById('lend-queue-count');
            const saveButton = document.getElementById('save-lend-batch');
            const status = document.getElementById('lend-scan-status');
            const form = document.getElementById('lend-batch-form');
            const lookupUrl = form.dataset.lookupUrl;
            const restoredIsbns = JSON.parse(form.dataset.restoredBooks || '[]');
            const queue = Array.isArray(restoredIsbns)
                ? restoredIsbns.map((isbn) => ({ isbn: String(isbn || ''), title: '', userName: '', state: 'pending', error: '' }))
                : [];
            let lookingUp = false;

            const setStatus = (message, isError = false) => {
                status.textContent = message;
                status.className = isError ? 'small mt-2 text-danger' : 'small mt-2 text-secondary';
            };

            const updateControls = () => {
                count.textContent = `${queue.length} / ${maxBooks}冊`;
                const busy = queue.some((item) => item.state === 'pending' || item.state === 'loading');
                input.disabled = queue.length >= maxBooks;
                addButton.disabled = queue.length >= maxBooks;
                saveButton.disabled = queue.length === 0 || busy || queue.some((item) => item.state !== 'ready');
            };

            const render = () => {
                queueBody.replaceChildren();
                if (queue.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 5;
                    cell.className = 'text-center text-secondary p-4';
                    cell.textContent = 'ISBNを読み取ると、ここに貸出対象が追加されます。';
                    row.appendChild(cell);
                    queueBody.appendChild(row);
                    updateControls();
                    return;
                }
                queue.forEach((item, index) => {
                    const row = document.createElement('tr');
                    const isbn = document.createElement('td');
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = `isbns[${index}]`;
                    hidden.value = item.isbn;
                    isbn.append(hidden, document.createTextNode(item.isbn));
                    row.appendChild(isbn);
                    [item.title || '—', item.userName || '—'].forEach((value) => {
                        const cell = document.createElement('td');
                        cell.textContent = value;
                        row.appendChild(cell);
                    });
                    const state = document.createElement('td');
                    state.className = item.state === 'failed' ? 'text-danger small' : 'small';
                    state.textContent = item.state === 'ready' ? '貸出可能（承認済み）'
                        : item.state === 'loading' ? '確認中'
                        : item.state === 'failed' ? (item.error || '貸出対象外') : '確認待ち';
                    row.appendChild(state);
                    const action = document.createElement('td');
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'btn btn-sm btn-outline-danger';
                    remove.textContent = '削除';
                    remove.addEventListener('click', () => { queue.splice(index, 1); render(); input.focus(); });
                    action.appendChild(remove);
                    row.appendChild(action);
                    queueBody.appendChild(row);
                });
                updateControls();
            };

            const processQueue = async () => {
                if (lookingUp) return;
                lookingUp = true;
                try {
                    let item;
                    while ((item = queue.find((entry) => entry.state === 'pending'))) {
                        item.state = 'loading';
                        render();
                        try {
                            const response = await fetch(`${lookupUrl}?isbn=${encodeURIComponent(item.isbn)}&mode=lend`, { headers: { Accept: 'application/json' } });
                            const data = await response.json();
                            if (!response.ok) throw new Error(data.message || '貸出対象を確認できませんでした。');
                            item.title = String(data.title || '');
                            item.userName = String(data.user_name || '');
                            item.state = 'ready';
                        } catch (error) {
                            item.error = error instanceof Error ? error.message : '貸出対象を確認できませんでした。';
                            const index = queue.indexOf(item);
                            if (index !== -1) {
                                queue.splice(index, 1);
                                setStatus(item.error, true);
                            }
                        }
                        render();
                    }
                } finally {
                    lookingUp = false;
                    updateControls();
                    input.focus();
                }
            };

            const addIsbn = () => {
                clearAutoScanTimer();

                const isbn = input.value.replace(/[\s-]+/g, '').trim().toUpperCase();
                if (!isbn) return setStatus('先にISBNを読み取ってください。', true);
                if (!/^(?:\d{13}|\d{9}[\dX])$/.test(isbn)) return setStatus('ISBNを正しく読み取れませんでした。再度スキャンしてください。', true);
                if (queue.some((item) => item.isbn === isbn)) return setStatus('このISBNはすでに一覧にあります。', true);
                if (queue.length >= maxBooks) return setStatus(`一度に貸出できるのは${maxBooks}冊までです。`, true);
                queue.push({ isbn, title: '', userName: '', state: 'pending', error: '' });
                input.value = '';
                setStatus('ISBNを追加しました。続けてスキャンできます。');
                render();
                processQueue();
            };

            let autoScanTimer = null;

            const clearAutoScanTimer = () => {
                if (autoScanTimer !== null) {
                    clearTimeout(autoScanTimer);
                    autoScanTimer = null;
                }
            };

            input.addEventListener('input', () => {
                clearAutoScanTimer();

                const normalized = input.value.replace(/[\s-]+/g, '').trim().toUpperCase();

                if (/^(?:\d{13}|\d{9}[\dX])$/.test(normalized)) {
                    autoScanTimer = setTimeout(() => {
                        autoScanTimer = null;
                        addIsbn();
                    }, 500);
                }
            });

            input.addEventListener('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); addIsbn(); } });
            addButton.addEventListener('click', addIsbn);
            render();
            if (queue.length) processQueue();
        })();
    </script>

@endsection
