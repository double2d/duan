@php
    $finalPrice = $book->sale_price ?? $book->price;
    $hasDiscount = $book->sale_price && $book->sale_price < $book->price;
    $discountPercent = $hasDiscount && $book->price > 0 ? round((($book->price - $book->sale_price) / $book->price) * 100) : 0;
    $avgRating = round((float) ($book->reviews_avg_rating ?? 0), 1);
@endphp
<article class="book-card h-100 d-flex flex-column">
    <a href="{{ route('books.show', $book->slug) }}" class="book-cover-box" aria-label="Xem {{ $book->title }}">
        @include('components.book-cover', ['book' => $book])
        @if ($hasDiscount)<span class="badge bg-danger position-absolute top-0 start-0 m-2">-{{ $discountPercent }}%</span>@endif
        @if ($book->is_featured)<span class="badge bg-primary position-absolute top-0 end-0 m-2">Nổi bật</span>@endif
    </a>
    <div class="book-meta">
        <div class="book-category"><span>{{ $book->category?->name ?? 'Sách mới' }}</span>@if($avgRating > 0)<span class="book-rating"><i class="bi bi-star-fill" aria-hidden="true"></i> {{ $avgRating }}</span>@endif</div>
        <a href="{{ route('books.show', $book->slug) }}" class="book-title">{{ $book->title }}</a>
        <div class="book-author">{{ $book->author }}</div>
        @if ($book->tags->isNotEmpty())<div class="book-tags">@foreach($book->tags->take(2) as $tag)<span class="badge">{{ $tag->name }}</span>@endforeach</div>@endif
        <div class="book-purchase">
            <div class="book-prices"><strong>{{ number_format((float) $finalPrice, 0, ',', '.') }}đ</strong>@if($hasDiscount)<del>{{ number_format((float) $book->price, 0, ',', '.') }}đ</del>@endif @if($showSold ?? false)<span class="book-sold">Đã bán {{ (int) ($book->sold_count ?? 0) }}</span>@endif</div>
            <div class="book-actions">
                <a href="{{ route('books.show', $book->slug) }}" class="btn btn-ocean-outline btn-sm">Xem chi tiết</a>
                @if ($book->stock_quantity > 0)
                    <form action="{{ route('cart.add', $book) }}" method="POST" data-cart-add>@csrf<input type="hidden" name="quantity" value="1"><button type="submit" class="btn btn-primary btn-sm" aria-label="Thêm {{ $book->title }} vào giỏ hàng" title="Thêm vào giỏ hàng"><i class="bi bi-bag-plus" aria-hidden="true"></i></button></form>
                @else
                    <button type="button" class="btn btn-primary btn-sm" disabled>Hết hàng</button>
                @endif
            </div>
        </div>
    </div>
</article>
