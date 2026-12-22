@extends('home-page.layouts.app-home')

@section('content')

<style>
    /* Pastikan tabel responsif */
    .table-responsive {
        overflow-x: auto; /* Izinkan scroll horizontal jika diperlukan */
    }

    .table {
        width: 100%; /* Pastikan tabel mengambil seluruh lebar kontainer */
        table-layout: auto; /* Biarkan kolom menyesuaikan ukuran konten */
    }

    .table-image {
        max-width: 60px;
        height: auto;
    }

    .font-heading {
        font-size: 16px;
    }

    .font-isi-nama {
        font-size: 14px;
    }

    .font-isi-harga {
        font-size: 14px;
    }

    .font-isi-jumlah {
        font-size: 14px;
    }

    .font-isi-total {
        font-size: 14px;
    }
    .font-isi-grandtotal {
        font-size: 16px;
    }
    /* Ukuran tombol default */
    .btn-small {
        font-size: 14px; /* Ukuran font lebih kecil */
        padding: 4px 8px; /* Kurangi padding */
    }

/* Gaya responsif untuk layar kecil */
    @media (max-width: 768px) {

    .table-responsive {
    overflow-x: hidden; /* Izinkan scroll horizontal jika diperlukan */
    }

    .table {
        width: 100%; /* Pastikan tabel mengambil seluruh lebar kontainer */
        table-layout: fixed; /* Biarkan kolom menyesuaikan ukuran konten */
    }

    .table th, .table td {
        padding: 2px; /* Kurangi padding */
    }

    .table-image {
        display: none; /* Hilangkan gambar */
    }

    

    .input-group .btn {
        font-size: 8px; /* Sesuaikan ukuran tombol */
    }

    .input-group input {
        width: 40px; /* Sesuaikan lebar input */
        font-size: 8px; /* Sesuaikan ukuran teks input */
    }

    .font-heading {
        font-size: 9px;
    }

    .font-isi-nama {
        word-break: break-word;
        font-size: 10px;
    }

    .font-isi-harga {
        font-size: 10px;
    }

    .font-isi-jumlah {
        font-size: 10px;
    }

    .font-isi-total {
        font-size: 10px;
    }
    .font-isi-grandtotal {
        font-size: 11px;
    }
    .btn-small {
        font-size: 10px; /* Ukuran font lebih kecil */
        padding: 2px 6px; /* Kurangi padding */
    }

    .product-note {
        font-size: 12px;
    }

    @media (max-width: 768px) {
        .product-note {
            font-size: 8px;
        }

        .product-note::placeholder {
            font-size: 10px;
        }
    }
}

</style>

<!-- Header -->
<div class="d-flex flex-wrap justify-content-center" style="gap: 1rem;">
    <div class="card" style="min-width: 150px;">
        <img class="card-img-top" src="{{ asset('img/' . $merchant->logo) }}" alt="{{ $merchant->name }}" />
        <div class="card-body d-flex flex-column justify-content-between text-center">
            <div>
                <h4 class="fw-bolder mb-1">{{ $merchant->name }}</h4>
                <small class="text-muted d-block mb-2">{{ $merchant->address }}</small>
            </div>
        </div>
    </div>
</div>

<script>
window.addEventListener('pageshow', function(event) {

    if (event.persisted) {
        window.location.reload();
    }

});
</script>

