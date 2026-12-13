<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InputValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_query_arrays_are_rejected_without_server_errors(): void
    {
        foreach (['q', 'category', 'tag', 'supplier', 'sort', 'min_price', 'max_price', 'sale', 'page'] as $key) {
            $this->getJson(route('books.index', [$key => ['invalid']]))->assertUnprocessable();
        }
        $this->getJson(route('books.suggest', ['q' => ['invalid']]))->assertUnprocessable();
    }

    public function test_report_dates_and_admin_filters_are_validated(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['admin.reports.index', 'admin.reports.exportCsv', 'admin.orders.index', 'admin.import-receipts.index'] as $route) {
            $this->getJson(route($route, ['from_date' => 'not-a-date']))->assertUnprocessable();
        }
    }

    public function test_invalid_book_tags_do_not_create_partial_records(): void
    {
        $book = Book::factory()->create();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->postJson(route('admin.books.store'), [
            'title' => 'Invalid tag book', 'author' => 'Tác giả', 'category_id' => $book->category_id,
            'supplier_id' => $book->supplier_id, 'price' => 100000, 'stock_quantity' => 5, 'tags' => [999999],
        ])->assertUnprocessable();
        $this->assertDatabaseMissing('books', ['title' => 'Invalid tag book']);
    }

    public function test_login_rejects_a_password_array(): void
    {
        $this->postJson(route('login.post'), ['email' => 'somebody@example.test', 'password' => ['invalid']])->assertUnprocessable();
    }
}
