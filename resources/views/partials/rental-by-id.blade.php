@if ($candidates->isNotEmpty())
    <details class="card card-body mb-4">
        <summary>書籍ID・書名で{{ $action }}</summary>
        <form action="{{ $url }}" method="POST" class="input-group mt-3">
            @csrf
            <select name="book_id" class="form-select" aria-label="{{ $action }}する書籍" required>
                <option value="">書籍を選択してください</option>
                @foreach ($candidates as $candidate)
                    <option value="{{ $candidate->id }}">ID {{ $candidate->id }}：{{ $candidate->title }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary">{{ $action }}を確定</button>
        </form>
    </details>
@endif