<section class="py-4">

    <div class="container px-4 px-lg-5 mt-0">
        <h3 class="text-center mb-4">Keranjang Belanja</h3>
        <div class="card shadow-lg">
            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th colspan="2" class="font-heading">Nama Produk</th>
                                <th colspan="2" class="font-heading">Harga</th>
                                <th colspan="3" class="font-heading">Jumlah</th>
                                <th colspan="2" class="font-heading">Total</th>
                                <th colspan="2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $grandTotal = 0;
                                $rpdiscount = 0;
                            @endphp

                            @foreach ($cart as $id => $item)

                            @php
                                $priceDiscount = '';
                                $total = $item['price'] * $item['quantity'];
                                $subDiscount = ($item['product_discount'] ?? 0) * $item['quantity'];
                                $mPriceDiscount = number_format($subDiscount, 0, ',', '.');

                                // Promo otomatis hanya dihitung jika voucher tidak aktif.
                                if (empty($appliedVoucher)) {
                                    if (($item['product_discount'] ?? 0) != 0) {
                                        $priceDiscount = "-Rp $mPriceDiscount";
                                    }

                                    $rpdiscount += $subDiscount;
                                }

                                $grandTotal += $total;
                            @endphp

                            <tr>
                                <!-- Nama Produk -->
                                <td colspan="2" class="font-isi-nama">
                                    <div class="d-flex align-items-center">
                                        <img
                                            src="{{ asset('img/' . $item['image']) }}"
                                            alt="{{ $item['product_name'] }}"
                                            class="img-fluid me-3 table-image"
                                        >

                                        <span>{{ $item['product_name'] }}</span>
                                    </div>
                                </td>

                                <!-- Harga -->
                                <td colspan="2" class="font-isi-harga">
                                    Rp {{ number_format($item['price'], 0, ',', '.') }}
                                </td>

                                <!-- Jumlah -->
                                <td colspan="3" class="font-isi-jumlah">
                                    <div class="input-group">
                                        <button
                                            class="btn btn-outline-secondary btn-sm"
                                            type="button"
                                            onclick="updateQuantity({{ $id }}, -1)"
                                        >
                                            -
                                        </button>

                                        <input
                                            type="text"
                                            class="form-control text-center jml-input"
                                            value="{{ $item['quantity'] }}"
                                            readonly
                                            id="quantity-{{ $id }}"
                                        >

                                        <button
                                            class="btn btn-outline-secondary btn-sm"
                                            type="button"
                                            onclick="updateQuantity({{ $id }}, 1)"
                                        >
                                            +
                                        </button>
                                    </div>
                                </td>

                                <!-- Total -->
                                <td colspan="2"
                                    class="font-isi-total"
                                    id="total-{{ $id }}">

                                    Rp {{ number_format($total, 0, ',', '.') }}

                                    @if(empty($appliedVoucher) && $priceDiscount)
                                        <br>
                                        <span class="text-success">{{ $priceDiscount }}</span>
                                    @endif

                                </td>

                                <!-- Delete -->
                                <td colspan="2">
                                    <form
                                        action="{{ route('cart.remove', $id) }}"
                                        method="POST"
                                        style="display:inline;"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="bi-trash"></button>
                                    </form>
                                </td>
                            </tr>

                            <!-- NOTE PRODUK -->
                            <tr>
                                <td colspan="11" class="pb-3">

                                    <div class="input-group input-group-sm">

                                        <span class="input-group-text bg-white">
                                            <i class="bi bi-pencil-square"></i>
                                        </span>

                                        <input
                                            type="text"
                                            class="form-control form-control-sm product-note"
                                            id="note-{{ $id }}"
                                            value="{{ $item['note'] ?? '' }}"
                                            placeholder="Tambah catatan..."
                                            maxlength="255"
                                            data-id="{{ $id }}"
                                        >
                                    </div>

                                </td>
                            </tr>
                            
                            @endforeach
                            
                            @if(!empty($appliedVoucher))
                                @php
                                    $rpdiscount = $voucherDiscount;
                                @endphp
                            @endif
                            
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="8" class="text-end font-isi-grandtotal">Sub Total Pesanan</th>
                                <th colspan="3"id="grand-total" class="font-isi-grandtotal">Rp {{ number_format($grandTotal, 0, ',', '.') }}</th>
                            </tr>
                            <tr>
                                <th colspan="8" class="text-end font-isi-grandtotal">Diskon</th>
                                <th colspan="3"id="discount-total" name="discount-total" class="font-isi-grandtotal">Rp {{number_format($rpdiscount, 0, ',', '.')}}</th>
                            </tr>
                            <tr>
                                <th colspan="8" class="text-end font-isi-grandtotal">Total Pembayaran</th>
                                <th colspan="3"id="total-bayar" class="font-isi-grandtotal">Rp {{number_format(($grandTotal - $rpdiscount), 0, ',', '.')}}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>


                <!-- TOMBOL VOUCHER -->
                <div class="mb-3">
                    <button type="button"
                        class="btn btn-outline-primary w-100 text-start py-3"
                        data-bs-toggle="modal" data-bs-target="#voucherModal">
                        <i class="bi bi-ticket-perforated me-2"></i>
                        <strong>Punya Kode Voucher?</strong>
                        <span class="float-end"><i class="bi bi-chevron-right"></i></span>
                    </button>
                </div>

                @if(!empty($appliedVoucher))
                    <div class="alert alert-success d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-ticket-perforated me-2"></i>
                            Voucher <strong>{{ $appliedVoucher['code'] }}</strong> berhasil digunakan.
                        </div>

                        <button type="button" id="remove-voucher"
                            class="btn btn-sm btn-outline-danger">
                            Hapus
                        </button>
                    </div>
                @endif

                <hr class="my-4">
                <form id="checkout-form" action="/checkout" method="POST">
                    @csrf
                
                    <h3 class="mb-4 text-center">🛒 Info Pemesanan</h3>
                    
                    <div class="card border-0 shadow-sm p-4">
                        <!-- Nama Pemesan -->
                        <div class="mb-3">
                            <label for="nama" class="form-label fw-bold">
                                <i class="bi bi-person-circle me-2"></i> Nama Pemesan
                            </label>
                            <input type="text" class="form-control py-2" id="nama" name="nama" placeholder="Masukkan nama pemesan" required>
                        </div>

                        <!-- Nomer WA Pemesan -->
                        <div class="mb-3">
                            <label for="phone" class="form-label fw-bold">
                                <i class="bi-whatsapp"></i> Nomor WhatsApp
                            </label>
                            <input type="tel"
                                class="form-control py-2"
                                id="phone"
                                name="phone"
                                placeholder="Masukkan nomor WhatsApp"
                                inputmode="numeric"
                                autocomplete="tel"
                                maxlength="15"
                                pattern="[0-9]{10,15}"
                                required>
                            </div>
                
                        <!-- Nomor Meja -->
                        <div class="mb-3">
                            <label for="meja" class="form-label fw-bold">
                                <i class="bi bi-grid-3x3-gap me-2"></i> Nomor Meja
                            </label>

                            @php $inputString = $merchant->table_name; 
                            $components = explode(",", $inputString); @endphp

                            <select class="form-select py-2" id="meja" name="meja" required>
                                <option value="" selected disabled>Pilih Nomor Meja</option>
                                @for ($i = 0; $i <= count($components) - 1; $i++) 
                                    <option value="{{ $i }}">{{$components[$i]}}</option>
                                @endfor
                                <!-- <option value="Take Away">Take Away</option> -->
                            </select>
                        </div>
                
                        <!-- Metode Pembayaran -->
                        <div class="mb-3">
                            <label for="metode_pembayaran" class="form-label fw-bold">
                                <i class="bi bi-credit-card-2-front me-2"></i> Metode Pembayaran
                            </label>
                            <select class="form-select py-2" id="metode_pembayaran" name="metode_pembayaran" required>
                                <option value="" selected disabled>Pilih Metode Pembayaran</option>
                                <option selected="selected" value="qris">QRIS</option>
                            </select>
                        </div>
                    </div>
                
                    <input type="hidden" id="qris_dynamic" name="qris_dynamic">

                    <div class="card-footer text-center mt-3">
                        <a href="/" class="btn btn-outline-secondary me-2" style="margin-bottom: 10px;">Lanjut Pilih Menu</a>
                        <button type="submit" id="checkout-button" class="btn btn-primary" style="margin-bottom: 10px;">Proses</button>
                    </div>
                </form>
            
            </div>
        </div>
    </div>

