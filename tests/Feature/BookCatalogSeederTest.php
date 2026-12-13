<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\OrderItem;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_can_be_reimported_without_duplicates_or_losing_existing_links(): void
    {
        $this->seed();
        $this->assertSame(30, Book::count());
        $linkedBookIds = OrderItem::pluck('book_id')->all();
        $custom = Book::factory()->create(['title' => 'Sách riêng của cửa hàng', 'cover_image' => '/uploads/custom-cover.jpg']);
        $catalogBook = Book::where('slug', 'brave-new-world-the-gioi-moi-huy-hoang')->firstOrFail();
        $catalogBook->update(['stock_quantity' => 7]);

        $this->seed(BookCatalogSeeder::class);

        $this->assertSame(31, Book::count());
        $this->assertSame($linkedBookIds, OrderItem::pluck('book_id')->all());
        $this->assertSame('Sách riêng của cửa hàng', $custom->fresh()->title);
        $this->assertSame('/uploads/custom-cover.jpg', $custom->fresh()->cover_image);
        $this->assertSame(7, $catalogBook->fresh()->stock_quantity);

        foreach (Book::where('id', '!=', $custom->id)->get() as $book) {
            $this->assertStringStartsWith('/images/books/', $book->cover_image);
            $this->assertFileExists(public_path(ltrim($book->cover_image, '/')));
        }

        $this->get(route('books.show', $catalogBook->slug))->assertOk()->assertSee('Aldous Huxley')->assertSee($catalogBook->cover_image);
    }
}
