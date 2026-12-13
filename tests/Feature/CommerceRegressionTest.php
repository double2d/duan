<?php

namespace Tests\Feature;

use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Models\Book;
use App\Models\Cart;
use App\Models\ImportReceipt;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesOrders;
use Tests\TestCase;

class CommerceRegressionTest extends TestCase
{
    use CreatesOrders, RefreshDatabase;

    public function test_animated_cart_add_returns_server_count_and_respects_stock(): void
    {
        $book = Book::factory()->create(['stock_quantity' => 2, 'is_active' => true]);
        $this->postJson(route('cart.add', $book), ['quantity' => 1])
            ->assertOk()->assertJsonPath('success', true)->assertJsonPath('total_quantity', 1);
        $this->postJson(route('cart.add', $book), ['quantity' => 5])
            ->assertOk()->assertJsonPath('total_quantity', 2);
        $this->assertSame(2, session('cart')[$book->id]['quantity']);
        $book->update(['is_active' => false]);
        $this->postJson(route('cart.add', $book), ['quantity' => 1])->assertUnprocessable();
        $this->assertSame(2, session('cart')[$book->id]['quantity']);
    }

    public function test_animated_cart_add_updates_the_signed_in_cart(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['stock_quantity' => 3, 'is_active' => true]);
        $this->actingAs($user)->postJson(route('cart.add', $book), ['quantity' => 2])
            ->assertOk()->assertJsonPath('total_quantity', 2);
        $this->assertDatabaseHas('cart_items', ['book_id' => $book->id, 'quantity' => 2]);
    }

    public function test_checkout_uses_current_prices_and_rejects_an_empty_repeat(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['stock_quantity' => 5, 'price' => 100000, 'sale_price' => 80000]);
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['book_id' => $book->id, 'quantity' => 2]);
        $payload = ['customer_name' => $user->name, 'customer_email' => $user->email,
            'customer_phone' => '0912345678', 'shipping_address' => 'Địa chỉ kiểm thử', 'payment_method' => 'cod'];
        $this->actingAs($user)->post(route('checkout.place'), $payload)->assertRedirect();
        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'total_amount' => 160000]);
        $this->assertSame(3, $book->fresh()->stock_quantity);
        $this->post(route('checkout.place'), $payload)->assertRedirect(route('cart.index'));
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_checkout_rolls_back_if_any_book_lacks_stock(): void
    {
        $user = User::factory()->create();
        $books = [Book::factory()->create(['stock_quantity' => 5]), Book::factory()->create(['stock_quantity' => 1])];
        $cart = Cart::create(['user_id' => $user->id]);
        foreach ($books as $book) {
            $cart->items()->create(['book_id' => $book->id, 'quantity' => 2]);
        }
        $this->actingAs($user)->post(route('checkout.place'), [
            'customer_name' => $user->name, 'customer_email' => $user->email,
            'customer_phone' => '0912345678', 'shipping_address' => 'Địa chỉ', 'payment_method' => 'cod',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $books[0]->fresh()->stock_quantity);
        $this->assertDatabaseCount('cart_items', 2);
    }

    public function test_cancellation_restores_stock_only_once_with_stale_route_models(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['stock_quantity' => 3]);
        $order = $this->createOrder($user, $book);
        $stale = $order->fresh();
        $this->actingAs($user);
        app(OrderController::class)->cancel($order);
        app(OrderController::class)->cancel($stale);
        $this->assertSame(5, $book->fresh()->stock_quantity);
    }

    public function test_cart_quantity_rejects_non_positive_and_non_integer_values(): void
    {
        $book = Book::factory()->create(['stock_quantity' => 5]);
        foreach ([-1, 0, 1.5, ['unexpected']] as $quantity) {
            $this->postJson(route('cart.add', $book), ['quantity' => $quantity])->assertUnprocessable();
        }
        $this->assertSame(0, CartController::getCartCount());
    }

    public function test_import_rejects_books_from_another_supplier(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $book = Book::factory()->create();
        $supplier = Supplier::factory()->create();
        $stock = $book->stock_quantity;
        $this->actingAs($admin)->postJson(route('admin.import-receipts.store'), [
            'supplier_id' => $supplier->id, 'items' => [['book_id' => $book->id, 'quantity' => 2, 'import_price' => 50000]],
        ])->assertUnprocessable();
        $this->assertSame($stock, $book->fresh()->stock_quantity);
        $this->assertDatabaseCount('import_receipts', 0);
    }

    public function test_import_history_prevents_book_deletion(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $book = Book::factory()->create();
        $receipt = ImportReceipt::create(['supplier_id' => $book->supplier_id, 'user_id' => $admin->id, 'total_amount' => 50000]);
        $receipt->details()->create(['book_id' => $book->id, 'quantity' => 1, 'import_price' => 50000]);
        $this->actingAs($admin)->delete(route('admin.books.destroy', $book))->assertSessionHas('error');
        $this->assertDatabaseHas('books', ['id' => $book->id]);
        $this->assertDatabaseCount('import_receipt_details', 1);
    }
}
