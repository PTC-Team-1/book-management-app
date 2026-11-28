@props([
    'status',
    'title',
    'message',
    'actionLabel' => 'トップページへ戻る',
    'actionUrl' => '/',
])

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | 書籍管理システム</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Noto+Sans+JP:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
</head>
<body class="bg-light text-dark min-vh-100 d-flex align-items-center">
    <main class="container py-5">
        <section class="card border-0 shadow-sm mx-auto" style="max-width: 42rem;" aria-labelledby="error-title">
            <div class="card-body p-4 p-md-5 text-center">
                <p class="display-3 fw-bold text-primary mb-2" aria-hidden="true">{{ $status }}</p>
                <h1 id="error-title" class="h3 fw-bold mb-3">{{ $title }}</h1>
                <p class="text-secondary mb-4">{{ $message }}</p>
                <a href="{{ $actionUrl }}" class="btn btn-primary px-4">{{ $actionLabel }}</a>
            </div>
        </section>
    </main>
</body>
</html>
