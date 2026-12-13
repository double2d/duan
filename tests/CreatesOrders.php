<?php

namespace Tests;

use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesOrders
{
    private function createOrder(User $user, Book $book, array $attributes = []): Order
    {
        $order = Order::create(array_merge([
            'user_id' => $user->id,
            'order_code' => 'ORD-'.Str::upper(Str::random(12)),
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '0912345678',
            'shipping_address' => 'Địa chỉ kiểm thử',
            'total_amount' => 100000,
            'payment_method' => 'banking',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ], $attributes));
        $order->items()->create(['book_id' => $book->id, 'quantity' => 2, 'price' => 50000]);

        return $order;
    }
}
