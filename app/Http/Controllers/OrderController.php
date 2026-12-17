<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\BookTagSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function checkout()
    {
        $cart = Cart::with(['items.book'])->where('user_id', Auth::id())->first();
        $items = $cart ? $cart->items->filter(fn ($item) => $item->book !== null) : collect();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng của bạn đang trống.');
        }

        $total = $items->sum(fn ($item) => ($item->book->sale_price ?? $item->book->price) * $item->quantity);

        return view('orders.checkout', compact('items', 'total'));
    }

    public function placeOrder(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cod,banking'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'customer_name.required' => 'Vui lòng nhập họ tên người nhận.',
            'customer_email.required' => 'Vui lòng nhập email.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
        ]);

        try {
            $order = DB::transaction(function () use ($validated) {
                $cart = Cart::where('user_id', Auth::id())->lockForUpdate()->first();
                if (! $cart) {
                    return null;
                }
                $cart->load('items');
                if ($cart->items->isEmpty()) {
                    return null;
                }
                $books = Book::whereIn('id', $cart->items->pluck('book_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $totalAmount = 0;

                foreach ($cart->items as $item) {
                    $book = $books->get($item->book_id);
                    if (! $book || ! $book->is_active || $item->quantity < 1 || $book->stock_quantity < $item->quantity) {
                        throw new \RuntimeException("Sách \"{$item->book?->title}\" không đủ số lượng tồn kho.");
                    }
                    $unitPrice = $book->sale_price ?? $book->price;
                    $totalAmount += $unitPrice * $item->quantity;
                }

                if ($totalAmount > 9999999999.99) {
                    throw new \RuntimeException('Tổng giá trị đơn vượt giới hạn hỗ trợ. Vui lòng giảm số lượng sách.');
                }

                $order = Order::create([
                    'order_code' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                    'user_id' => Auth::id(),
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                    'customer_phone' => $validated['customer_phone'],
                    'shipping_address' => $validated['shipping_address'],
                    'total_amount' => $totalAmount,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => 'unpaid',
                    'status' => 'pending',
                    'note' => $validated['note'] ?? null,
                ]);

                foreach ($cart->items as $item) {
                    $book = $books->get($item->book_id);
                    $unitPrice = $book->sale_price ?? $book->price;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'book_id' => $book->id,
                        'quantity' => $item->quantity,
                        'price' => $unitPrice,
                    ]);

                    $book->decrement('stock_quantity', $item->quantity);
                }

                $cart->items()->delete();

                return $order;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (! $order) {
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng của bạn đang trống hoặc đơn đã được tạo.');
        }

        BookTagSyncService::syncAll();

        if ($order->payment_method === 'banking') {
            return redirect()->route('orders.payment', $order);
        }

        return redirect()->route('orders.success', $order);
    }

    public function payment(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->status === 'cancelled' || $order->payment_method !== 'banking') {
            return redirect()->route('orders.show', $order);
        }

        if ($order->payment_status === 'paid') {
            return redirect()->route('orders.success', $order);
        }

        $bankInfo = [
            'bank_id' => config('services.sepay.bank_id', 'MB'),
            'bank_name' => config('services.sepay.bank_name', 'MB Bank (Ngân hàng Quân Đội)'),
            'account_no' => config('services.sepay.account_no'),
            'account_name' => config('services.sepay.account_name'),
        ];

        $amount = (int) round((float) $order->total_amount);
        $bankConfigured = filled($bankInfo['account_no']) && filled($bankInfo['account_name']);
        $qrUrl = $bankConfigured ? sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
            $bankInfo['bank_id'],
            $bankInfo['account_no'],
            $amount,
            urlencode($order->order_code),
            urlencode($bankInfo['account_name'])
        ) : null;

        $sepayConfigured = $bankConfigured && filled(config('services.sepay.api_token'));

        return view('orders.payment', compact('order', 'bankInfo', 'qrUrl', 'amount', 'bankConfigured', 'sepayConfigured'));
    }

    public function checkPayment(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->status === 'cancelled' || $order->payment_method !== 'banking') {
            return response()->json(['paid' => false, 'configured' => false]);
        }

        if ($order->payment_status === 'paid') {
            return response()->json([
                'paid' => true,
                'redirect_url' => route('orders.success', $order),
            ]);
        }

        $token = config('services.sepay.api_token');
        $accountNumber = trim((string) config('services.sepay.account_no'));
        if (blank($token) || $accountNumber === '') {
            return response()->json([
                'paid' => false,
                'configured' => false,
            ]);
        }

        try {
            $response = Http::withToken($token)
                ->timeout(8)
                ->get('https://my.sepay.vn/userapi/transactions/list', [
                    'account_number' => $accountNumber,
                    'transaction_date_min' => $order->created_at->format('Y-m-d'),
                    'limit' => 100,
                ]);

            if ($response->successful()) {
                $transactions = $response->json('transactions', []);
                $targetCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $order->order_code));
                $requiredAmount = (float) $order->total_amount;

                foreach ($transactions as $tx) {
                    if (! is_array($tx)) {
                        continue;
                    }
                    $amountIn = (float) ($tx['amount_in'] ?? 0);
                    $content = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) ($tx['transaction_content'] ?? '')));
                    $transactionId = (string) ($tx['id'] ?? '');

                    if ($transactionId !== '' && (string) ($tx['account_number'] ?? '') === $accountNumber && $amountIn >= $requiredAmount && $targetCode !== '' && str_contains($content, $targetCode)) {
                        $paid = DB::transaction(function () use ($order, $transactionId): bool {
                            $locked = Order::lockForUpdate()->findOrFail($order->id);
                            if ($locked->status === 'cancelled' || $locked->payment_method !== 'banking') {
                                return false;
                            }
                            if ($locked->payment_status === 'paid') {
                                return true;
                            }
                            if (Order::where('payment_transaction_id', $transactionId)->where('id', '!=', $locked->id)->exists()) {
                                return false;
                            }
                            $locked->update([
                                'payment_status' => 'paid',
                                'payment_transaction_id' => $transactionId,
                                'status' => $locked->status === 'pending' ? 'confirmed' : $locked->status,
                            ]);

                            return true;
                        });

                        if (! $paid) {
                            continue;
                        }

                        return response()->json([
                            'paid' => true,
                            'redirect_url' => route('orders.success', $order),
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            return response()->json([
                'paid' => false,
                'configured' => true,
            ]);
        }

        return response()->json([
            'paid' => false,
            'configured' => true,
        ]);
    }

    public function confirmPayment(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $this->checkPayment($order);
        $order->refresh();
        if ($order->payment_status === 'paid' && $order->status !== 'cancelled') {
            return redirect()->route('orders.success', $order)->with('success', 'Đã đối soát thanh toán thành công.');
        }

        return redirect()->route('orders.show', $order)->with('error', 'Chưa xác minh được giao dịch chuyển khoản. Đơn hàng vẫn chưa được đánh dấu thanh toán.');
    }

    public function success(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->status === 'cancelled') {
            return redirect()->route('orders.show', $order);
        }

        $order->load(['items.book']);

        return view('orders.success', compact('order'));
    }

    public function index(Request $request)
    {
        $query = Order::with(['items.book'])
            ->where('user_id', Auth::id())
            ->latest();

        $allowedStatuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
        if (in_array($request->input('status'), $allowedStatuses, true)) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $order->load(['items.book']);

        return view('orders.show', compact('order'));
    }

    public function cancel(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $cancelled = DB::transaction(function () use ($order): bool {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status !== 'pending') {
                return false;
            }
            $order->load('items');
            foreach ($order->items as $item) {
                Book::where('id', $item->book_id)->increment('stock_quantity', $item->quantity);
            }
            $order->update(['status' => 'cancelled']);

            return true;
        });

        if (! $cancelled) {
            return back()->with('error', 'Chỉ có thể hủy đơn hàng đang ở trạng thái chờ xác nhận.');
        }

        BookTagSyncService::syncAll();

        return back()->with('success', "Đã hủy đơn hàng {$order->order_code}.");
    }

    public function reorder(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        return DB::transaction(function () use ($order) {
            $order->load('items.book');
            $cart = Cart::firstOrCreate(['user_id' => Auth::id()]);
            $cart = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $addedCount = 0;
            $skipped = [];

            foreach ($order->items as $oldItem) {
                $book = $oldItem->book;
                if (! $book || ! $book->is_active || $book->stock_quantity < 1) {
                    $skipped[] = $book?->title ?? 'Sách không còn tồn tại';

                    continue;
                }

                $cartItem = $cart->items()->where('book_id', $book->id)->first();
                $newQty = min($book->stock_quantity, ($cartItem?->quantity ?? 0) + $oldItem->quantity);

                if ($cartItem) {
                    $cartItem->update(['quantity' => $newQty]);
                } else {
                    $cart->items()->create([
                        'book_id' => $book->id,
                        'quantity' => $newQty,
                    ]);
                }
                $addedCount++;
            }

            if ($addedCount === 0) {
                return back()->with('error', 'Các sách trong đơn này hiện đã hết hàng hoặc ngừng kinh doanh.');
            }

            $message = "Đã thêm {$addedCount} đầu sách từ đơn {$order->order_code} vào giỏ hàng.";
            if (! empty($skipped)) {
                $message .= ' (Bỏ qua do hết hàng: '.implode(', ', $skipped).')';
            }

            return redirect()->route('cart.index')->with('success', $message);
        });
    }
}
