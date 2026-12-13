<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\ImportReceipt;
use App\Models\Order;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_without_catalog_data(): void
    {
        foreach (['/', '/books', '/books?q=unmatched-query', '/cart', '/login', '/register'] as $path) {
            $this->get($path)->assertOk()->assertSee('css/bookstore.css');
        }

        $this->get('/books?q=unmatched-query')->assertSee('Không tìm thấy sách phù hợp');
        $this->get('/cart')->assertSee('Giỏ hàng đang trống');
    }

    public function test_customer_can_use_the_catalog_cart_and_order_pages(): void
    {
        $this->seed();
        $customer = User::where('email', 'user@bookstore.vn')->firstOrFail();
        $book = Book::firstOrFail();
        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->get(route('books.show', $book->slug))->assertOk()->assertSee($book->title);
        $this->get(route('books.suggest', ['q' => $book->title]))->assertOk()->assertJsonFragment(['title' => $book->title]);
        $this->actingAs($customer);
        $this->post(route('cart.add', $book), ['quantity' => 1])->assertRedirect();
        $this->get(route('cart.index'))->assertOk()->assertSee($book->title);

        foreach ([
            route('checkout'),
            route('orders.index'),
            route('orders.show', $order),
            route('orders.success', $order),
            route('profile.edit'),
        ] as $path) {
            $this->get($path)->assertOk()->assertSee('css/bookstore.css');
        }

        $order->update(['payment_method' => 'banking']);
        $this->get(route('orders.payment', $order))->assertOk()->assertSee('Thông tin chuyển khoản');

        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_all_admin_sections_and_detail_forms_render(): void
    {
        $this->seed();
        $this->actingAs(User::where('is_admin', true)->firstOrFail());

        foreach ([
            route('admin.dashboard'),
            route('admin.books.index'),
            route('admin.books.create'),
            route('admin.books.edit', Book::firstOrFail()),
            route('admin.categories.index'),
            route('admin.tags.index'),
            route('admin.suppliers.index'),
            route('admin.suppliers.create'),
            route('admin.suppliers.show', Supplier::firstOrFail()),
            route('admin.suppliers.edit', Supplier::firstOrFail()),
            route('admin.suppliers.importForm', Supplier::firstOrFail()),
            route('admin.import-receipts.index'),
            route('admin.import-receipts.create'),
            route('admin.import-receipts.show', ImportReceipt::firstOrFail()),
            route('admin.orders.index'),
            route('admin.orders.show', Order::firstOrFail()),
            route('admin.users.index'),
            route('admin.users.show', User::firstOrFail()),
            route('admin.reviews.index'),
            route('admin.reports.index'),
        ] as $path) {
            $this->get($path)->assertOk()->assertSee('Không gian quản trị');
        }
    }
}