</section>

@if(session('error'))
<script>
    alert('{{ session('error') }}');
</script>
@endif

<script>
    //UPDATE QTY
    function updateQuantity(itemId, change) {
        const quantityInput = document.getElementById(`quantity-${itemId}`);
        let currentQuantity = parseInt(quantityInput.value);

        if (currentQuantity + change <= 0) {
            return;
        }

        currentQuantity += change;

        fetch(`/cart/update/${itemId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                quantity: currentQuantity
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Gagal memperbarui jumlah item.');
            }
        })
        .catch(error => {
            console.error(error);
            alert('Terjadi kesalahan saat memperbarui keranjang.');
        });
    }

    
</script>

<script src="{{ asset('qriscode/qrisDynamic.js')}}"></script>
<script src="{{ asset('qriscode/qrisConverter.js')}}"></script>

<script>

    document.querySelectorAll('.product-note').forEach(function(input) {
        input.addEventListener('change', function() {

            const itemId = this.dataset.id;
            const note = this.value;

            fetch(`/cart/update-note/${itemId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    note: note
                })
            })
            .then(response => response.json())
            .then(data => {

                if (!data.success) {
                    alert(data.message || 'Gagal menyimpan catatan.');
                }

            })
            .catch(error => {
                console.error(error);
                alert('Gagal menyimpan catatan.');
            });

        });

    });

    document.getElementById('checkout-button').addEventListener('click', function(event) {

        var nama = document.getElementById('nama');
        var meja = document.getElementById('meja');
        var phone = document.getElementById('phone');
        var metodePembayaran = document.getElementById('metode_pembayaran');

        if (!nama || nama.value.trim() === "") {
            alert("Nama harus diisi!");
            event.preventDefault(); // Cegah submit form
            return false;
        }

        if (!phone || phone.value.trim() === "") {
            alert("Nomor WhatsApp harus diisi!");
            event.preventDefault(); // Cegah submit form
            return false;
        }

        if (!meja || meja.value.trim() === "") {
            alert("Silakan pilih nomor meja!");
            event.preventDefault();
            return false;
        }

        if (!metodePembayaran || metodePembayaran.value.trim() === "") {
            alert("Silakan pilih metode pembayaran!");
            event.preventDefault();
            return false;
        }
    }, { once: true });


    

