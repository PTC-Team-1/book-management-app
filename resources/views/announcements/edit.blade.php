@extends('layouts.admin')

@section('title', 'お知らせ編集')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-2">お知らせ編集</h1>
        <p class="text-secondary mb-0">公開中のお知らせを編集できます。</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form action="{{ route('admin.announcements.update', $announcement) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="title" class="form-label fw-semibold">
                        タイトル <span class="required-mark" aria-hidden="true">*</span><span class="visually-hidden">必須</span>
                    </label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        class="form-control @error('title') is-invalid @enderror"
                        value="{{ old('title', $announcement->title) }}"
                        maxlength="255"
                        required
                    >
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="body" class="form-label fw-semibold">
                        本文 <span class="required-mark" aria-hidden="true">*</span><span class="visually-hidden">必須</span>
                    </label>
                    <textarea
                        id="body"
                        name="body"
                        class="form-control @error('body') is-invalid @enderror"
                        rows="5"
                        maxlength="5000"
                        required
                    >{{ old('body', $announcement->body) }}</textarea>
                    @error('body')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary">
                        キャンセル
                    </a>
                    <button type="submit" class="btn btn-primary">更新する</button>
                </div>
            </form>
        </div>
    </div>
@endsection
