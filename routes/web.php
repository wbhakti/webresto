
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;

use App\Models\User;
use App\Notifications\NewOrderNotification;

use App\Http\Controllers\PromotionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProdukTerlarisController;
use App\Http\Controllers\LaporanKategoriController;
use App\Http\Controllers\ProdukTerendahController;
use App\Http\Controllers\LaporanPenjualanController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\CartController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Public, customer, admin, report, and transaction routes.
|
*/


/*
|--------------------------------------------------------------------------
| HOMEPAGE
|--------------------------------------------------------------------------
*/

Route::get('/', 'App\Http\Controllers\HomeController@menu')
    ->name('menu');

Route::get('/restoran', 'App\Http\Controllers\HomeController@menu')
    ->name('menu.restoran');

Route::get('/syaratDanKetentuan', 'App\Http\Controllers\HomeController@termconditions')
    ->name('termconditions');

Route::get('/contact', 'App\Http\Controllers\HomeController@contact')
    ->name('contact');


/*
|--------------------------------------------------------------------------
| CART & CHECKOUT
|--------------------------------------------------------------------------
*/


Route::prefix('cart')->name('cart.')->group(function () {

    Route::get('/', 'App\Http\Controllers\CartController@viewCart')
        ->name('view');

    Route::post('/add', 'App\Http\Controllers\CartController@addToCart')
        ->name('add');

    // Voucher harus sebelum route /{id}
    Route::post('/apply-voucher', [CartController::class, 'applyVoucher'])
        ->name('apply-voucher');

    Route::delete('/remove-voucher', [CartController::class, 'removeVoucher'])
        ->name('remove-voucher');

    Route::delete('/{id}', 'App\Http\Controllers\CartController@remove')
        ->name('remove');

    Route::post('/update/{id}', 'App\Http\Controllers\CartController@update')
        ->name('update');

    Route::post('/update-note/{id}', 'App\Http\Controllers\CartController@updateNote')
        ->name('update-note');
});


Route::post('/checkout', 'App\Http\Controllers\CartController@checkout')
    ->name('checkout');

Route::get('/success/{id}', 'App\Http\Controllers\CartController@success')
    ->name('success');

Route::post('/upload-pembayaran', 'App\Http\Controllers\CartController@upload')
    ->name('upload');

Route::get('/payment/status/{invoice}', 'App\Http\Controllers\CartController@status')
    ->name('status');


/*
|--------------------------------------------------------------------------
| CUSTOMER ORDER TRACKING
|--------------------------------------------------------------------------
|
| Konsumen mencari seluruh pesanan berdasarkan nomor WhatsApp
| untuk tanggal hari ini.
|
*/

Route::prefix('order')->name('order.')->group(function () {

    Route::get('/tracking', [OrderTrackingController::class, 'index'])
        ->name('tracking');

    Route::post('/tracking', [OrderTrackingController::class, 'search'])
        ->middleware('throttle:10,1')
        ->name('tracking.search');

    Route::get('/tracking/data', [OrderTrackingController::class, 'refresh'])
        ->middleware('throttle:30,1')
        ->name('tracking.refresh');

    Route::post('/tracking/reset', [OrderTrackingController::class, 'reset'])
        ->name('tracking.reset');

});


/*
|--------------------------------------------------------------------------
| ADMIN AUTHENTICATION
|--------------------------------------------------------------------------
*/

Route::get('/login', 'App\Http\Controllers\AdminController@Login')
    ->name('Login');

Route::post('/postlogin', 'App\Http\Controllers\AdminController@postlogin')
    ->name('postlogin');

Route::get('/logout', 'App\Http\Controllers\AdminController@logout')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| ADMIN DASHBOARD
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');


/*
|--------------------------------------------------------------------------
| MASTER MERCHANT
|--------------------------------------------------------------------------
*/

Route::prefix('dashboard')->group(function () {

    Route::get('/masterMerchant', 'App\Http\Controllers\AdminController@MasterMerchant')
        ->name('MasterMerchant');

    Route::post('/postmerchant', 'App\Http\Controllers\AdminController@postmerchant')
        ->name('postmerchant');

});


/*
|--------------------------------------------------------------------------
| MASTER PRODUCTS
|--------------------------------------------------------------------------
*/

Route::prefix('dashboard')->group(function () {

    Route::get('/masterProducts', 'App\Http\Controllers\ProductController@MasterProducts')
        ->name('MasterProducts');

    Route::post('/addProducts', 'App\Http\Controllers\ProductController@AddProducts')
        ->name('addProducts');

    Route::post('/editProducts', 'App\Http\Controllers\ProductController@EditProducts')
        ->name('editProducts');

    Route::post('/activedProducts', 'App\Http\Controllers\ProductController@ActivedProducts')
        ->name('activedProducts');

});


