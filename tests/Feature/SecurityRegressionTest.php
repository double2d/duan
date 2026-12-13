<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\CreatesOrders;
use Tests\TestCase;

class SecurityRegressionTest extends TestCase
{
    use CreatesOrders, RefreshDatabase;

    public function test_locked_accounts_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false, 'password' => 'password123']);
        $this->post(route('login.post'), ['email' => $user->email, 'password' => 'password123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_locked_existing_sessions_are_revoked(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->actingAs($user)->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_customer_cannot_self_confirm_payment_without_bank_verification(): void
    {
        config(['services.sepay.api_token' => null]);
        Http::preventStrayRequests();
        $user = User::factory()->create();
        $order = $this->createOrder($user, Book::factory()->create());
        $this->actingAs($user)->post(route('orders.confirmPayment', $order))->assertRedirect();
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_bank_verification_rejects_a_different_destination_account(): void
    {
        config(['services.sepay.api_token' => 'test-token', 'services.sepay.account_no' => '123456789']);
        $user = User::factory()->create();
        $order = $this->createOrder($user, Book::factory()->create());
        Http::fake(['my.sepay.vn/*' => Http::response(['transactions' => [[
            'id' => 'test-transaction', 'account_number' => '999999999', 'amount_in' => 100000,
            'transaction_content' => $order->order_code,
        ]]])]);
        $this->actingAs($user)->getJson(route('orders.checkPayment', $order))->assertOk()->assertJson(['paid' => false]);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_matching_bank_transaction_confirms_payment(): void
    {
        config(['services.sepay.api_token' => 'test-token', 'services.sepay.account_no' => '123456789']);
        $user = User::factory()->create();
        $order = $this->createOrder($user, Book::factory()->create());
        Http::fake(['my.sepay.vn/*' => Http::response(['transactions' => [[
            'id' => 'test-transaction', 'account_number' => '123456789', 'amount_in' => 100000,
            'transaction_content' => 'THANH TOAN '.$order->order_code,
        ]]])]);
        $this->actingAs($user)->getJson(route('orders.checkPayment', $order))->assertOk()->assertJson(['paid' => true]);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_cancelled_orders_cannot_be_paid(): void
    {
        config(['services.sepay.api_token' => 'test-token', 'services.sepay.account_no' => '123456789']);
        $user = User::factory()->create();
        $order = $this->createOrder($user, Book::factory()->create(), ['status' => 'cancelled']);
        Http::fake(['my.sepay.vn/*' => Http::response(['transactions' => [[
            'account_number' => '123456789', 'amount_in' => 100000, 'transaction_content' => $order->order_code,
        ]]])]);
        $this->actingAs($user)->getJson(route('orders.checkPayment', $order))->assertOk()->assertJson(['paid' => false]);
        Http::assertNothingSent();
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_one_bank_transaction_cannot_pay_two_orders(): void
    {
        config(['services.sepay.api_token' => 'test-token', 'services.sepay.account_no' => '123456789']);
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $first = $this->createOrder($user, $book);
        $second = $this->createOrder($user, $book);
        Http::fake(['my.sepay.vn/*' => Http::response(['transactions' => [[
            'id' => 'shared-transaction', 'account_number' => '123456789', 'amount_in' => 200000,
            'transaction_content' => $first->order_code.' '.$second->order_code,
        ]]])]);
        $this->actingAs($user)->getJson(route('orders.checkPayment', $first))->assertJson(['paid' => true]);
        $this->getJson(route('orders.checkPayment', $second))->assertJson(['paid' => false]);
        $this->assertSame('unpaid', $second->fresh()->payment_status);
    }

    public function test_orders_are_private_to_their_owner(): void
    {
        $order = $this->createOrder(User::factory()->create(), Book::factory()->create());
        $this->actingAs(User::factory()->create());
        foreach (['orders.show', 'orders.payment', 'orders.checkPayment', 'orders.success'] as $route) {
            $this->get(route($route, $order))->assertForbidden();
        }
        foreach (['orders.confirmPayment', 'orders.cancel', 'orders.reorder'] as $route) {
            $this->post(route($route, $order))->assertForbidden();
        }
    }

    public function test_uploaded_cover_uses_a_safe_server_determined_extension(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $book = Book::factory()->create();
        $temp = tempnam(sys_get_temp_dir(), 'book-cover-');
        file_put_contents($temp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6bJ8AAAAASUVORK5CYII='));
        $upload = new UploadedFile($temp, 'cover.html', 'image/png', null, true);
        $this->actingAs($admin)->post(route('admin.books.store'), [
            'title' => 'Cover upload test', 'author' => 'Tác giả', 'category_id' => $book->category_id,
            'supplier_id' => $book->supplier_id, 'price' => 100000, 'stock_quantity' => 5,
            'cover_image' => $upload, 'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $created = Book::where('title', 'Cover upload test')->firstOrFail();
        try {
            $this->assertStringEndsWith('.png', $created->cover_image);
        } finally {
            if (is_file(public_path($created->cover_image))) {
                unlink(public_path($created->cover_image));
            }
        }
    }

    public function test_order_csv_neutralizes_customer_formula_cells(): void
    {
        $order = $this->createOrder(User::factory()->create(), Book::factory()->create(), ['customer_name' => '=1+1']);
        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.orders.exportCsv'))->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString("'=1+1", $content);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post(route('login.post'), ['email' => 'nobody@example.test', 'password' => 'incorrect']);
        }
        $this->post(route('login.post'), ['email' => 'nobody@example.test', 'password' => 'incorrect'])->assertStatus(429);
    }

    public function test_password_changes_revoke_other_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['password' => 'password123']);
        DB::table('sessions')->insert(['id' => 'other-user-session', 'user_id' => $user->id, 'payload' => base64_encode(serialize([])), 'last_activity' => time()]);
        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password123', 'password' => 'updatedPassword123', 'password_confirmation' => 'updatedPassword123',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => 'other-user-session']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_password_reset_revokes_target_sessions(): void
    {
        config(['session.driver' => 'database']);
        $target = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'target-user-session', 'user_id' => $target->id, 'payload' => base64_encode(serialize([])), 'last_activity' => time()]);
        $this->actingAs(User::factory()->create(['is_admin' => true]))->patch(route('admin.users.resetPassword', $target), ['new_password' => 'updatedPassword123'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => 'target-user-session']);
    }

    public function test_registration_rejects_unsupported_password_bytes_without_server_errors(): void
    {
        foreach ([str_repeat('a', 100), str_repeat('ế', 30), "password\0invalid"] as $password) {
            $this->postJson(route('register.post'), ['name' => 'Kiểm thử', 'email' => 'long-password@example.test', 'password' => $password, 'password_confirmation' => $password])->assertUnprocessable();
        }
    }
}
