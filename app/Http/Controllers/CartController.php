<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\User;
use App\Services\FirebaseService;
use App\Services\QrisService;
use App\Models\Promotion;
use App\Models\Product;
use App\Models\Category;
use App\Models\Transaction;

class CartController extends Controller
{
    public function addToCart(Request $request)
    {

        $timeNow = now()->format('H:i');

        $merchant = DB::table('merchants')
        ->where('id', $request->input('merchantId'))->first();

        if ($timeNow < $merchant->open) {
            return response()->json([
                'message' => 'Mohon Maaf, order belum dibuka'
            ]);
        }
        
        if ($timeNow > $merchant->closed) {
            return response()->json([
                'message' => 'Mohon Maaf, order sudah ditutup'
            ]);
        }

        $productId = $request->input('id');
        $productName = $request->input('name');
        $productPrice = $request->input('price');
        $quantity = $request->input('quantity', 1);
        $img = $request->input('productImage');

        //get cart
        $cart = session()->get('cart', []);

        //sudah ada di cart
        if (isset($cart[$productId])) {
            $cart[$productId]['quantity'] += $quantity;
        } else {
            //produk baru ke cart
            $cart[$productId] = [
                'product_id' => $productId,
                'product_name' => $productName,
                'price' => $productPrice,
                'quantity' => $quantity,
                'product_discount' => '0',
                'promotion_id' => '',
                'note' => '',
                'image' => $img,
            ];
        }

        session()->put('cart', $cart);

        return response()->json([
            'message' => 'Produk berhasil ditambahkan ke keranjang.',
            'cart' => $cart,
        ]);
    }

    
    public function viewCart()
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            session()->forget('applied_voucher');

