@forelse ($bookRequests as $bookRequest)
    <article class="card border-0 shadow-sm mb-3">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
                <h3 class="h5 fw-bold mb-0">{{ $bookRequest->title }}</h3>
                <span @class([
                    'badge align-self-start',
                    'text-bg-info' => $bookRequest->status === \App\Models\BookRequest::STATUS_PENDING,
                    'text-white' => $bookRequest->status === \App\Models\BookRequest::STATUS_PENDING,
                    'text-bg-warning' => $bookRequest->status === \App\Models\BookRequest::STATUS_REVIEWING,
                    'text-bg-success' => $bookRequest->status === \App\Models\BookRequest::STATUS_PURCHASED,
                    'text-bg-secondary' => $bookRequest->status === \App\Models\BookRequest::STATUS_DECLINED,
                ])>
                    {{ $statuses[$bookRequest->status] ?? $bookRequest->status }}
                </span>
            </div>
            <dl class="row small mb-0">
                <dt class="col-sm-3 text-secondary">著者</dt>
                <dd class="col-sm-9">{{ $bookRequest->author ?: '未入力' }}</dd>
                <dt class="col-sm-3 text-secondary">ISBN</dt>
                <dd class="col-sm-9">{{ $bookRequest->isbn ?: '未入力' }}</dd>
                @if ($bookRequest->user_id === Auth::id())
                    <dt class="col-sm-3 text-secondary">リクエスト理由</dt>
                    <dd class="col-sm-9">{{ $bookRequest->reason }}</dd>
                @endif
                @if ($bookRequest->user_id === Auth::id() && $bookRequest->admin_note)
                    <dt class="col-sm-3 text-secondary">管理者からのコメント</dt>
                    <dd class="col-sm-9 mb-0">{{ $bookRequest->admin_note }}</dd>
                @endif
            </dl>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                @if (Auth::user()->role === 'general')
                    <form action="{{ route('book-requests.likes.toggle', $bookRequest) }}" method="POST" data-like-form>
                        @csrf
                        <button type="submit"
                                class="btn btn-sm {{ $bookRequest->liked_by_me ? 'btn-primary' : 'btn-outline-primary' }}"
                                aria-pressed="{{ $bookRequest->liked_by_me ? 'true' : 'false' }}"
                                aria-label="{{ $bookRequest->liked_by_me ? 'いいねを取り消す' : 'いいね' }}"
                                title="{{ $bookRequest->liked_by_me ? 'いいねを取り消す' : 'いいね' }}"
                                data-like-button>
                            <span class="book-request-like-icon" aria-hidden="true">👍</span>
                            <span class="ms-1">いいね</span>
                            <span class="book-request-like-count ms-1" data-like-count>{{ $bookRequest->likes_count }}人</span>
                        </button>
                        <span class="visually-hidden" data-like-status role="status" aria-live="polite"></span>
                    </form>
                @else
                    <span class="text-primary small">いいね: {{ $bookRequest->likes_count }}人</span>
                @endif
                <p class="text-secondary small mb-0">
                    申請日: {{ $bookRequest->created_at->copy()->setTimezone('Asia/Tokyo')->format('Y年m月d日 H:i') }}
                </p>
            </div>
        </div>
    </article>
@empty
    <div class="alert alert-light border text-secondary">
        該当するリクエストはありません。
    </div>
@endforelse

{{ $bookRequests->links('pagination::bootstrap-5') }}
