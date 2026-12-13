@extends('layouts.app')

@section('title', 'Trang chủ — Sóng Xanh Books')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Tìm cuốn sách tiếp theo của bạn</h1>
            <p>Khám phá sách mới, chọn điều bạn yêu thích và bắt đầu một hành trình đọc.</p>
        </div>
        <a href="{{ route('books.index') }}" class="btn btn-primary" aria-label="Khám phá tất cả sách"><i class="bi bi-arrow-up-right" aria-hidden="true"></i>Khám phá kho sách</a>
    </div>

    <div class="library-stats" aria-label="Nhà sách trong những con số">
        @foreach ([
            ['books_count', 'Đầu sách', 'books.index'],
            ['categories_count', 'Thể loại', 'books.index'],
            ['suppliers_count', 'Nhà xuất bản đối tác', 'books.index'],
            ['reviews_count', 'Đánh giá từ bạn đọc', 'home'],
        ] as [$statKey, $statLabel, $statRoute])
            <a class="library-stat" href="{{ $statKey === 'categories_count' ? '#categories' : ($statKey === 'reviews_count' ? '#reader-reviews' : route($statRoute)) }}">
                <div><span>{{ $statLabel }}</span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></div>
                <strong>{{ number_format($stats[$statKey], 0, ',', '.') }}</strong>
            </a>
        @endforeach
    </div>

    <section id="categories" aria-labelledby="categories-title">
        <div class="section-heading"><h2 id="categories-title">Bạn muốn đọc gì?</h2><a href="{{ route('books.index') }}">Tất cả sách <i class="bi bi-chevron-right" aria-hidden="true"></i></a></div>
        <div class="category-toolbar">
            <a href="{{ route('books.index') }}" class="category-chip active"><i class="bi bi-grid" aria-hidden="true"></i>Tất cả sách</a>
            @forelse ($categories as $category)
                <a href="{{ route('books.index', ['category' => $category->slug]) }}" class="category-chip"><span>{{ $category->name }}</span><span class="category-count">{{ $category->books_count }}</span></a>
            @empty
                <span class="text-muted small">Danh mục sách đang được cập nhật.</span>
            @endforelse
        </div>
        @if ($tags->isNotEmpty())
            <div class="trending-links"><span>Khám phá thêm:</span>@foreach ($tags as $tag)<a href="{{ route('books.index', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a>@endforeach</div>
        @endif
    </section>

    <section class="store-section" aria-labelledby="bestsellers-title">
        <div class="section-heading"><h2 id="bestsellers-title">Được bạn đọc lựa chọn</h2><a href="{{ route('books.index', ['sort' => 'bestseller']) }}">Xem sách bán chạy <i class="bi bi-chevron-right" aria-hidden="true"></i></a></div>
        @if ($featuredBooks->isNotEmpty())
            <div class="book-grid">@foreach ($featuredBooks as $book)@include('components.book-card', ['book' => $book, 'showSold' => true])@endforeach</div>
        @else
            <div class="empty-panel"><i class="bi bi-journals fs-3 d-block mb-2" aria-hidden="true"></i>Sách đang được cập nhật. Bạn có thể quay lại kho sách sau.</div>
        @endif
    </section>

    <section class="store-section" aria-labelledby="new-books-title">
        <div class="section-heading"><h2 id="new-books-title">Mới trên kệ sách</h2><a href="{{ route('books.index', ['sort' => 'newest']) }}">Xem tất cả <i class="bi bi-chevron-right" aria-hidden="true"></i></a></div>
        @if ($newBooks->isNotEmpty())
            <div class="new-books-panel">
                @foreach ($newBooks as $book)
                    <a href="{{ route('books.show', $book->slug) }}" class="new-book-row"><i class="bi bi-journal-bookmark" aria-hidden="true"></i><div><strong>{{ $book->title }}</strong><small>{{ $book->author }} · {{ $book->category?->name ?? 'Sách mới' }}@if($book->published_year) · {{ $book->published_year }}@endif</small></div><span class="new-book-price">{{ number_format((float) ($book->sale_price ?? $book->price), 0, ',', '.') }}đ</span><i class="bi bi-chevron-right text-muted" aria-hidden="true"></i></a>
                @endforeach
            </div>
        @else
            <div class="empty-panel">Chưa có sách mới. <a href="{{ route('books.index') }}">Khám phá kho sách</a></div>
        @endif
    </section>

    <section class="store-section" id="reader-reviews" aria-labelledby="reviews-title">
        <div class="section-heading"><h2 id="reviews-title">Góc bạn đọc</h2></div>
        @if ($reviews->isNotEmpty())
            <div class="review-grid">
                @foreach ($reviews as $review)
                    <article class="review-note">
                        <div class="text-warning small mb-2" aria-label="{{ $review->rating }} trên 5 sao">@for ($star = 1; $star <= 5; $star++)<i class="bi {{ $star <= $review->rating ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>@endfor</div>
                        <p>{{ \Illuminate\Support\Str::limit($review->comment, 160) }}</p>
                        <strong>{{ $review->user?->name ?? 'Bạn đọc' }}</strong>
                        @if ($review->book)<a href="{{ route('books.show', $review->book->slug) }}">{{ $review->book->title }}</a>@endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty-panel">Chưa có đánh giá từ bạn đọc.</div>
        @endif
    </section>

    <section class="store-about" aria-labelledby="about-title"><div><h2 id="about-title">Một chút về Sóng Xanh Books</h2><p>Nhà sách trực tuyến chuyên sách mới chính hãng từ các nhà xuất bản uy tín. Tìm sách, xem tồn kho và đặt mua ngay trong một không gian.</p></div><a class="btn btn-ocean-outline btn-sm" href="tel:0888213445"><i class="bi bi-telephone" aria-hidden="true"></i>Liên hệ nhà sách</a></section>
@endsection