            return redirect('/')
                ->with('error', 'Keranjang belanja Anda kosong.');
        }

        $merchant = DB::table('merchants')->first();
        $cartCount = count($cart);

        $now = now();
        $currentTime = $now->format('H:i:s');

        $appliedVoucher = session()->get('applied_voucher');
        $voucherDiscount = 0;

        // Reset diskon agar tidak terjadi akumulasi dari perhitungan sebelumnya.
        foreach ($cart as $key => $item) {
            $cart[$key]['promotion_id'] = '';
            $cart[$key]['product_discount'] = 0;
        }

        // Hitung subtotal keranjang.
        $subtotal = 0;

        foreach ($cart as $item) {
            $subtotal +=
                (float) $item['price'] * (int) $item['quantity'];
        }

        /*
        * JIKA VOUCHER AKTIF
        * Promo otomatis tidak dijalankan.
        */
        if (!empty($appliedVoucher)) {

            $voucher = Promotion::where(
                'id',
                $appliedVoucher['promotion_id'] ?? null
            )
                ->where('promotion_method', 'voucher')
                ->where('is_active', true)
                ->with(['products', 'categories'])
                ->first();

            $voucherValid = $voucher !== null;

            // Periksa masa berlaku voucher.
            if ($voucherValid) {
                if (
                    $voucher->start_at &&
                    $currentTime < $voucher->start_at
                ) {
                    $voucherValid = false;
                }

                if (
                    $voucher->end_at &&
                    $currentTime > $voucher->end_at
                ) {
                    $voucherValid = false;
                }
            }

            // Periksa minimum pembelian.
            if (
                $voucherValid &&
                $subtotal < (float) $voucher->minimum_purchase
            ) {
                $voucherValid = false;
            }

            // Periksa kuota voucher.
            if (
                $voucherValid &&
                !is_null($voucher->quota)
            ) {
                $usedQuota = DB::table('promotion_usages')
                    ->where('promotion_id', $voucher->id)
                    ->count();

                if ($usedQuota >= $voucher->quota) {
                    $voucherValid = false;
                }
            }

            if ($voucherValid) {

                // Hitung subtotal produk yang memenuhi syarat voucher.
                $eligibleSubtotal = 0;

                foreach ($cart as $item) {
                    $product = Product::find($item['product_id']);

                    if (
                        $product &&
                        $this->isApplicablePromo($voucher, $product)
                    ) {
                        $eligibleSubtotal +=
                            (float) $item['price'] *
                            (int) $item['quantity'];
                    }
                }

                if ($eligibleSubtotal > 0) {

                    // Hitung diskon voucher.
                    if ($voucher->type === 'percentage') {
                        $voucherDiscount =
                            $eligibleSubtotal * ($voucher->value / 100);

                    } elseif ($voucher->type === 'fixed') {
                        $voucherDiscount = min(
                            $voucher->value,
                            $eligibleSubtotal
                        );
                    }

                    // Batasi diskon maksimum.
                    if (
                        !is_null($voucher->max_discount) &&
                        $voucher->max_discount > 0
                    ) {
                        $voucherDiscount = min(
                            $voucherDiscount,
                            $voucher->max_discount
                        );
                    }

                    $voucherDiscount = min(
                        $voucherDiscount,
                        $eligibleSubtotal
                    );

                } else {
                    $voucherValid = false;
                }
            }

            // Jika voucher tidak valid, hapus dari session.
            if (!$voucherValid) {
                session()->forget('applied_voucher');
                $appliedVoucher = null;
                $voucherDiscount = 0;
            }
        }

        /*
        * JIKA TIDAK ADA VOUCHER
        * Jalankan promo otomatis.
        */
        if (empty($appliedVoucher)) {

            $promotions = Promotion::where('is_active', true)
                ->where('promotion_method', 'automatic')
                ->where(function ($query) use ($currentTime) {
                    $query->whereNull('start_at')
                        ->orWhereTime('start_at', '<=', $currentTime);
                })
                ->where(function ($query) use ($currentTime) {
                    $query->whereNull('end_at')
                        ->orWhereTime('end_at', '>=', $currentTime);
                })
                ->with(['products', 'categories'])
                ->get();

            foreach ($promotions as $promotion) {

                foreach ($cart as $key => $item) {

                    $product = Product::find($item['product_id']);

                    if (
                        !$product ||
                        !$this->isApplicablePromo($promotion, $product)
                    ) {
                        continue;
                    }

                    $itemDiscount = 0;

                    if ($promotion->type === 'percentage') {
                        $itemDiscount =
                            $item['price'] * ($promotion->value / 100);

                    } elseif ($promotion->type === 'fixed') {
                        $itemDiscount = min(
                            $promotion->value,
                            $item['price']
                        );
                    }

                    $cart[$key]['promotion_id'] = $promotion->id;
                    $cart[$key]['product_discount'] = $itemDiscount;
                }
            }
        }

        // Simpan hasil perhitungan promo ke session.
        session()->put('cart', $cart);

        return response()
            ->view('home-page.cart', compact(
                'cart',
                'merchant',
                'cartCount',
                'voucherDiscount',
                'appliedVoucher'
            ))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }


    private function isApplicablePromo($promotion, $product)
    {
        if ($promotion->scope === 'all') {
            return true;
        }

        if ($promotion->scope === 'product') {
            return $promotion->products
                ->contains('product_id', $product->id);
        }

        if ($promotion->scope === 'category') {
            return $promotion->categories
                ->contains('category_id', $product->category_id);
        }

        return false;
    }

    public function remove($id)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$id])) {
            unset($cart[$id]);
            session()->put('cart', $cart);
        }

        return redirect()
        ->route('cart.view')
        ->with('success', 'Item berhasil dihapus dari keranjang.');
    }

    
    public function update(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1'
        ]);

        $cart = session()->get('cart', []);

        if (!isset($cart[$id])) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.'
            ], 404);
        }

        // Update quantity.
        $cart[$id]['quantity'] = (int) $request->quantity;

        // Simpan cart ke session.
        session()->put('cart', $cart);

        return response()->json([
            'success' => true,
            'message' => 'Jumlah produk berhasil diperbarui.'
        ]);
    }

    public function updateNote(Request $request, $id)
    {
        $request->validate([
            'note' => 'nullable|string|max:255',
        ]);

        $cart = session()->get('cart', []);

        if (!isset($cart[$id])) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan di cart.'
            ], 404);
        }

        $cart[$id]['note'] = $request->note;

        session()->put('cart', $cart);

        return response()->json([
            'success' => true,
            'message' => 'Catatan berhasil disimpan.'
        ]);
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^[0-9]{10,15}$/'],
            'meja' => ['required'],
            'metode_pembayaran' => ['required'],
        ]);

        try {
            $now = Carbon::now();
            $invoiceNumber = 'ORDER' . $now->format('YmdHis');

            $merchant = DB::table('merchants')->first();

            if (!$merchant) {
                throw new \Exception('Data merchant tidak ditemukan.');
            }

            $components = explode(',', $merchant->table_name);
            $mejaIndex = (int) $request->input('meja');

            if (!isset($components[$mejaIndex])) {
                throw new \Exception('Nomor meja tidak valid.');
            }

            $mmeja = trim($components[$mejaIndex]);

            $cart = session('cart', []);

            if (empty($cart)) {
                return redirect()->route('menu')
                    ->with('error', 'Keranjang belanja kosong.');
            }

            $details = [];
            $subtotaldiscount = 0;
            $idPromotion = '';

            $appliedVoucher = session()->get('applied_voucher');

            $voucherDiscount = 0;

            $currentTime = $now->format('H:i:s');

            // Hitung subtotal keranjang.
            $subtotal = 0;

            foreach ($cart as $item) {
                $subtotal +=
                    (float) $item['price'] * (int) $item['quantity'];
            }

            /*
            * JIKA VOUCHER AKTIF
            * Promo otomatis tidak dijalankan.
            */
            if (!empty($appliedVoucher)) {

                $voucher = Promotion::where(
                    'id',
                    $appliedVoucher['promotion_id'] ?? null
                )
                    ->where('promotion_method', 'voucher')
                    ->where('is_active', true)
                    ->with(['products', 'categories'])
                    ->first();

                $voucherValid = $voucher !== null;

                // Periksa masa berlaku voucher.
                if ($voucherValid) {
                    if (
                        $voucher->start_at &&
                        $currentTime < $voucher->start_at
                    ) {
                        $voucherValid = false;
                    }

                    if (
                        $voucher->end_at &&
                        $currentTime > $voucher->end_at
                    ) {
                        $voucherValid = false;
                    }
                }

                // Periksa minimum pembelian.
                if (
                    $voucherValid &&
                    $subtotal < (float) $voucher->minimum_purchase
                ) {
                    $voucherValid = false;
                }

                // Periksa kuota voucher.
                if (
                    $voucherValid &&
                    !is_null($voucher->quota)
                ) {
                    $usedQuota = DB::table('promotion_usages')
                        ->where('promotion_id', $voucher->id)
                        ->count();

                    if ($usedQuota >= $voucher->quota) {
                        $voucherValid = false;
                    }
                }

                if ($voucherValid) {
                    // Hitung subtotal produk yang memenuhi syarat voucher.
                    $eligibleSubtotal = 0;

                    foreach ($cart as $item) {
                        $product = Product::find($item['product_id']);

                        if (
                            $product &&
                            $this->isApplicablePromo($voucher, $product)
                        ) {
                            $eligibleSubtotal +=
                                (float) $item['price'] *
                                (int) $item['quantity'];
                        }
                    }

                    if ($eligibleSubtotal > 0) {

                        // Hitung diskon voucher.
                        if ($voucher->type === 'percentage') {
                            $voucherDiscount =
                                $eligibleSubtotal * ($voucher->value / 100);

                        } elseif ($voucher->type === 'fixed') {
                            $voucherDiscount = min(
                                $voucher->value,
                                $eligibleSubtotal
                            );
                        }

                        // Batasi diskon maksimum.
                        if (
                            !is_null($voucher->max_discount) &&
                            $voucher->max_discount > 0
                        ) {
                            $voucherDiscount = min(
                                $voucherDiscount,
                                $voucher->max_discount
                            );
                        }

                        $voucherDiscount = min(
                            $voucherDiscount,
                            $eligibleSubtotal
                        );

                    } else {
                        $voucherValid = false;
                    }
                }

                // Jika voucher tidak valid, hapus dari session.
                if (!$voucherValid) {
                    session()->forget('applied_voucher');
                    $appliedVoucher = null;
                    $voucherDiscount = 0;
                }
            }

            foreach ($cart as $id => $item) {
                $qty = (int) ($item['quantity'] ?? 0);
                $price = (int) ($item['price'] ?? 0);

                if (empty($appliedVoucher)) {
                    $discount = (int) ($item['product_discount'] ?? 0);
                    Log::error('checkout x');
                } else {
                    $discount = 0;
                    Log::error('checkout y');
                }
                

                if ($qty <= 0 || $price < 0 || $discount < 0) {
                    throw new \Exception('Data produk dalam keranjang tidak valid.');
                }

                $subtotaldiscount += $qty * $discount;

                if (!empty($item['promotion_id'])) {
                    $idPromotion = $item['promotion_id'];
                }

                $details[] = [
                    'product_id'   => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'price'        => $price,
                    'quantity'     => $qty,
                    'discount'     => $qty * $discount,
                    'subtotal'     => $qty * $price,
                    'note'         => $item['note'] ?? '',
                ];
            }

            if (!empty($appliedVoucher)) {
                $subtotaldiscount = $voucherDiscount;
            }

            $grandTotal = $subtotal - $subtotaldiscount;

            Log::error('checkout x' . $grandTotal );
            

            if ($grandTotal < 0) {
                throw new \Exception('Total pembayaran tidak valid.');
            }

            // Generate QRIS sebelum penyimpanan database.
            $qrisDynamic = QrisService::makeDynamicQR(
                $merchant->qris_info,
                $grandTotal
            );

            /*
            * TRANSACTION DATABASE
            * Semua insert harus berhasil atau semuanya dibatalkan.
            */
            $transactionId = DB::transaction(function () use (
                $invoiceNumber,
                $request,
                $mmeja,
                $qrisDynamic,
                $subtotal,
                $subtotaldiscount,
                $grandTotal,
                $details,
                $idPromotion,
                $now
            ) {
                // 1. Simpan transaksi utama
                $transactionId = DB::table('transactions')->insertGetId([
                    'invoice_number' => $invoiceNumber,
                    'source' => 'WEB ORDER',
                    'customer' => $request->input('nama'),
                    'customer_hp' => $request->input('phone'),
                    'table_id' => $mmeja,
                    'cashier_id' => '',
                    'qr_code' => $qrisDynamic,
                    'subtotal' => $subtotal,
                    'discount' => $subtotaldiscount,
                    'tax' => 0,
                    'service_charge' => 0,
                    'grand_total' => $grandTotal,
                    'payment_status' => 'UNPAID',
                    'payment_method' => $request->input('metode_pembayaran'),
                    'order_status' => 'UNPAID',
                    'notes' => '',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                // 2. Simpan seluruh item transaksi
                $transactionItems = [];

                foreach ($details as $item) {
                    $transactionItems[] = [
                        'transaction_id' => $transactionId,
                        'product_id' => $item['product_id'],
                        'product_name' => $item['product_name'],
                        'price' => $item['price'],
                        'quantity' => $item['quantity'],
                        'discount' => $item['discount'],
                        'subtotal' => $item['subtotal'],
                        'note' => $item['note'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('transaction_items')->insert($transactionItems);

                // 3. Simpan penggunaan promo jika ada
                if (!empty($idPromotion)) {
                    DB::table('promotion_usages')->insert([
                        'promotion_id' => $idPromotion,
                        'transaction_id' => $transactionId,
                        'customer_id' => null,
                        'discount_amount' => $subtotaldiscount,
                        'used_at' => $now,
                    ]);
                }

                return $transactionId;
            });

            /*
            * Sampai di sini database sudah berhasil COMMIT.
            * FCM tidak boleh menggagalkan transaksi checkout.
            */
            try {
                $admin = User::where('role', 'kasir')->first();

                if (!$admin) {
                    Log::warning('Admin kasir tidak ditemukan.');
                } elseif (empty($admin->fcm_token)) {
                    Log::warning('FCM token admin kosong.', [
                        'admin_id' => $admin->id,
                    ]);
                } else {
                    $firebase = app(FirebaseService::class);

                    $firebase->sendToToken(
                        $admin->fcm_token,
                        'Order Baru',
                        'Ada order baru dari ' . $request->input('nama'),
                        [
                            'type' => 'NEW_ORDER',
                            'idTransaksi' => (string) $transactionId,
                            'customer' => $request->input('nama'),
                            'customer_hp' => $request->input('phone'),
                            'meja' => (string) $mmeja,
                            'status' => 'UNPAID',
                        ]
                    );
                }
            } catch (\Throwable $e) {
                Log::error('Gagal kirim FCM', [
                    'transaction_id' => $transactionId,
                    'error' => $e->getMessage(),
                ]);
            }

            // Kosongkan cart hanya setelah database berhasil commit.
            session()->forget('cart');
            session()->forget('applied_voucher');

            return redirect()->route('success', [
                'id' => $transactionId
            ]);

        } catch (\Throwable $e) {
            Log::error('Gagal proses checkout', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('menu')
                ->with('error', 'Gagal checkout. Silakan coba kembali.');
        }
    }

    public function success($id)
    {
        try {

            $transaction = DB::table('transactions')
                ->where('transaction_id', $id)
                ->first();

            if (!$transaction) {
                abort(404);
            }

            // Jika pembayaran sudah PAID, arahkan ke halaman tracking
            if (strtoupper($transaction->payment_status) === 'PAID') {

                // Simpan nomor WhatsApp untuk ditampilkan otomatis di tracking
                if (!empty($transaction->customer_hp)) {
                    session(['tracking_phone' => $transaction->customer_hp]);
                }

                return redirect()->route('order.tracking');
            }

            $merchant = DB::table('merchants')->first();
            $phone_wa = $merchant->phone ?? null;

            $nama = $transaction->customer;
            $meja = $transaction->table_id;
            $qrisDynamic = $transaction->qr_code;
            $totalTagihan = $transaction->subtotal;

            $details = DB::table('transaction_items')
                ->where('transaction_id', $id)
                ->get();

            if ($transaction->payment_method == 'qris') {

                $textHeading = 'Order berhasil dibuat!';
                $textBody = 'Segera lakukan pembayaran untuk proses pemesanan makanan!';

                return view('home-page.checkout', [
                    'phone_wa' => $phone_wa,
                    'cartCount' => 0,
                    'qrisDynamic' => $qrisDynamic,
                    'isQRIS' => true,
                    'head' => $textHeading,
                    'body' => $textBody,
                    'nama' => $nama,
                    'meja' => $meja,
                    'metodePembayaran' => 'QRIS',
                    'discount' => $transaction->discount,
                    'totalTagihan' => $totalTagihan,
                    'details' => $details,
                    'idtransaksi' => $id,
                    'invoiceNumber' => $transaction->invoice_number
                ]);

            } else {

                $textHeading = 'Order berhasil dibuat!';
                $textBody = 'Segera lakukan pembayaran dikasir!';

                return view('home-page.checkout', [
                    'phone_wa' => $phone_wa,
                    'cartCount' => 0,
                    'isQRIS' => false,
                    'head' => $textHeading,
                    'body' => $textBody,
                    'nama' => $nama,
                    'meja' => $meja,
                    'metodePembayaran' => 'TUNAI',
                    'discount' => $transaction->discount,
                    'totalTagihan' => $totalTagihan,
                    'details' => $details,
                    'idtransaksi' => $id,
                    'invoiceNumber' => $transaction->invoice_number
                ]);
            }

        } catch (\Exception $e) {

            Log::error('Gagal proses data: ' . $e->getMessage());

            return redirect()->route('menu')
                ->with('error', 'Status transaksi gagal');
        }
    }

    public function upload(Request $request)
    {
        $request->validate([
            'bukti_pembayaran' => 'required|image|mimes:jpg,jpeg,png|max:5120',
            'idtransaksi' => 'required|integer',
        ]);

        $tmp = null;
        $source = null;
        $filename = 'buktitransfer_' . $request->input('idtransaksi') . '.jpg';
        $directory = public_path('invoice');
        $outputPath = $directory . DIRECTORY_SEPARATOR . $filename;

        try {
            $image = $request->file('bukti_pembayaran');
            $imagePath = $image->getRealPath();
            $mimeType = $image->getMimeType();

            // Pastikan gambar valid.
            $imageInfo = getimagesize($imagePath);

            if ($imageInfo === false) {
                throw new \RuntimeException('File gambar tidak valid.');
            }

            $widthOrig = $imageInfo[0];
            $heightOrig = $imageInfo[1];

            if ($widthOrig <= 0 || $heightOrig <= 0) {
                throw new \RuntimeException('Dimensi gambar tidak valid.');
            }

            // Batas dimensi maksimal: 600 x 1000, tanpa memperbesar gambar.
            $scale = min(
                600 / $widthOrig,
                1000 / $heightOrig,
                1
            );

            $width = max(1, (int) round($widthOrig * $scale));
            $height = max(1, (int) round($heightOrig * $scale));

            // Baca gambar sumber.
            if ($mimeType === 'image/jpeg') {
                $source = imagecreatefromjpeg($imagePath);
            } elseif ($mimeType === 'image/png') {
                /*
                * Abaikan hanya warning iCCP tertentu.
                * Warning PHP lainnya tetap diteruskan.
                */
                set_error_handler(function (
                    $severity,
                    $message,
                    $file,
                    $line
                ) {
                    if (strpos(
                        $message,
                        'iCCP: known incorrect sRGB profile'
                    ) !== false) {
                        return true;
                    }

                    return false;
                });

                try {
                    $source = imagecreatefrompng($imagePath);
                } finally {
                    restore_error_handler();
                }
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Format gambar tidak didukung.',
                ], 422);
            }

            if ($source === false) {
                throw new \RuntimeException('Gagal membaca gambar.');
            }

            // Buat kanvas JPEG dengan latar belakang putih.
            $tmp = imagecreatetruecolor($width, $height);

            if ($tmp === false) {
                throw new \RuntimeException('Gagal membuat kanvas gambar.');
            }

            $white = imagecolorallocate($tmp, 255, 255, 255);
            imagefill($tmp, 0, 0, $white);

            // Resize gambar sesuai dimensi yang dihitung.
            if (!imagecopyresampled(
                $tmp,
                $source,
                0,
                0,
                0,
                0,
                $width,
                $height,
                $widthOrig,
                $heightOrig
            )) {
                throw new \RuntimeException('Gagal mengubah ukuran gambar.');
            }

            // Tambahkan watermark.
            $font = public_path('arial.ttf');

            if (!file_exists($font)) {
                throw new \RuntimeException('File font arial.ttf tidak ditemukan.');
            }

            $fontSize = 12;
            $textColor = imagecolorallocate($tmp, 0, 0, 0);
            $timestamp = 'fivestar : ' .
                Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

            imagettftext(
                $tmp,
                $fontSize,
                0,
                20,
                min(50, $height - 5),
                $textColor,
                $font,
                $timestamp
            );

            // Pastikan direktori tujuan tersedia.
            if (!is_dir($directory)) {
                if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
                    throw new \RuntimeException(
                        'Gagal membuat direktori invoice.'
                    );
                }
            }

            if (!is_writable($directory)) {
                throw new \RuntimeException(
                    'Direktori invoice tidak dapat ditulisi.'
                );
            }

            // Semua output disimpan sebagai JPEG.
            if (!imagejpeg($tmp, $outputPath, 80)) {
                throw new \RuntimeException('Gagal menyimpan gambar.');
            }

            // Bersihkan resource GD.
            imagedestroy($tmp);
            $tmp = null;

            imagedestroy($source);
            $source = null;

            // Update transaksi setelah gambar berhasil disimpan.
            $updated = DB::table('transactions')
                ->where('transaction_id', $request->input('idtransaksi'))
                ->update([
                    'payment_proof' => $filename,
                    'order_status' => 'PAID',
                    'payment_status' => 'PAID',
                    'updated_at' => Carbon::now('Asia/Jakarta')
                        ->format('Y-m-d H:i:s'),
                ]);

            $transaction = DB::table('transactions')
                ->where('transaction_id', $request->input('idtransaksi'))
                ->first();

            if (!$transaction) {
                throw new \RuntimeException('Transaksi tidak ditemukan.');
            }

            // Notifikasi FCM tidak boleh menggagalkan upload.
            try {
                $admin = User::where('role', 'kasir')->first();

                if (!$admin) {
                    Log::warning('Admin kasir tidak ditemukan');
                } elseif (empty($admin->fcm_token)) {
                    Log::warning('FCM token admin kosong', [
                        'admin_id' => $admin->id,
                    ]);
                } else {
                    $firebase = app(FirebaseService::class);

                    $firebase->sendToToken(
                        $admin->fcm_token,
                        'Order Sudah Di Bayar',
                        'Ada order baru sudah di bayar dari ' . $transaction->customer,
                        [
                            'type' => 'NEW_ORDER',
                            'idTransaksi' => (string) $transaction->transaction_id,
                            'customer' => $transaction->customer,
                            'meja' => (string) $transaction->table_id,
                            'status' => $transaction->payment_status,
                        ]
                    );
                }
            } catch (\Throwable $e) {
                Log::error('Gagal kirim FCM', [
                    'error' => $e->getMessage(),
                ]);
            }

            return response()->json([
                'success' => true,
                'imageUrl' => url('webkopinggir/public/invoice/' . $filename),
            ]);

        } catch (\Throwable $e) {
            Log::error('Gagal upload bukti pembayaran', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengupload file.',
            ], 500);

        } finally {
            if ($tmp !== null && $tmp !== false) {
                imagedestroy($tmp);
            }

            if ($source !== null && $source !== false) {
                imagedestroy($source);
            }
        }
    }
    
    public function status($invoice)
    {
        $merchant = DB::table('merchants')->first();
        $phone_wa = $merchant->phone; 

        $transaction = Transaction::where(
            'invoice_number',
            $invoice
        )->firstOrFail();

        $details = DB::table('transaction_items')->where('transaction_id', $transaction->transaction_id)->get();
        
        $pesanDetail= '';
        
        foreach ($details as $item) {
            $pesanDetail = $pesanDetail. $item->product_name.' ['.$item->quantity.'] Rp '.($item->price * $item->quantity) - ($item->discount * $item->quantity).'%0A';
            $pesanDetail = $pesanDetail.'Catatan : '.$item->note.' %0A';
        }

        $mimage = 'fivestar/public/invoice/'. $transaction->payment_proof;
        $waMessage = 'Hallo, saya ingin mengkonfirmasi pesanan saya.%0A%0A'.
                    'ID Transaksi: '.$invoice.'%0A'.
                    'Nama: '.$transaction->customer.'%0A'.
                    'Nomor Meja: '.$transaction->table_id.'%0A'.
                    'Metode Pembayaran: '.$transaction->payment_method.'%0A'.
                    'Sub Total Pemesanan: Rp '.number_format($transaction->subtotal, 0, ',', '.').'%0A'.
                    'Diskon: Rp '.number_format($transaction->discount, 0, ',', '.').'%0A'.
                    'Total Pembayaran: Rp '.number_format($transaction->grand_total, 0, ',', '.').'%0A%0A'.
                    'Bukti Transfer: Rp '.url($mimage).'%0A%0A'.
                    '*Detail Pesanan:*%0A'.$pesanDetail.'%0A%0A ';

        $waLink = 'https://wa.me/'.$phone_wa.'?text='.$waMessage;

        return view('home-page/status', [
            'transaction' => $transaction, 
            'whatsappUrl' => $waLink,
            'cartCount' => 0
        ]);
    }


    public function applyVoucher(Request $request)
    {
        $request->validate([
            'voucher_code' => 'required|string|max:45',
        ]);

        try {
            $code = strtoupper(trim($request->voucher_code));

            $cart = session()->get('cart', []);

            if (empty($cart)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Keranjang belanja kosong.',
                ], 422);
            }

            $voucher = Promotion::where('code', $code)
                ->where('promotion_method', 'voucher')
                ->where('is_active', true)
                ->first();

            if (!$voucher) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode voucher tidak ditemukan atau tidak aktif.',
                ], 422);
            }

            // Validasi jam berlaku.
            $currentTime = now()->format('H:i:s');

            if (
                ($voucher->start_at && $currentTime < $voucher->start_at) ||
                ($voucher->end_at && $currentTime > $voucher->end_at)
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher belum berlaku atau sudah melewati masa berlaku.',
                ], 422);
            }

            // Hitung subtotal keranjang.
            $subtotal = 0;
            $eligibleSubtotal = 0;
            $hasApplicableProduct = false;

            foreach ($cart as $item) {
                $qty = (int) ($item['quantity'] ?? 0);
                $price = (float) ($item['price'] ?? 0);

                if ($qty <= 0 || $price < 0) {
                    continue;
                }

                $itemSubtotal = $qty * $price;
                $subtotal += $itemSubtotal;

                $product = Product::find($item['product_id']);

                if (
                    $product &&
                    $this->isApplicablePromo($voucher, $product)
                ) {
                    $eligibleSubtotal += $itemSubtotal;
                    $hasApplicableProduct = true;
                }
            }

            if (!$hasApplicableProduct || $eligibleSubtotal <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher tidak berlaku untuk produk di keranjang.',
                ], 422);
            }

            // Validasi minimum pembelian.
            if ($subtotal < (float) $voucher->minimum_purchase) {
                return response()->json([
                    'success' => false,
                    'message' => 'Minimum pembelian Rp ' .
                        number_format($voucher->minimum_purchase, 0, ',', '.') .
                        ' untuk menggunakan voucher ini.',
                ], 422);
            }

            // Validasi kuota voucher.
            if (!is_null($voucher->quota)) {
                $usedQuota = DB::table('promotion_usages')
                    ->where('promotion_id', $voucher->id)
                    ->count();

                if ($usedQuota >= $voucher->quota) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Kuota voucher sudah habis.',
                    ], 422);
                }
            }

            // Hitung diskon.
            if ($voucher->type === 'percentage') {
                $discount = $eligibleSubtotal * ($voucher->value / 100);
            } elseif ($voucher->type === 'fixed') {
                $discount = min($voucher->value, $eligibleSubtotal);
            } else {
                $discount = 0;
            }

            // Batasi diskon maksimal jika max_discount diisi.
            if (!is_null($voucher->max_discount) && $voucher->max_discount > 0) {
                $discount = min($discount, $voucher->max_discount);
            }

            $discount = min($discount, $subtotal);

            if ($discount <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher tidak menghasilkan potongan harga.',
                ], 422);
            }

            // Simpan voucher ke session.
            session()->put('applied_voucher', [
                'promotion_id' => $voucher->id,
                'code' => $voucher->code,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Voucher berhasil diterapkan.',
                'code' => $voucher->code,
                'discount' => number_format($discount, 0, ',', '.'),
                'subtotal' => number_format($subtotal, 0, ',', '.'),
                'total' => number_format(max(0, $subtotal - $discount), 0, ',', '.'),
            ]);

        } catch (\Throwable $e) {
            Log::error('Gagal menerapkan voucher: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memvalidasi voucher.',
            ], 500);
        }
    }


    public function removeVoucher(Request $request)
    {
        try {
            // Hapus voucher dari session
            session()->forget('applied_voucher');

            return response()->json([
                'success' => true,
                'message' => 'Voucher berhasil dihapus.'
            ]);

        } catch (\Throwable $e) {

            Log::error('Gagal menghapus voucher', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus voucher.'
            ], 500);
        }
    }

}
