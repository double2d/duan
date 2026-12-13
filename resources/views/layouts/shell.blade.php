<!DOCTYPE html>
<html lang="vi" data-theme="light" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sóng Xanh Books')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bookstore.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bookstore-motion.css') }}">
    <script src="{{ asset('js/bookstore.js') }}"></script>
    <script src="{{ asset('js/bookstore-motion.js') }}" defer></script>
    @stack('styles')
</head>
<body class="bookstore-app {{ $isAdmin ? 'admin-app' : 'store-app' }}">
    <div class="visually-hidden" id="motion-status" role="status" aria-live="polite" aria-atomic="true"></div>
    @if (!$isAdmin)
        <aside class="cart-feedback no-print" id="cart-feedback" aria-label="Thông báo giỏ hàng" hidden>
            <i class="bi bi-bag-check" aria-hidden="true"></i>
            <div><p data-cart-message></p><a href="{{ route('cart.index') }}">Xem giỏ hàng <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
            <button type="button" class="icon-button" data-cart-feedback-close aria-label="Đóng thông báo giỏ hàng"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </aside>
    @endif
    @php
        $navCategories = $isAdmin ? collect() : \App\Models\Category::orderBy('name')->get();
        $cartCount = $isAdmin ? 0 : \App\Http\Controllers\CartController::getCartCount();
        $pageTitle = trim(explode('—', $__env->yieldContent('title', 'Sóng Xanh Books'))[0]);
    @endphp
    <a class="skip-link" href="#main-content">Chuyển đến nội dung</a>
    <button class="sidebar-backdrop" type="button" data-menu-close aria-label="Đóng menu" tabindex="-1" hidden></button>
    <aside class="app-sidebar no-print" id="app-sidebar" aria-label="Điều hướng chính">
        <a class="app-brand" href="{{ route($isAdmin ? 'admin.dashboard' : 'home') }}" title="Sóng Xanh Books">
            <span class="brand-mark" aria-hidden="true"><i class="bi bi-book-half"></i></span>
            <span class="brand-name">Sóng Xanh <span>Books</span></span>
        </a>
        <div class="sidebar-context"><i class="bi {{ $isAdmin ? 'bi-shield-check' : 'bi-shop' }}" aria-hidden="true"></i><span>{{ $isAdmin ? 'Không gian quản trị' : 'Nhà sách của bạn' }}</span></div>
        <nav class="sidebar-nav">
            @if ($isAdmin)
                @foreach ([
                    ['Vận hành', 'green', [
                        ['admin.dashboard', 'admin.dashboard', 'bi-grid', 'Tổng quan'],
                        ['admin.orders.*', 'admin.orders.index', 'bi-receipt', 'Đơn hàng'],
                        ['admin.import-receipts.*', 'admin.import-receipts.index', 'bi-box-arrow-in-down', 'Nhập kho'],
                    ]],
                    ['Kho sách', 'blue', [
                        ['admin.books.*', 'admin.books.index', 'bi-journal-bookmark', 'Sách'],
                        ['admin.categories.*', 'admin.categories.index', 'bi-collection', 'Danh mục'],
                        ['admin.tags.*', 'admin.tags.index', 'bi-tag', 'Thẻ sách'],
                        ['admin.suppliers.*', 'admin.suppliers.index', 'bi-buildings', 'Nhà cung cấp'],
                    ]],
                    ['Khách hàng & dữ liệu', 'amber', [
                        ['admin.users.*', 'admin.users.index', 'bi-people', 'Người dùng'],
                        ['admin.reviews.*', 'admin.reviews.index', 'bi-chat-square-text', 'Đánh giá'],
                        ['admin.reports.*', 'admin.reports.index', 'bi-bar-chart', 'Báo cáo'],
                    ]],
                ] as [$groupLabel, $groupColor, $groupLinks])
                    <div class="nav-group">
                        <p class="nav-group-label"><span class="nav-dot {{ $groupColor }}" aria-hidden="true"></span><span>{{ $groupLabel }}</span></p>
                        @foreach ($groupLinks as [$pattern, $destination, $icon, $label])
                            <a class="rail-link {{ request()->routeIs($pattern) ? 'is-active' : '' }}" href="{{ route($destination) }}" title="{{ $label }}" @if(request()->routeIs($pattern)) aria-current="page" @endif><i class="bi {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></a>
                        @endforeach
                    </div>
                @endforeach
            @else
                <div class="nav-group">
                    <p class="nav-group-label"><span class="nav-dot green" aria-hidden="true"></span><span>Khám phá</span></p>
                    <a class="rail-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}" title="Trang chủ" @if(request()->routeIs('home')) aria-current="page" @endif><i class="bi bi-grid" aria-hidden="true"></i><span>Trang chủ</span></a>
                    <a class="rail-link {{ request()->routeIs('books.*') && !request('sort') && !request('sale') && !request('category') ? 'is-active' : '' }}" href="{{ route('books.index') }}" title="Tất cả sách"><i class="bi bi-journals" aria-hidden="true"></i><span>Tất cả sách</span></a>
                    <a class="rail-link {{ request()->routeIs('books.index') && request('sort') === 'newest' ? 'is-active' : '' }}" href="{{ route('books.index', ['sort' => 'newest']) }}" title="Sách mới"><i class="bi bi-clock-history" aria-hidden="true"></i><span>Sách mới</span></a>
                    <a class="rail-link {{ request()->routeIs('books.index') && request('sort') === 'bestseller' ? 'is-active' : '' }}" href="{{ route('books.index', ['sort' => 'bestseller']) }}" title="Bán chạy"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i><span>Bán chạy</span></a>
                    <a class="rail-link {{ request()->routeIs('books.index') && request('sale') ? 'is-active' : '' }}" href="{{ route('books.index', ['sale' => 1]) }}" title="Đang giảm giá"><i class="bi bi-tag" aria-hidden="true"></i><span>Đang giảm giá</span></a>
                </div>
                @if ($navCategories->isNotEmpty())
                    <div class="nav-group">
                        <p class="nav-group-label"><span class="nav-dot blue" aria-hidden="true"></span><span>Thể loại sách</span></p>
                        @foreach ($navCategories as $category)
                            <a class="rail-link {{ request()->routeIs('books.index') && request('category') === $category->slug ? 'is-active' : '' }}" href="{{ route('books.index', ['category' => $category->slug]) }}" title="{{ $category->name }}"><i class="bi bi-bookmark" aria-hidden="true"></i><span>{{ $category->name }}</span></a>
                        @endforeach
                    </div>
                @endif
                <div class="nav-group">
                    <p class="nav-group-label"><span class="nav-dot amber" aria-hidden="true"></span><span>Cá nhân</span></p>
                    <a class="rail-link {{ request()->routeIs('cart.*') ? 'is-active' : '' }}" href="{{ route('cart.index') }}" title="Giỏ hàng"><i class="bi bi-bag" aria-hidden="true"></i><span>Giỏ hàng</span><span class="rail-count" data-cart-count @if(!$cartCount) hidden @endif>{{ $cartCount }}</span></a>
                    <a class="rail-link {{ request()->routeIs('orders.*') ? 'is-active' : '' }}" href="{{ route('orders.index') }}" title="Đơn hàng của tôi"><i class="bi bi-receipt" aria-hidden="true"></i><span>Đơn hàng của tôi</span></a>
                    <a class="rail-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}" href="{{ route('profile.edit') }}" title="Hồ sơ cá nhân"><i class="bi bi-person" aria-hidden="true"></i><span>Hồ sơ cá nhân</span></a>
                </div>
            @endif
        </nav>
        <div class="sidebar-bottom">
            @if ($isAdmin)
                <a class="rail-link" href="{{ route('home') }}" title="Xem nhà sách"><i class="bi bi-arrow-up-right-square" aria-hidden="true"></i><span>Xem nhà sách</span></a>
            @elseif (auth()->check() && auth()->user()->is_admin)
                <a class="rail-link" href="{{ route('admin.dashboard') }}" title="Trang quản trị"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Trang quản trị</span></a>
            @endif
            <button class="rail-link sidebar-fold" type="button" data-sidebar-fold aria-expanded="true" title="Thu gọn thanh bên" aria-label="Thu gọn thanh bên"><i class="bi bi-layout-sidebar" aria-hidden="true"></i><span>Thu gọn thanh bên</span></button>
        </div>
    </aside>
    <div class="app-workspace">
        <header class="app-topbar no-print">
            <button type="button" class="icon-button mobile-menu-button" data-menu-toggle aria-label="Mở menu điều hướng" aria-expanded="false" aria-controls="app-sidebar"><i class="bi bi-list" aria-hidden="true"></i></button>
            <nav class="app-breadcrumb" aria-label="Đường dẫn"><span>{{ $isAdmin ? 'Quản trị' : 'Nhà sách' }}</span><i class="bi bi-chevron-right" aria-hidden="true"></i><span aria-current="page">{{ $pageTitle }}</span></nav>
            @if (!$isAdmin)
                <form class="topbar-search" action="{{ route('books.index') }}" method="GET" role="search" data-suggest-url="{{ route('books.suggest') }}">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <label class="visually-hidden" for="nav-search-input">Tìm sách, tác giả hoặc ISBN</label>
                    <input type="search" name="q" id="nav-search-input" placeholder="Tìm sách, tác giả…" value="{{ request('q') }}" autocomplete="off" aria-controls="nav-search-suggest" aria-expanded="false">
                    <kbd aria-hidden="true">Ctrl K</kbd>
                    <div id="nav-search-suggest" class="search-suggestions" hidden></div>
                </form>
            @endif
            <div class="topbar-actions">
                <button class="icon-button" type="button" data-theme-toggle aria-label="Chuyển sang chế độ tối" title="Chuyển giao diện sáng / tối" aria-pressed="false"><i class="bi bi-sun" aria-hidden="true"></i></button>
                @auth
                    <div class="dropdown">
                        <button class="account-button" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tài khoản {{ auth()->user()->name }}">
                            <span class="account-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span><span class="account-name">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}</span><i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-header">{{ auth()->user()->name }}</span></li>
                            <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Hồ sơ cá nhân</a></li>
                            <li><a class="dropdown-item" href="{{ route('orders.index') }}">Đơn hàng của tôi</a></li>
                            @if(auth()->user()->is_admin)<li><a class="dropdown-item" href="{{ route($isAdmin ? 'home' : 'admin.dashboard') }}">{{ $isAdmin ? 'Xem nhà sách' : 'Trang quản trị' }}</a></li>@endif
                            <li><hr class="dropdown-divider"></li>
                            <li><form action="{{ route('logout') }}" method="POST">@csrf<button class="dropdown-item text-danger" type="submit">Đăng xuất</button></form></li>
                        </ul>
                    </div>
                @else
                    <a class="btn btn-primary btn-sm" href="{{ route('login') }}">Đăng nhập</a>
                @endauth
            </div>
        </header>
        <main class="app-content" id="main-content" tabindex="-1">
            @foreach (['success' => 'success', 'error' => 'danger'] as $messageKey => $messageType)
                @if (session($messageKey))
                    <div class="alert alert-{{ $messageType }} alert-dismissible fade show no-print" role="{{ $messageKey === 'error' ? 'alert' : 'status' }}">
                        <i class="bi {{ $messageKey === 'error' ? 'bi-exclamation-circle' : 'bi-check-circle' }} me-2" aria-hidden="true"></i>{{ session($messageKey) }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng thông báo"></button>
                    </div>
                @endif
            @endforeach
            @yield('content')
        </main>
        @if (!$isAdmin)
            <footer class="app-footer no-print">
                @if (config('app.env') === 'local')
                    <p class="w-100 mb-0">Danh mục minh họa · Giá tham khảo từ đơn vị phát hành. Tồn kho và đơn hàng là dữ liệu dùng thử.</p>
                @endif
                <div><strong>Sóng Xanh Books</strong><span>Nhà sách trực tuyến · Sách mới chính hãng</span></div>
                <nav aria-label="Hỗ trợ"><a href="tel:0888213445"><i class="bi bi-telephone" aria-hidden="true"></i> 0888 213 445</a><a href="https://www.facebook.com/chinkhaaa" target="_blank" rel="noopener noreferrer">Tư vấn Facebook <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></nav>
            </footer>
        @endif
    </div>
    <nav class="mobile-nav no-print" aria-label="Điều hướng nhanh">
        @if ($isAdmin)
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"><i class="bi bi-grid" aria-hidden="true"></i><span>Tổng quan</span></a>
            <a href="{{ route('admin.books.index') }}" class="{{ request()->routeIs('admin.books.*') ? 'is-active' : '' }}"><i class="bi bi-journals" aria-hidden="true"></i><span>Sách</span></a>
            <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'is-active' : '' }}"><i class="bi bi-receipt" aria-hidden="true"></i><span>Đơn hàng</span></a>
            <button type="button" data-menu-toggle aria-label="Mở tất cả mục quản trị" aria-controls="app-sidebar" aria-expanded="false"><i class="bi bi-three-dots" aria-hidden="true"></i><span>Thêm</span></button>
        @else
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}"><i class="bi bi-grid" aria-hidden="true"></i><span>Trang chủ</span></a>
            <a href="{{ route('books.index') }}" class="{{ request()->routeIs('books.*') ? 'is-active' : '' }}"><i class="bi bi-journals" aria-hidden="true"></i><span>Khám phá</span></a>
            <a href="{{ route('cart.index') }}" class="{{ request()->routeIs('cart.*') ? 'is-active' : '' }}"><i class="bi bi-bag" aria-hidden="true"></i><span data-cart-mobile-label>Giỏ hàng @if($cartCount)({{ $cartCount }})@endif</span></a>
            <a href="{{ route(auth()->check() ? 'profile.edit' : 'login') }}" class="{{ request()->routeIs('profile.*', 'login', 'register') ? 'is-active' : '' }}"><i class="bi bi-person" aria-hidden="true"></i><span>Tài khoản</span></a>
        @endif
    </nav>
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
