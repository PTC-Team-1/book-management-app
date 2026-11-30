
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') | 管理者ページ</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Noto+Sans+JP:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
</head>

<body class="bg-light text-dark min-vh-100 d-flex flex-column">

    {{-- 2026年11月27日追記: ブランド表示と現在地表示を共通化し、管理画面内の移動先を判別しやすくする。 --}}
    <header class="app-header border-0 shadow-sm">

        <!-- ロゴ・一般ページへのリンク・ログアウト -->
        <div class="container py-2">
            <div class="header-main-row d-flex justify-content-between align-items-center py-3">

                <a href="{{ route('admin.books.create') }}"
                   class="navbar-brand d-flex align-items-center gap-1 text-white mb-0">
                    <img src="{{ asset('images/syrms-emblem-hex.png') }}"
                         alt=""
                         class="brand-mark">
                    <span class="brand-title">
                        <img src="{{ asset('images/syrms-wordmark.png') }}"
                             alt="SYRMS CORPORATION"
                             class="brand-wordmark">
                        <span class="brand-section">書籍管理システム</span>
                    </span>
                </a>

                <div class="header-account-controls">

                    <span class="badge header-admin-badge">ADMIN</span>

                    <!-- ログインユーザー名 -->
                    <span class="admin-user-name header-user-label text-white small">
                        {{ Auth::user()->name }} さん
                    </span>

                    <!-- 一般ページへのリンク -->
                    <a href="/"
                       class="btn btn-sm fw-semibold border-0 header-action header-page-action header-page-action--general">
                        一般ページへ
                    </a>

                    <!-- ログアウト -->
                    <form action="{{ route('logout') }}" method="POST" class="header-logout-form">
                        @csrf
                        <button type="submit"
                                class="btn btn-outline-light btn-sm header-action header-logout-action">
                            ログアウト
                        </button>
                    </form>

                </div>

            </div>
        </div>

        <!-- ナビゲーション -->
        <div class="header-nav">
            <div class="container py-2">
                <nav class="admin-navigation nav nav-pills gap-2">

                    <a href="{{ route('admin.books.create') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.books.create')])>
                        書籍登録
                    </a>

                    <a href="{{ route('admin.books.edit') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.books.edit*', 'admin.books.update', 'admin.books.delete.*', 'admin.books.destroy')])>
                        書籍編集
                    </a>

                    <a href="{{ route('admin.books.rentals.request.index') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.books.rentals.request.index')])>
                        書籍貸出申請
                    </a>

                    <a href="{{ route('admin.books.rentals.lend.index') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.books.rentals.lend.index')])>
                        書籍貸出
                    </a>

                    <a href="{{ route('admin.books.rentals.return.index') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.books.rentals.return.index')])>
                        書籍返却
                    </a>
                    
                    <a href="{{ route('admin.book-requests.index') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.book-requests.*')])>
                        書籍リクエスト管理
                    </a>

                    <a href="{{ route('admin.users.create') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.users.create', 'admin.users.store')])>
                        社員データ登録
                    </a>

                    <a href="{{ route('admin.users.edit') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.users.edit*', 'admin.users.update', 'admin.users.delete.*', 'admin.users.destroy')])>
                        社員データ編集
                    </a>

                    <a href="{{ route('admin.activity-logs.index') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.activity-logs.*')])>
                        操作履歴
                    </a>
                     <a href="{{ route('admin.announcements.index') }}"
                       @class(['nav-link', 'active' => request()->routeIs('admin.announcements.*')])>
                        お知らせ管理
                    </a>
                </nav>
            </div>
        </div>

    </header>

    <!-- メインコンテンツ -->
    <main class="container py-5 grow">
        @yield('content')
    </main>

    <!-- フッター -->
    <footer class="app-footer mt-auto">
        <div class="container py-4 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap justify-content-center align-items-center gap-2">
                <img src="{{ asset('images/syrms-wordmark.png') }}"
                     alt="SYRMS CORPORATION"
                     class="footer-wordmark-image">
                <span class="footer-product">書籍管理システム</span>
            </div>
            <small class="footer-copyright">
                &copy; {{ date('Y') }} SYRMS Corporation
            </small>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js">
    </script>

</body>
</html>
