@extends('layouts.general')

@section('title', 'トップページ')

@section('content')
<div class="home-page-content">
<section class="news-panel mb-5" aria-labelledby="news-title">
        <div class="news-heading">
            <span class="news-eyebrow">LIBRARY UPDATE</span>
            <h2 class="news-title" id="news-title">NEWS</h2>
        </div>

        <div class="news-list">
            @forelse ($news as $item)
                <div class="news-item">
                    <time class="news-date" datetime="{{ $item['created_at']->copy()->setTimezone('Asia/Tokyo')->toDateString() }}">
                        {{ $item['created_at']->copy()->setTimezone('Asia/Tokyo')->format('Y.m.d') }}
                    </time>
                    @if ($item['type'] === 'announcement')
                        <div class="news-item-content">
                            <span class="badge bg-info text-dark mb-1">お知らせ</span>
                            <h3 class="news-item-title mb-1">
                                <a href="{{ route('announcements.show', $item['id']) }}" class="news-item-title">
                                    {{ $item['title'] }}
                                </a>
                            </h3>
                        </div>
                    @else
                        <div class="news-item-content">
                            <span class="badge bg-danger mb-1">新着</span>
                            <a href="/books/{{ $item['id'] }}" class="news-item-title d-block">
                                「{{ $item['title'] }}」が追加されました
                            </a>
                        </div>
                    @endif
                </div>
            @empty
                <p class="news-empty mb-0">現在お知らせはありません。</p>
            @endforelse
        </div>
    </section>

    <section class="catalog-heading mb-4" aria-labelledby="catalog-title">
        <div>
            <h1 class="h3 fw-bold mb-2" id="catalog-title">書籍一覧</h1>
            <p class="text-secondary mb-0">登録されている書籍を確認できます。</p>
        </div>
        <div class="catalog-count" aria-label="登録書籍数">
            <span class="catalog-count-label">登録書籍数</span>
            <div class="catalog-count-value">
                <strong>{{ count($books) }}</strong>
                <span>冊</span>
            </div>
        </div>
    </section>

    @if (count($books) > 0)

        <div id="book-catalog" class="row g-4">
            @include('partials.book-cards', ['books' => $books])
        </div>

        <div
            id="book-catalog-sentinel"
            data-load-url="{{ route('books.load') }}"
            data-next-cursor="{{ $books->nextCursor()?->encode() }}"
            @if (! $books->hasMorePages()) hidden @endif
        ></div>
        <p id="book-catalog-status" class="visually-hidden" role="status" aria-live="polite"></p>

    @else

        <!-- 書籍が存在しない場合 -->
        <div class="alert alert-info text-center py-4">
            登録されている書籍はありません。
        </div>

    @endif
</div>

@if ($books->isNotEmpty() && $books->hasMorePages())
    <script>
        (() => {
            const catalog = document.getElementById('book-catalog');
            const sentinel = document.getElementById('book-catalog-sentinel');
            const status = document.getElementById('book-catalog-status');
            let isLoading = false;

            const loadBooks = async () => {
                const nextCursor = sentinel.dataset.nextCursor;

                if (isLoading || !nextCursor) {
                    return;
                }

                isLoading = true;
                observer.unobserve(sentinel);
                status.textContent = '書籍を読み込んでいます。';

                try {
                    const url = new URL(sentinel.dataset.loadUrl, window.location.origin);
                    url.searchParams.set('cursor', nextCursor);

                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                    });

                    if (!response.ok) {
                        throw new Error('書籍を取得できませんでした。');
                    }

                    const data = await response.json();
                    catalog.insertAdjacentHTML('beforeend', data.html);
                    sentinel.dataset.nextCursor = data.next_cursor ?? '';

                    if (!data.has_more) {
                        sentinel.hidden = true;
                        observer.disconnect();
                    }

                    status.textContent = '書籍を読み込みました。';
                } catch (error) {
                    status.textContent = '書籍を取得できませんでした。';
                    console.error(error);
                } finally {
                    isLoading = false;

                    if (!sentinel.hidden) {
                        observer.observe(sentinel);
                    }
                }
            };

            const observer = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    loadBooks();
                }
            }, { rootMargin: '300px 0px' });

            observer.observe(sentinel);
        })();
    </script>
@endif

@endsection
