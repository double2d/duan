@if ($book->cover_image)
    <img src="{{ $book->cover_image }}" alt="Bìa sách {{ $book->title }}" loading="lazy" decoding="async" data-book-cover>
@endif
<div class="book-cover-fallback" @if($book->cover_image) hidden @endif>
    <i class="bi bi-journal-bookmark" aria-hidden="true"></i>
    <strong>{{ \Illuminate\Support\Str::limit($book->title, 60) }}</strong>
    <small>{{ $book->author }}</small>
</div>
