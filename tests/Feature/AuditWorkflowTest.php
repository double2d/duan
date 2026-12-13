<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\OrderController;
use App\Models\Book;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Review;
use App\Models\Supplier;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\CreatesOrders;
use Tests\TestCase;

class AuditWorkflowTest extends TestCase
{
    use CreatesOrders, RefreshDatabase;

    public function test_book_create_edit_and_delete_preserve_an_existing_cover(): void
    {
        $reference = Book::factory()->create();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $payload = ['title' => 'Sách kiểm thử', 'author' => 'Tác giả kiểm thử', 'category_id' => $reference->category_id,
            'supplier_id' => $reference->supplier_id, 'price' => 100000, 'sale_price' => 80000, 'stock_quantity' => 5, 'is_active' => 1];
        $this->post(route('admin.books.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $book = Book::where('title', 'Sách kiểm thử')->firstOrFail();
        $book->update(['cover_image' => '/images/books/existing.jpg']);
        $this->put(route('admin.books.update', $book), [...$payload, 'title' => 'Sách đã sửa', 'cover_image' => null])->assertSessionHasNoErrors();
        $this->assertSame('/images/books/existing.jpg', $book->fresh()->cover_image);
        $this->assertSame('Sách đã sửa', $book->fresh()->title);
        $this->delete(route('admin.books.destroy', $book))->assertSessionHas('success');
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_category_and_tag_management(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('admin.categories.store'), ['name' => 'Danh mục kiểm thử'])->assertSessionHasNoErrors();
        $category = Category::where('name', 'Danh mục kiểm thử')->firstOrFail();
        $this->put(route('admin.categories.update', $category), ['name' => 'Danh mục đã sửa'])->assertSessionHasNoErrors();
        $this->assertSame('Danh mục đã sửa', $category->fresh()->name);
        $this->delete(route('admin.categories.destroy', $category))->assertSessionHas('success');
        $this->post(route('admin.tags.store'), ['name' => 'Thẻ kiểm thử'])->assertSessionHasNoErrors();
        $tag = Tag::where('name', 'Thẻ kiểm thử')->firstOrFail();
        $this->put(route('admin.tags.update', $tag), ['name' => 'Thẻ đã sửa'])->assertSessionHasNoErrors();
        $this->delete(route('admin.tags.destroy', $tag))->assertSessionHas('success');
        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }

    public function test_supplier_management_preserves_existing_books(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $payload = ['name' => 'NCC kiểm thử', 'email' => 'supplier@example.test', 'phone' => '0912345678', 'is_active' => 1];
        $this->post(route('admin.suppliers.store'), $payload)->assertSessionHasNoErrors();
        $supplier = Supplier::where('email', 'supplier@example.test')->firstOrFail();
        $this->put(route('admin.suppliers.update', $supplier), [...$payload, 'name' => 'NCC đã sửa'])->assertSessionHasNoErrors();
        $book = Book::factory()->create(['supplier_id' => $supplier->id]);
        $this->delete(route('admin.suppliers.destroy', $supplier))->assertSessionHas('success');
        $this->assertFalse($supplier->fresh()->is_active);
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_import_updates_stock_and_total_and_rejects_duplicate_lines(): void
    {
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $book = Book::factory()->create(['supplier_id' => $supplier->id, 'stock_quantity' => 5]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $line = ['book_id' => $book->id, 'quantity' => 2, 'import_price' => 40000];
        $this->post(route('admin.import-receipts.store'), ['supplier_id' => $supplier->id, 'items' => [$line]])->assertSessionHasNoErrors();
        $this->assertSame(7, $book->fresh()->stock_quantity);
        $this->assertDatabaseHas('import_receipts', ['supplier_id' => $supplier->id, 'total_amount' => 80000]);
        $this->postJson(route('admin.import-receipts.store'), ['supplier_id' => $supplier->id, 'items' => [$line, $line]])->assertUnprocessable();
        $this->assertSame(7, $book->fresh()->stock_quantity);
    }

    public function test_admin_cancellation_rechecks_stale_models_before_restocking(): void
    {
        $book = Book::factory()->create(['stock_quantity' => 3]);
        $order = $this->createOrder(User::factory()->create(), $book);
        $stale = $order->fresh();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->patch(route('admin.orders.updateStatus', $order), ['status' => 'cancelled'])->assertSessionHas('success');
        app(OrderController::class)->updateStatus(Request::create('/', 'PATCH', ['status' => 'cancelled']), $stale);
        $this->assertSame(5, $book->fresh()->stock_quantity);
    }

    public function test_guest_cart_merges_up_to_stock_and_other_users_cannot_change_it(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $book = Book::factory()->create(['stock_quantity' => 3]);
        $cart = Cart::create(['user_id' => $user->id]);
        $item = $cart->items()->create(['book_id' => $book->id, 'quantity' => 2]);
        $this->withSession(['cart' => [$book->id => ['quantity' => 2]]])->post(route('login.post'), ['email' => $user->email, 'password' => 'password123'])->assertSessionHasNoErrors();
        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertNull(session('cart'));
        $this->actingAs(User::factory()->create())->patchJson(route('cart.update', $item->id), ['quantity' => 1])->assertNotFound();
        $this->assertSame(3, $item->fresh()->quantity);
        $book->update(['stock_quantity' => 0]);
        $this->actingAs($user)->patchJson(route('cart.update', $item->id), ['quantity' => 1])->assertUnprocessable();
    }

    public function test_unapproved_review_is_not_offered_a_second_submission(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $this->createOrder($user, $book, ['status' => 'completed']);
        Review::create(['user_id' => $user->id, 'book_id' => $book->id, 'rating' => 4, 'comment' => 'Chờ kiểm duyệt', 'is_approved' => false]);
        $this->actingAs($user)->get(route('books.show', $book->slug))->assertOk()->assertViewHas('hasReviewed', true);
        $this->post(route('books.reviews.store', $book), ['rating' => 5, 'comment' => 'Gửi lần nữa'])->assertSessionHas('error');
        $this->assertDatabaseCount('reviews', 1);
    }
}