/*
|--------------------------------------------------------------------------
| MASTER CATEGORIES
|--------------------------------------------------------------------------
*/

Route::prefix('dashboard')->group(function () {

    Route::get('/masterCategories', 'App\Http\Controllers\ProductController@MasterCategories')
        ->name('MasterCategories');

    Route::post('/addCategories', 'App\Http\Controllers\ProductController@AddCategories')
        ->name('addCategories');

    Route::post('/editCategories', 'App\Http\Controllers\ProductController@EditCategories')
        ->name('editCategories');

    Route::post('/activedCategories', 'App\Http\Controllers\ProductController@ActivedCategories')
        ->name('activedCategories');

});


/*
|--------------------------------------------------------------------------
| MASTER PROMOTIONS
|--------------------------------------------------------------------------
*/

Route::prefix('dashboard')->group(function () {

    Route::get('/masterPromotions', 'App\Http\Controllers\PromotionController@MasterPromotions')
        ->name('MasterPromotions');

    Route::post('/addPromotions', 'App\Http\Controllers\PromotionController@AddPromotions')
        ->name('addPromotions');

    Route::post('/editPromotions', 'App\Http\Controllers\PromotionController@EditPromotions')
        ->name('editPromotions');

    Route::post('/activedPromotions', 'App\Http\Controllers\PromotionController@ActivedPromotions')
        ->name('activedPromotions');

});

Route::get('/promotion/{id}', [PromotionController::class, 'show'])
    ->name('promotion.show');

/*
|--------------------------------------------------------------------------
| TRANSACTIONS
|--------------------------------------------------------------------------
*/

Route::get('/dashboard/transaction', 'App\Http\Controllers\AdminController@transaction')
    ->name('transaction');

Route::get('/dashboard/dayTransaction', 'App\Http\Controllers\AdminController@dayTransaction')
    ->name('dayTransaction');

Route::get('/dashboard/settingorder', 'App\Http\Controllers\AdminController@settingorder')
    ->name('settingorder');

Route::get('/reportTransaction', 'App\Http\Controllers\AdminController@ReportTransaction')
    ->name('ReportTransaction');

Route::post('/CloseOrder', 'App\Http\Controllers\AdminController@CloseOrder')
    ->name('CloseOrder');

Route::post('/updatestatus', 'App\Http\Controllers\AdminController@UpdateStatus')
    ->name('updatestatus');


/*
|--------------------------------------------------------------------------
| REPORTS
|--------------------------------------------------------------------------
*/

// Product reports

Route::prefix('laporan/produk')->name('laporan.produk.')->group(function () {

    Route::get('/terlaris', [ProdukTerlarisController::class, 'index'])
        ->name('terlaris');

    Route::get('/per-kategori', [LaporanKategoriController::class, 'index'])
        ->name('per-kategori');

    Route::get('/terendah', [ProdukTerendahController::class, 'index'])
        ->name('terendah');

});


// Sales reports

Route::prefix('laporan/penjualan')->name('laporan.penjualan.')->group(function () {

    Route::get('/periode', [LaporanPenjualanController::class, 'periode'])
        ->name('periode');

    Route::get('/perhari', [LaporanPenjualanController::class, 'perHari'])
        ->name('perhari');

    Route::get('/jam', [LaporanPenjualanController::class, 'perJam'])
        ->name('jam');

});


/*
|--------------------------------------------------------------------------
| PUSH NOTIFICATION SUBSCRIPTION
|--------------------------------------------------------------------------
*/

Route::post('/subscribe', 'App\Http\Controllers\AdminController@subscribe')
    ->name('subscribe');


/*
|--------------------------------------------------------------------------
| TEST NOTIFICATION
|--------------------------------------------------------------------------
|
| Hanya untuk testing. Sebaiknya hapus atau lindungi route ini
| setelah proses pengujian selesai.
|
*/

Route::get('/test-notification', function () {

    $admin = User::where('role', 'kasir')->first();

    if (!$admin) {
        return 'Admin tidak ditemukan';
    }

    Log::info('Admin ditemukan', [
        'id' => $admin->id,
    ]);

    Log::info('Subscription', [
        'count' => $admin->pushSubscriptions()->count(),
    ]);

    $order = (object) [
        'id_transaction' => 999,
        'nama' => 'Test Customer',
    ];

    try {

        $admin->notify(
            new NewOrderNotification($order)
        );

        Log::info('Notifikasi berhasil dikirim');

        return 'Notifikasi terkirim';

    } catch (\Throwable $e) {

        Log::error('Gagal mengirim notifikasi', [
            'message' => $e->getMessage(),
        ]);

        return $e->getMessage();
    }

});
