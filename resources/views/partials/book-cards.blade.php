@foreach ($books as $book)
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm book-catalog-card">
            <div class="book-catalog-cover-stage">
                <a href="{{ route('books.detail', ['book' => $book->id]) }}"
                   class="book-card-cover-link d-flex justify-content-center align-items-center text-decoration-none"
                   aria-label="{{ $book->title }}の詳細を見る">
                    @if (!empty($book->cover_image_path))
                        <img src="{{ asset('storage/' . $book->cover_image_path) }}"
                             alt="{{ $book->title }}"
                             class="book-catalog-cover-image img-fluid">
                    @else
                        <div class="book-thumbnail-placeholder home-book-thumbnail-placeholder d-flex flex-column justify-content-center align-items-center gap-2 w-100 h-100 rounded">
                            <svg class="home-book-thumbnail-placeholder-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="M12 6.5c-1.6-1.1-3.3-1.6-5.3-1.6H4v13.8h3c2 0 3.8.5 5 1.5 1.2-1 3-1.5 5-1.5h3V4.9h-2.7c-2 0-3.7.5-5.3 1.6Z"/>
                                <path d="M12 6.5v13.7"/>
                            </svg>
                            <span class="small fw-medium text-nowrap">書籍画像なし</span>
                        </div>
                    @endif
                </a>
                <span class="book-catalog-category">{{ $book->category->name }}</span>
            </div>

            <div class="card-body book-catalog-card-body">
                <h2 class="fw-bold mb-2 book-catalog-card-title">
                    <a href="{{ route('books.detail', ['book' => $book]) }}" class="book-card-title-link">
                        {{ $book->title }}
                    </a>
                </h2>
                <p class="book-catalog-byline mb-2">
                    {{ $book->author ?? '未登録' }}
                    <span aria-hidden="true">/</span>
                    {{ $book->publisher ?? '未登録' }}
                </p>
                <p class="book-catalog-description small mb-0">{{ $book->description ?? '未登録' }}</p>
                <div class="d-flex align-items-center justify-content-between gap-2 mt-3">
                    <span class="small text-secondary">貸出状況</span>
                    <span @class([
                        'badge',
                        'bg-success' => $book->status === \App\Models\Book::STATUS_AVAILABLE,
                        'bg-warning text-dark' => $book->status === \App\Models\Book::STATUS_RESERVED,
                        'bg-secondary' => $book->status === \App\Models\Book::STATUS_RENTED,
                    ])>
                        {{ $book->label() }}
                    </span>
                </div>
            </div>
            <div class="card-footer bg-white book-catalog-card-footer">
                <a href="{{ route('books.detail', ['book' => $book]) }}" class="btn btn-outline-primary btn-sm w-100">詳細を見る</a>
            </div>
        </div>
    </div>
@endforeach
