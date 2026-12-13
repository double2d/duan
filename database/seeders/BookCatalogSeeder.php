<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = json_decode(file_get_contents(database_path('data/books.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($catalog): void {
            $placeholders = Book::where('cover_image', 'like', 'https://placehold.co/%')->orderBy('id')->get();

            foreach ($catalog as $entry) {
                $category = Category::firstOrCreate(
                    ['slug' => Str::slug($entry['category'])],
                    ['name' => $entry['category'], 'description' => 'Sách '.$entry['category'].' chọn lọc.']
                );
                $supplier = Supplier::firstOrCreate(
                    ['name' => $entry['distributor']],
                    ['email' => 'catalog-'.Str::slug($entry['distributor']).'@example.test', 'phone' => '', 'is_active' => true]
                );
                $book = Book::where('slug', $entry['slug'])->first() ?? $placeholders->shift() ?? new Book;
                $book->fill([
                    'title' => $entry['title'],
                    'slug' => $entry['slug'],
                    'author' => $entry['author'],
                    'isbn' => $entry['isbn'],
                    'category_id' => $category->id,
                    'supplier_id' => $supplier->id,
                    'cover_image' => $entry['cover_image'],
                    'price' => $entry['price'],
                    'sale_price' => $entry['sale_price'],
                    'pages' => $entry['pages'],
                    'published_year' => $entry['published_year'],
                    'description' => $entry['description'],
                    'is_featured' => $entry['is_featured'],
                ]);

                if (! $book->exists) {
                    $book->stock_quantity = 0;
                    $book->is_active = true;
                }

                $book->save();
                $tagNames = ['Khuyên đọc'];

                if ($entry['sale_price'] !== null) {
                    $tagNames[] = 'Giảm giá';
                }

                if ($entry['published_year'] === (int) date('Y')) {
                    $tagNames[] = 'Sách mới';
                }

                $tagIds = collect($tagNames)->map(fn (string $name): int => Tag::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name]
                )->id);
                $book->tags()->sync($tagIds);
            }
        });
    }
}
