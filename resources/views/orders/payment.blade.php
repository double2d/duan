@extends('layouts.app')

@section('title', 'Thanh Toán Chuyển Khoản — ' . $order->order_code)

@section('content')
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="p-4 p-lg-5 rounded-5 glass-ocean">
                    <div class="text-center mb-4">
                        <h2 class="font-editorial fw-bold mb-1" style="color: var(--ocean-900);">
                            Quét Mã Ngân Hàng Để Thanh Toán
                        </h2>
                        <p class="text-muted small mb-0">
                            @if ($bankConfigured)
                                Quét mã bằng ứng dụng ngân hàng, giữ đúng số tiền và nội dung chuyển khoản.
                            @else
                                Nhà sách chưa thiết lập tài khoản nhận tiền. Vui lòng liên hệ nhà sách trước khi chuyển khoản.
                            @endif
                        </p>
                    </div>

                    <div class="row g-4 align-items-center">
                        {{-- Cột trái: Mã QR --}}
                        <div class="col-md-5 text-center">
                            @if ($qrUrl)
                            <div class="p-3 rounded-4 bg-white shadow-sm d-inline-block border" style="border-color: var(--ocean-200) !important;">
                                <img src="{{ $qrUrl }}" alt="Mã QR thanh toán {{ $order->order_code }}" class="img-fluid rounded-3" style="max-width: 280px;">
                            </div>
                            @else
                                <div class="alert alert-warning">Chưa có mã QR thanh toán hợp lệ.</div>
                            @endif
                            <div class="mt-2 small text-muted">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>Đơn chỉ được xác nhận thanh toán sau khi đối soát giao dịch.
                            </div>
                            @if ($sepayConfigured)
                                <div id="sepay-status" class="mt-2 small fw-semibold text-primary">
                                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                                    Đang chờ đối soát chuyển khoản...
                                </div>
                            @endif
                        </div>

                        {{-- Cột phải: Thông tin chuyển khoản + Nút xác nhận --}}
                        <div class="col-md-7">
                            <div class="p-4 rounded-4 bg-white bg-opacity-75 border mb-4" style="border-color: var(--ocean-200) !important;">
                                <h6 class="fw-bold mb-3" style="color: var(--ocean-900);">Thông tin chuyển khoản</h6>
                                <div class="d-grid gap-2 small">
                                    <div class="d-flex justify-content-between border-bottom pb-2">
                                        <span class="text-muted">Ngân hàng:</span>
                                        <strong style="color: var(--ocean-900);">{{ $bankInfo['bank_name'] }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom pb-2">
                                        <span class="text-muted">Số tài khoản:</span>
                                        <strong class="font-monospace" style="color: var(--ocean-700);">{{ $bankInfo['account_no'] ?: 'Chưa cấu hình' }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom pb-2">
                                        <span class="text-muted">Chủ tài khoản:</span>
                                        <strong>{{ $bankInfo['account_name'] }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom pb-2">
                                        <span class="text-muted">Số tiền:</span>
                                        <strong class="fs-5" style="color: var(--ocean-700);">{{ number_format($amount, 0, ',', '.') }}đ</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-1">
                                        <span class="text-muted">Nội dung CK:</span>
                                        <span class="badge rounded-pill px-3 py-2 font-monospace" style="background: var(--ocean-100); color: var(--ocean-900); font-size: 0.85rem;">
                                            {{ $order->order_code }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <form action="{{ route('orders.confirmPayment', $order) }}" method="POST" class="d-grid gap-2">
                                @csrf
                                <button type="submit" class="btn btn-ocean py-2 fs-6">
                                    <i class="bi bi-arrow-repeat me-2"></i>Kiểm tra thanh toán
                                </button>
                                <a href="{{ route('orders.show', $order) }}" class="btn btn-ocean-outline py-2">
                                    Thanh toán sau (Xem chi tiết đơn)
                                </a>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        @if ($sepayConfigured)
            const checkUrl = @json(route('orders.checkPayment', $order));
            const pollTimer = setInterval(async function () {
                if (document.hidden) return;
                try {
                    const res = await fetch(checkUrl, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.paid && data.redirect_url) {
                        clearInterval(pollTimer);
                        window.location.href = data.redirect_url;
                    }
                } catch (e) {}
            }, 3000);
        @endif
    })();
</script>
@endpush
