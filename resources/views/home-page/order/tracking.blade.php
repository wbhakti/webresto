
@extends('home-page.layouts.app-home')

@section('content')

<style>
    body {
        background: #f5f5f5;
    }

    .tracking-container {
        max-width: 760px;
        margin: 30px auto 45px;
        padding: 0 15px;
    }

    .tracking-card {
        background: #fff;
        border-radius: 10px;
        padding: 24px;
        margin-bottom: 20px;
        box-shadow: 0 3px 12px rgba(0,0,0,.05);
    }

    .tracking-title {
        font-size: 20px;
        font-weight: 700;
        color: #222;
    }

    .tracking-subtitle {
        font-size: 13px;
        color: #777;
    }

    .tracking-input {
        height: 48px;
        border-radius: 7px;
        font-size: 14px;
    }

    .btn-tracking {
        background: #000;
        color: #fff;
        border: 1px solid #000;
        height: 46px;
        border-radius: 7px;
        font-weight: 600;
    }

    .btn-tracking:hover {
        background: #333;
        color: #fff;
    }

    .btn-reset {
        color: #555;
        font-size: 13px;
        text-decoration: none;
    }

    .order-card {
        border: 1px solid #e8e8e8;
        border-radius: 9px;
        margin-bottom: 15px;
        overflow: hidden;
        background: #fff;
    }

    .order-card-header {
        background: #fafafa;
        padding: 15px 18px;
        border-bottom: 1px solid #eee;
    }

    .order-card-body {
        padding: 18px;
    }

    .invoice-number {
        font-size: 14px;
        font-weight: 700;
        color: #222;
    }

    .order-date {
        font-size: 12px;
        color: #888;
        margin-top: 4px;
    }

    .order-total {
        font-size: 18px;
        font-weight: 700;
        color: #222;
    }

    .item-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 0;
        border-bottom: 1px dashed #eee;
        font-size: 13px;
    }

    .item-row:last-child {
        border-bottom: none;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 11px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
    }

    .status-unpaid {
        background: #fff3cd;
        color: #856404;
    }

    .status-paid,
    .status-completed {
        background: #d4edda;
        color: #155724;
    }

    .status-processing {
        background: #cce5ff;
        color: #004085;
    }

    .status-ready {
        background: #d1ecf1;
        color: #0c5460;
    }

    .status-cancelled,
    .status-void,
    .status-refunded {
        background: #f8d7da;
        color: #721c24;
    }

    .status-default {
        background: #e9ecef;
        color: #495057;
    }

    .empty-state {
        text-align: center;
        padding: 35px 15px;
        color: #888;
    }

    .empty-state i {
        font-size: 42px;
        margin-bottom: 15px;
        color: #ccc;
    }

    .refresh-info {
        font-size: 11px;
        color: #999;
    }

    .tracking-date {
        font-size: 12px;
        background: #f1f1f1;
        padding: 6px 10px;
        border-radius: 20px;
        color: #555;
    }

    @media(max-width: 576px) {
        .tracking-container {
            margin-top: 20px;
        }

        .tracking-card {
            padding: 18px;
        }

        .order-card-header,
        .order-card-body {
            padding: 14px;
        }
    }
</style>

<div class="tracking-container">

    {{-- FORM PENCARIAN --}}
    <div class="tracking-card">

        <div class="text-center mb-4">
            <div class="mb-3">
                <i class="fas fa-receipt fa-3x text-dark"></i>
            </div>

            <h4 class="tracking-title mb-2">
                Tracking Pesanan
            </h4>

            <p class="tracking-subtitle mb-0">
                Masukkan nomor WhatsApp yang digunakan saat melakukan pemesanan.
            </p>
        </div>

        <form method="POST" action="{{ route('order.tracking.search') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label fw-bold small">
                    Nomor WhatsApp
                </label>

                <input
                    type="tel"
                    name="phone"
                    class="form-control tracking-input @error('phone') is-invalid @enderror"
                    placeholder="Contoh: 081234567890"
                    value="{{ old('phone', $phone ?? '') }}"
                    inputmode="tel"
                    required
                >

                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-tracking w-100">
                <i class="fas fa-search me-1"></i>
                Lihat Pesanan
            </button>
        </form>

        @if($phone)
            <form method="POST" action="{{ route('order.tracking.reset') }}" class="text-center mt-3">
                @csrf

                <button type="submit" class="btn btn-link btn-reset p-0">
                    <i class="fas fa-edit me-1"></i>
                    Ganti Nomor WhatsApp
                </button>
            </form>
        @endif

    </div>


    {{-- HASIL TRACKING --}}
    @if($phone)

        <div class="tracking-card">

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>
                    <h5 class="tracking-title mb-1">
                        Pesanan Hari Ini
                    </h5>

                    <small class="text-muted">
                        Nomor: {{ substr($phone, 0, 4) }}****{{ substr($phone, -3) }}
                    </small>
                </div>

                <span class="tracking-date">
                    <i class="far fa-calendar-alt me-1"></i>
                    {{ now()->format('d M Y') }}
                </span>

            </div>

            <div id="tracking-orders">
                @include('home-page.order.partials.tracking-orders')
            </div>

            <div class="text-center mt-3">

                <div class="refresh-info mt-1" id="last-updated">
                    Terakhir diperbarui: {{ now()->format('H:i:s') }}
                </div>
            </div>

        </div>

    @endif

</div>


@if($phone)
<script>
    function refreshTracking() {

        fetch("{{ route('order.tracking.refresh') }}", {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Gagal mengambil data');
            }

            return response.json();
        })
        .then(data => {

            if (data.success) {

                document.getElementById('tracking-orders').innerHTML = data.html;

                document.getElementById('last-updated').innerText =
                    'Terakhir diperbarui: ' + data.updated_at;

            }

        })
        .catch(error => {
            console.error('Tracking error:', error);
        });

    }

    setInterval(refreshTracking, 15000);
</script>
@endif

@endsection