</script>



<!-- MODAL VOUCHER -->
<div class="modal fade" id="voucherModal" tabindex="-1"
    aria-labelledby="voucherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="voucherModalLabel">
                    <i class="bi bi-ticket-perforated text-primary me-2"></i>
                    Gunakan Voucher
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center mb-4">
                    <div class="mb-3">
                        <i class="bi bi-tags text-primary" style="font-size: 45px;"></i>
                    </div>
                    <h6 class="fw-bold">Masukkan Kode Voucher</h6>
                    <p class="text-muted small mb-0">
                        Masukkan kode voucher untuk mendapatkan potongan harga pesanan Anda.
                    </p>
                </div>

                <form id="voucher-form">
                    @csrf
                    <div class="mb-3">
                        <label for="voucher_code" class="form-label fw-semibold">Kode Voucher</label>
                        <input type="text"
                            class="form-control form-control-lg text-uppercase"
                            id="voucher_code" name="voucher_code"
                            placeholder="Contoh: HEMAT20" maxlength="50"
                            autocomplete="off" required>
                    </div>
                    <div id="voucher-message" class="small mb-3"
                        style="display: none;" role="alert"></div>
                    <button type="submit" class="btn btn-primary w-100 py-2"
                        id="apply-voucher-button">
                        <i class="bi bi-check-circle me-1"></i>
                        Terapkan Voucher
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

    const voucherForm = document.getElementById('voucher-form');
    const voucherInput = document.getElementById('voucher_code');
    const voucherMessage = document.getElementById('voucher-message');
    const applyButton = document.getElementById('apply-voucher-button');

    if (!voucherForm) return;

    voucherForm.addEventListener('submit', function (event) {
        event.preventDefault();

        const code = voucherInput.value.trim();

        if (!code) {
            voucherMessage.className = 'small mb-3 text-danger';
            voucherMessage.textContent = 'Masukkan kode voucher.';
            voucherMessage.style.display = 'block';
            return;
        }

        applyButton.disabled = true;
        applyButton.innerHTML = 'Memvalidasi...';

        fetch('{{ route("cart.apply-voucher") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                voucher_code: code
            })
        })
        .then(async response => {
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Voucher tidak valid.');
            }

            return data;
        })
        .then(data => {
            voucherMessage.className = 'small mb-3 text-success';
            voucherMessage.textContent = data.message;
            voucherMessage.style.display = 'block';

            // Reload agar diskon otomatis diganti diskon voucher.
            setTimeout(function () {
                window.location.reload();
            }, 800);
        })
        .catch(error => {
            voucherMessage.className = 'small mb-3 text-danger';
            voucherMessage.textContent = error.message;
            voucherMessage.style.display = 'block';
        })
        .finally(() => {
            applyButton.disabled = false;
            applyButton.innerHTML =
                '<i class="bi bi-check-circle me-1"></i> Terapkan Voucher';
        });
    });

});


document.addEventListener('DOMContentLoaded', function () {
    const removeButton = document.getElementById('remove-voucher');

    if (!removeButton) return;

    removeButton.addEventListener('click', async function () {
        if (!confirm('Hapus voucher yang sedang digunakan?')) return;

        removeButton.disabled = true;
        removeButton.textContent = 'Menghapus...';

        try {
            const response = await fetch(
                '{{ route("cart.remove-voucher") }}',
                {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Gagal menghapus voucher.');
            }

            window.location.reload();

        } catch (error) {
            console.error(error);
            alert(error.message);

            removeButton.disabled = false;
            removeButton.textContent = 'Hapus';
        }
    });
});


</script>

@endsection
