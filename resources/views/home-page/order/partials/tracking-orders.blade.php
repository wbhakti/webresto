
@if($orders->count() > 0)

    @foreach($orders as $order)

        @php
            $paymentStatus = strtoupper($order->payment_status ?? 'UNPAID');
            $orderStatus = strtoupper($order->order_status ?? 'UNPAID');

            $paymentClass = [
                'PAID' => 'status-paid',
                'UNPAID' => 'status-unpaid',
                'PARTIAL' => 'status-unpaid',
                'REFUNDED' => 'status-refunded',
            ][$paymentStatus] ?? 'status-default';

            $orderClass = [
                'UNPAID' => 'status-unpaid',
                'CONFIRMED' => 'status-processing',
                'PROCESSING' => 'status-processing',
                'READY' => 'status-ready',
                'COMPLETED' => 'status-completed',
                'CANCELLED' => 'status-cancelled',
                'VOID' => 'status-void',
                'REFUNDED' => 'status-refunded',
            ][$orderStatus] ?? 'status-default';

            $orderLabels = [
                'UNPAID' => 'Menunggu Pembayaran',
                'CONFIRMED' => 'Pesanan Dikonfirmasi',
                'PROCESSING' => 'Sedang Diproses',
                'READY' => 'Pesanan Siap',
                'COMPLETED' => 'Pesanan Selesai',
                'CANCELLED' => 'Pesanan Dibatalkan',
                'VOID' => 'Pesanan Void',
                'REFUNDED' => 'Pesanan Direfund',
            ];

            $paymentLabels = [
                'UNPAID' => 'Belum Dibayar',
                'PAID' => 'Sudah Dibayar',
                'PARTIAL' => 'Dibayar Sebagian',
                'REFUNDED' => 'Direfund',
            ];
        @endphp

        <div class="order-card">

            <div class="order-card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                    <div>
                        <div class="invoice-number">
                            {{ $order->invoice_number }}
                        </div>

                        <div class="order-date">
                            <i class="far fa-clock me-1"></i>
                            {{ \Carbon\Carbon::parse($order->created_at)->format('d M Y, H:i') }}
                        </div>
                    </div>

                    <span class="status-badge {{ $orderClass }}">
                        {{ $orderLabels[$orderStatus] ?? $orderStatus }}
                    </span>

                </div>
            </div>

            <div class="order-card-body">

                <div class="mb-3">
                    <small class="text-muted d-block mb-1">
                        Status Pembayaran
                    </small>

                    <span class="status-badge {{ $paymentClass }}">
                        {{ $paymentLabels[$paymentStatus] ?? $paymentStatus }}
                    </span>
                </div>

                <div class="mb-3">

                    <div class="fw-bold small mb-2">
                        Detail Pesanan
                    </div>

                    @foreach($order->items as $item)

                        <div class="item-row">

                            <div>
                                {{ $item->product_name }}
                                <span class="text-muted">
                                    x{{ $item->quantity }}
                                </span>
                            </div>

                            <div class="fw-bold text-nowrap">
                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                            </div>

                        </div>

                    @endforeach

                </div>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top">

                    <span class="small text-muted">
                        Total Pesanan
                    </span>

                    <span class="order-total">
                        Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                    </span>

                </div>

                @if($orderStatus === 'UNPAID')
                    <a href="{{ url('/success/' . $order->transaction_id) }}"
                    class="btn btn-warning btn-sm mt-2">
                        <i class="fas fa-credit-card mr-1"></i>
                        Bayar Sekarang
                    </a>

                @elseif($orderStatus === 'PROCESSING')
                    <div class="mt-3 pt-3 border-top small text-primary">
                        <i class="fas fa-utensils me-1"></i>
                        Pesanan Anda sedang disiapkan.
                    </div>

                @elseif($orderStatus === 'READY')
                    <div class="mt-3 pt-3 border-top small text-info">
                        <i class="fas fa-check-circle me-1"></i>
                        Pesanan Anda sudah siap.
                    </div>

                @elseif($orderStatus === 'COMPLETED')
                    <div class="mt-3 pt-3 border-top small text-success">
                        <i class="fas fa-check-double me-1"></i>
                        Pesanan telah selesai, silahkan ambil pesanan di kasir!
                    </div>

                @elseif(in_array($orderStatus, ['CANCELLED', 'VOID', 'REFUNDED']))
                    <div class="mt-3 pt-3 border-top small text-danger">
                        <i class="fas fa-info-circle me-1"></i>
                        {{ $orderLabels[$orderStatus] ?? $orderStatus }}
                    </div>
                @endif

            </div>

        </div>

    @endforeach

@else

    <div class="empty-state">
        <i class="fas fa-receipt d-block"></i>

        <h6 class="fw-bold text-dark">
            Pesanan Tidak Ditemukan
        </h6>

        <p class="small mb-0">
            Tidak ada pesanan untuk nomor WhatsApp ini hari ini.
            Pastikan nomor yang dimasukkan sama dengan nomor saat checkout.
        </p>
    </div>

@endif
