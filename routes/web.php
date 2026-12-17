<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\Owner\OwnerController;
use App\Http\Controllers\Pac;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\Stokis;
use App\Http\Controllers\WarehouseDocController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. PUBLIK / PEMBELI UMUM (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('/katalog', [ShopController::class, 'catalog'])->name('shop.index');
Route::get('/produk/{slug}', [ShopController::class, 'show'])->name('shop.show');
Route::get('/promo', [ShopController::class, 'promo'])->name('shop.promo');
Route::get('/tentang-kami', [ShopController::class, 'about'])->name('about');
Route::get('/kontak', [ShopController::class, 'contact'])->name('contact');

// Sitemap XML dinamis untuk SEO (geraipangannurani.id)
Route::get('/sitemap.xml', function () {
    $products = \App\Models\Product::query()
        ->where('is_active', true)
        ->latest('updated_at')
        ->get(['slug', 'updated_at']);

    $staticUrls = [
        ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily', 'lastmod' => now()->toAtomString()],
        ['loc' => route('shop.index'), 'priority' => '0.9', 'changefreq' => 'daily', 'lastmod' => now()->toAtomString()],
        ['loc' => route('shop.promo'), 'priority' => '0.8', 'changefreq' => 'daily', 'lastmod' => now()->toAtomString()],
        ['loc' => route('about'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => now()->toAtomString()],
        ['loc' => route('contact'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => now()->toAtomString()],
    ];

    $productUrls = $products->map(fn ($p) => [
        'loc'        => route('shop.show', $p->slug),
        'priority'   => '0.8',
        'changefreq' => 'weekly',
        'lastmod'    => optional($p->updated_at)->toAtomString() ?: now()->toAtomString(),
    ])->all();

    $urls = array_merge($staticUrls, $productUrls);

    return response()->view('seo.sitemap', compact('urls'), 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
    ]);
})->name('sitemap');

// Menu Borongan: PAC login dulu, lalu kembali ke area borongan
Route::get('/borongan', fn () => redirect()->route('pac.dashboard'))->middleware('role:pac')->name('bulk');

Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'show'])->name('show');
    Route::post('/add', [CartController::class, 'add'])->name('add');
    Route::patch('/items/{product}', [CartController::class, 'update'])->name('update');
    Route::delete('/items/{product}', [CartController::class, 'remove'])->name('remove');
    Route::delete('/', [CartController::class, 'clear'])->name('clear');
});

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

Route::get('/pembayaran/{order:order_number}/{token}', [PaymentController::class, 'show'])->name('pay.show');
Route::get('/pembayaran/{order:order_number}/{token}/status', [PaymentController::class, 'status'])->middleware('throttle:40,1')->name('pay.status');
Route::post('/pembayaran/{order:order_number}/{token}/bukti', [PaymentController::class, 'uploadProof'])->middleware('throttle:10,1')->name('pay.proof');
Route::post('/pembayaran/{order:order_number}/{token}/simulasi', [PaymentController::class, 'simulate'])->name('pay.simulate');
Route::get('/invoice/{order:order_number}/{token}', [InvoiceController::class, 'customer'])->name('invoice.public');
Route::get('/invoice/{order:order_number}/{token}/pdf', [InvoiceController::class, 'customerPdf'])->name('invoice.public.pdf');

// Riwayat pembelian tanpa login: Nama + NIK -> OTP -> hasil
Route::get('/riwayat', [HistoryController::class, 'form'])->name('history.form');
Route::post('/riwayat/cari', [HistoryController::class, 'search'])->middleware('throttle:6,1')->name('history.search');
Route::get('/riwayat/verifikasi', [HistoryController::class, 'verifyForm'])->name('history.verify');
Route::post('/riwayat/verifikasi', [HistoryController::class, 'verify'])->middleware('throttle:8,1')->name('history.verify.post');
Route::post('/riwayat/kirim-ulang', [HistoryController::class, 'resend'])->middleware('throttle:3,1')->name('history.resend');
Route::get('/riwayat/hasil', [HistoryController::class, 'result'])->name('history.result');
Route::post('/riwayat/keluar', [HistoryController::class, 'logout'])->name('history.logout');

// Webhook payment gateway (server ke server, diverifikasi signature)
Route::post('/payment/webhook/midtrans', [PaymentController::class, 'webhook'])->name('pay.webhook');

/*
|--------------------------------------------------------------------------
| 2. AUTENTIKASI (halaman login terpisah per role)
|--------------------------------------------------------------------------
*/
foreach (['admin', 'owner', 'stokis', 'pac'] as $r) {
    Route::get("/{$r}/login", [AuthController::class, 'show'])->defaults('role', $r)->name("{$r}.login");
    Route::post("/{$r}/login", [AuthController::class, 'login'])->defaults('role', $r)->middleware('throttle:6,1');
    Route::post("/{$r}/logout", [AuthController::class, 'logout'])->defaults('role', $r)->name("{$r}.logout");
}
Route::get('/pac/daftar', [AuthController::class, 'showPacRegister'])->name('pac.register');
Route::post('/pac/daftar', [AuthController::class, 'registerPac'])->middleware('throttle:8,1')->name('pac.register.post');
Route::get('/stokis/daftar', [AuthController::class, 'showStokisRegister'])->name('stokis.register');
Route::post('/stokis/daftar', [AuthController::class, 'registerStokis'])->middleware('throttle:8,1')->name('stokis.register.post');
Route::get('/api/dapil', [AuthController::class, 'dapil'])->middleware('throttle:60,1')->name('api.dapil');

/*
|--------------------------------------------------------------------------
| 3. PAC (pembeli borongan)
|--------------------------------------------------------------------------
*/
Route::middleware('role:pac')->prefix('pac')->name('pac.')->group(function () {
    Route::get('/', [Pac\PacController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [Pac\PacController::class, 'profile'])->name('profile');
    Route::put('/profil', [Pac\PacController::class, 'updateProfile'])->name('profile.update');
    Route::get('/transaksi', [Pac\PacController::class, 'orders'])->name('orders');
    Route::get('/transaksi/{order}', [Pac\PacController::class, 'show'])->name('orders.show');
    Route::get('/transaksi/{order}/invoice', [InvoiceController::class, 'staff'])->name('orders.invoice');
    Route::get('/transaksi/{order}/invoice/pdf', [InvoiceController::class, 'staffPdf'])->name('orders.invoice.pdf');

    Route::get('/checkout', [Pac\PacCheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout', [Pac\PacCheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

    Route::get('/dokumen-warga', [Pac\PacWargaController::class, 'index'])->name('warga');
    Route::get('/dokumen-warga/template', [Pac\PacWargaController::class, 'template'])->name('warga.template');
    Route::post('/dokumen-warga', [Pac\PacWargaController::class, 'upload'])->middleware('throttle:10,1')->name('warga.upload');
    Route::get('/dokumen-warga/{import}', [Pac\PacWargaController::class, 'preview'])->name('warga.preview');
    Route::get('/dokumen-warga/{import}/baris/{row}/ktp', [Pac\PacWargaController::class, 'rowKtp'])->name('warga.row.ktp');
    Route::post('/dokumen-warga/{import}/baris', [Pac\PacWargaController::class, 'addRow'])->name('warga.row.add');
    Route::put('/dokumen-warga/{import}/baris/{row}', [Pac\PacWargaController::class, 'updateRow'])->name('warga.row.update');
    Route::delete('/dokumen-warga/{import}/baris/{row}', [Pac\PacWargaController::class, 'deleteRow'])->name('warga.row.delete');
    Route::post('/dokumen-warga/{import}/konfirmasi', [Pac\PacWargaController::class, 'confirm'])->name('warga.confirm');
    Route::delete('/dokumen-warga/{import}', [Pac\PacWargaController::class, 'destroy'])->name('warga.destroy');
});

/*
|--------------------------------------------------------------------------
| 4. ADMIN DPC
|--------------------------------------------------------------------------
*/
Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/penjualan', [Admin\DashboardController::class, 'sales'])->name('api.sales');

    // Produk, kategori, promo, stok
    Route::get('/produk', [Admin\ProductController::class, 'index'])->name('products.index');
    Route::get('/produk/tambah', [Admin\ProductController::class, 'create'])->name('products.create');
    Route::post('/produk', [Admin\ProductController::class, 'store'])->name('products.store');
    Route::get('/produk/{product}', [Admin\ProductController::class, 'show'])->name('products.show');
    Route::get('/produk/{product}/edit', [Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::put('/produk/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/produk/{product}/toggle', [Admin\ProductController::class, 'toggle'])->name('products.toggle');
    Route::post('/produk/{product}/stok', [Admin\ProductController::class, 'adjustStock'])->name('products.stock');

    Route::get('/kategori', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/kategori', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/kategori/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/promo', [Admin\PromotionController::class, 'index'])->name('promos.index');
    Route::get('/promo/buat', [Admin\PromotionController::class, 'create'])->name('promos.create');
    Route::post('/promo', [Admin\PromotionController::class, 'store'])->name('promos.store');
    Route::get('/promo/{promotion}/edit', [Admin\PromotionController::class, 'edit'])->name('promos.edit');
    Route::put('/promo/{promotion}', [Admin\PromotionController::class, 'update'])->name('promos.update');
    Route::delete('/promo/{promotion}', [Admin\PromotionController::class, 'destroy'])->name('promos.destroy');

    Route::get('/stok', [Admin\StockController::class, 'index'])->name('stock');

    // POS kasir
    Route::get('/pos', [Admin\PosController::class, 'index'])->name('pos');
    Route::post('/pos/checkout', [Admin\PosController::class, 'checkout'])->name('pos.checkout');
    Route::get('/pos/orders/{order}/status', [Admin\PosController::class, 'status'])->name('pos.status');
    Route::post('/pos/orders/{order}/cancel', [Admin\PosController::class, 'cancel'])->name('pos.cancel');
    Route::post('/pos/orders/{order}/simulate', [Admin\PosController::class, 'simulate'])->name('pos.simulate');
    Route::get('/pos/struk/{order}', [Admin\PosController::class, 'receipt'])->name('pos.receipt');

    // Program (event partai di daerah) + kasir khusus program (terpisah dari POS biasa)
    Route::get('/program', [Admin\ProgramController::class, 'index'])->name('programs.index');
    Route::get('/program/buat', [Admin\ProgramController::class, 'create'])->name('programs.create');
    Route::post('/program', [Admin\ProgramController::class, 'store'])->name('programs.store');
    Route::get('/program/{program}', [Admin\ProgramController::class, 'show'])->name('programs.show');
    Route::get('/program/{program}/edit', [Admin\ProgramController::class, 'edit'])->name('programs.edit');
    Route::put('/program/{program}', [Admin\ProgramController::class, 'update'])->name('programs.update');
    Route::post('/program/{program}/status', [Admin\ProgramController::class, 'setStatus'])->name('programs.status');
    Route::delete('/program/{program}', [Admin\ProgramController::class, 'destroy'])->name('programs.destroy');
    Route::get('/program/{program}/kasir', [Admin\ProgramPosController::class, 'index'])->name('programs.pos');
    Route::post('/program/{program}/kasir/checkout', [Admin\ProgramPosController::class, 'checkout'])->name('programs.pos.checkout');
    Route::post('/program/{program}/kasir/orders/{order}/verify', [Admin\ProgramPosController::class, 'verify'])->name('programs.pos.verify');
    Route::get('/program/{program}/kasir/orders/{order}/status', [Admin\ProgramPosController::class, 'status'])->name('programs.pos.status');
    Route::post('/program/{program}/kasir/orders/{order}/cancel', [Admin\ProgramPosController::class, 'cancel'])->name('programs.pos.cancel');
    Route::post('/program/{program}/kasir/orders/{order}/simulate', [Admin\ProgramPosController::class, 'simulate'])->name('programs.pos.simulate');
    Route::get('/program/{program}/barang', [Admin\ProgramItemController::class, 'index'])->name('programs.items');
    Route::post('/program/{program}/barang', [Admin\ProgramItemController::class, 'store'])->name('programs.items.store');
    Route::put('/program/{program}/barang/{item}', [Admin\ProgramItemController::class, 'update'])->name('programs.items.update');
    Route::delete('/program/{program}/barang/{item}', [Admin\ProgramItemController::class, 'destroy'])->name('programs.items.destroy');
    Route::get('/program/{program}/kasir/barang', [Admin\ProgramItemController::class, 'data'])->name('programs.pos.items');
    Route::get('/program/{program}/kasir/promo', [Admin\ProgramPromoController::class, 'data'])->name('programs.pos.promos');
    Route::post('/program/{program}/promo', [Admin\ProgramPromoController::class, 'store'])->name('programs.promos.store');
    Route::put('/program/{program}/promo/{promo}', [Admin\ProgramPromoController::class, 'update'])->name('programs.promos.update');
    Route::post('/program/{program}/promo/{promo}/toggle', [Admin\ProgramPromoController::class, 'toggle'])->name('programs.promos.toggle');
    Route::delete('/program/{program}/promo/{promo}', [Admin\ProgramPromoController::class, 'destroy'])->name('programs.promos.destroy');
    Route::post('/program/{program}/transaksi/{order}/batal', [Admin\ProgramController::class, 'cancelOrder'])->name('programs.orders.cancel');
    Route::get('/program/{program}/kasir/struk/{order}', [Admin\ProgramPosController::class, 'receipt'])->name('programs.pos.receipt');

    // Transaksi
    Route::get('/transaksi', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/transaksi/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('/transaksi/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/transaksi/{order}/cek-pembayaran', [Admin\OrderController::class, 'checkPayment'])->name('orders.check');
    Route::post('/transaksi/{order}/setujui-pembayaran', [Admin\OrderController::class, 'approvePayment'])->name('orders.approve_payment');
    Route::post('/transaksi/{order}/tolak-pembayaran', [Admin\OrderController::class, 'rejectPayment'])->name('orders.reject_payment');
    Route::post('/transaksi/{order}/batal', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/transaksi/{order}/invoice', [InvoiceController::class, 'staff'])->name('orders.invoice');
    Route::get('/transaksi/{order}/invoice/pdf', [InvoiceController::class, 'staffPdf'])->name('orders.invoice.pdf');

    // Pelanggan, PAC, warga
    Route::get('/pelanggan', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::post('/pelanggan/{customer}/cabut-consent', [Admin\CustomerController::class, 'revokeConsent'])->name('customers.revoke');
    Route::get('/pac', [Admin\PacController::class, 'index'])->name('pacs.index');
    Route::get('/pac/{user}', [Admin\PacController::class, 'show'])->name('pacs.show');
    Route::post('/pac/{user}/toggle', [Admin\PacController::class, 'toggle'])->name('pacs.toggle');
    Route::get('/data-warga', [Admin\WargaController::class, 'index'])->name('warga');
    Route::post('/data-warga', [Admin\WargaController::class, 'store'])->name('warga.store');
    Route::get('/data-warga/excel', [Admin\WargaController::class, 'exportExcel'])->name('warga.excel');
    Route::get('/data-warga/pdf', [Admin\WargaController::class, 'exportPdf'])->name('warga.pdf');
    Route::get('/data-warga/{warga}/ktp', [Admin\WargaController::class, 'ktp'])->name('warga.ktp');
    Route::post('/data-warga/{warga}/validasi-ktp', [Admin\WargaController::class, 'verifyKtp'])->name('warga.ktp.verify');
    Route::get('/data-warga/{import}/berkas', [Admin\WargaController::class, 'file'])->name('warga.file');

    // Borongan & stokis (pengiriman barang DPC -> Stokis tanpa pembayaran, terbit invoice)
    Route::get('/borongan', [Admin\BoronganController::class, 'index'])->name('borongan.index');
    Route::get('/borongan/{order}', [Admin\BoronganController::class, 'show'])->name('borongan.show');
    Route::post('/borongan/{order}/kirim', [Admin\BoronganController::class, 'send'])->name('borongan.send');
    Route::post('/borongan/distribusi/{distribution}/batal', [Admin\BoronganController::class, 'cancel'])->name('borongan.cancel');
    Route::get('/stokis/dokumen/{wtx}', [WarehouseDocController::class, 'show'])->name('gudang.doc');
    Route::get('/stokis/dokumen/{wtx}/pdf', [WarehouseDocController::class, 'pdf'])->name('gudang.doc.pdf');
    Route::get('/stokis/kirim', [Admin\StokisController::class, 'shipForm'])->name('stokis.ship');
    Route::post('/stokis/kirim', [Admin\StokisController::class, 'shipStore'])->name('stokis.ship.store');
    Route::get('/stokis/kirim/{transaction}/invoice', [Admin\StokisController::class, 'invoice'])->name('stokis.invoice');
    Route::get('/stokis', [Admin\StokisController::class, 'index'])->name('stokis.index');
    Route::get('/stokis/{user}', [Admin\StokisController::class, 'show'])->name('stokis.show');
    Route::post('/stokis/{user}/verifikasi', [Admin\StokisController::class, 'verify'])->name('stokis.verify');

    // WhatsApp
    Route::get('/whatsapp', [Admin\WhatsappController::class, 'index'])->name('whatsapp.index');
    Route::post('/whatsapp/pratinjau', [Admin\WhatsappController::class, 'preview'])->name('whatsapp.preview');
    Route::post('/whatsapp/kirim', [Admin\WhatsappController::class, 'send'])->name('whatsapp.send');
    Route::get('/whatsapp/{message}', [Admin\WhatsappController::class, 'show'])->name('whatsapp.show');

    // Laporan & pengaturan
    Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('reports');
    Route::get('/laporan/cetak', [Admin\ReportController::class, 'print'])->name('reports.print');
    Route::get('/laporan/pdf', [Admin\ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/laporan/excel', [Admin\ReportController::class, 'excel'])->name('reports.excel');
    Route::get('/pengaturan', [Admin\SettingsController::class, 'index'])->name('settings');
    Route::post('/pengaturan/kecamatan', [Admin\SettingsController::class, 'storeDistrict'])->name('settings.district.store');
    Route::put('/pengaturan/kecamatan/{district}', [Admin\SettingsController::class, 'updateDistrict'])->name('settings.district.update');
    Route::post('/pengaturan/dapil', [Admin\SettingsController::class, 'storeDapil'])->name('settings.dapil.store');

    Route::get('/bukti/{proof}', [FileController::class, 'proof'])->name('proof');
    Route::get('/bukti-pembayaran/{payment}', [FileController::class, 'paymentProof'])->name('payment.proof');


    Route::get('/whatsapp', [Admin\WhatsappController::class, 'index'])->name('whatsapp.index');
    Route::post('/whatsapp/kontak', [Admin\WhatsappController::class, 'storeContact'])->name('whatsapp.contact.store');
    Route::post('/whatsapp/pratinjau', [Admin\WhatsappController::class, 'preview'])->name('whatsapp.preview');
    Route::post('/whatsapp/kirim', [Admin\WhatsappController::class, 'send'])->name('whatsapp.send');
    Route::get('/whatsapp/{message}', [Admin\WhatsappController::class, 'show'])->name('whatsapp.show');
});

/*
|--------------------------------------------------------------------------
| 5. STOKIS / GUDANG (pengiriman stokis -> DPC ditiadakan)
|--------------------------------------------------------------------------
*/
Route::middleware('role:stokis')->prefix('stokis')->name('stokis.')->group(function () {
    Route::get('/', [Stokis\StokisController::class, 'dashboard'])->name('dashboard');
    Route::get('/pesanan', [Stokis\StokisController::class, 'orders'])->name('orders');
    Route::get('/pesanan/{distribution}', [Stokis\StokisController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{distribution}/lanjut', [Stokis\StokisController::class, 'advance'])->name('orders.advance');
    Route::get('/pesanan/{order}/invoice', [InvoiceController::class, 'staff'])->name('orders.invoice');
    Route::get('/pesanan/{order}/invoice/pdf', [InvoiceController::class, 'staffPdf'])->name('orders.invoice.pdf');
    Route::get('/riwayat', [Stokis\StokisController::class, 'history'])->name('history');

    // Kasir Gudang: barang masuk / keluar ke PAC -> Invoice Stokis
    Route::get('/gudang', [Stokis\WarehouseController::class, 'kasir'])->name('gudang');
    Route::post('/gudang', [Stokis\WarehouseController::class, 'store'])->middleware('throttle:60,1')->name('gudang.store');
    Route::get('/gudang/riwayat', [Stokis\WarehouseController::class, 'history'])->name('gudang.history');
    Route::get('/gudang/dokumen/{wtx}', [WarehouseDocController::class, 'show'])->name('gudang.doc');
    Route::get('/gudang/dokumen/{wtx}/pdf', [WarehouseDocController::class, 'pdf'])->name('gudang.doc.pdf');

    Route::get('/stok', [Stokis\StokisStockController::class, 'index'])->name('stock');
    Route::post('/stok/{product}', [Stokis\StokisStockController::class, 'adjust'])->name('stock.adjust');
    Route::post('/stok/produk', [Stokis\StokisStockController::class, 'storeProduct'])->name('stock.products.store');
    Route::put('/stok/produk/{product}', [Stokis\StokisStockController::class, 'updateProduct'])->name('stock.products.update');
    Route::delete('/stok/produk/{product}', [Stokis\StokisStockController::class, 'destroyProduct'])->name('stock.products.destroy');

    Route::get('/profil', [Stokis\StokisController::class, 'profile'])->name('profile');
    Route::put('/profil', [Stokis\StokisController::class, 'updateProfile'])->name('profile.update');
    Route::get('/bukti/{proof}', [FileController::class, 'proof'])->name('proof');
});

/*
|--------------------------------------------------------------------------
| 6. OWNER (read-only: monitoring & laporan)
|--------------------------------------------------------------------------
*/
Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
    Route::get('/', [OwnerController::class, 'dashboard'])->name('dashboard');
    Route::get('/api/penjualan', [OwnerController::class, 'sales'])->name('api.sales');
    Route::get('/ranking-pac', [OwnerController::class, 'ranking'])->name('ranking');
    Route::get('/performa', [OwnerController::class, 'performance'])->name('performance');
    Route::get('/program', [Owner\ProgramController::class, 'index'])->name('programs.index');
    Route::get('/program/{program}', [Owner\ProgramController::class, 'show'])->name('programs.show');
    Route::get('/transaksi', [OwnerController::class, 'transactions'])->name('transactions');
    Route::get('/transaksi/{order}/invoice', [InvoiceController::class, 'staff'])->name('orders.invoice');
    Route::get('/transaksi/{order}/invoice/pdf', [InvoiceController::class, 'staffPdf'])->name('orders.invoice.pdf');
    Route::get('/laporan', [OwnerController::class, 'index'])->name('reports');
    Route::get('/laporan/cetak', [OwnerController::class, 'print'])->name('reports.print');
    Route::get('/laporan/pdf', [OwnerController::class, 'pdf'])->name('reports.pdf');
    Route::get('/laporan/excel', [OwnerController::class, 'excel'])->name('reports.excel');
    Route::get('/aktivitas', [OwnerController::class, 'activity'])->name('activity');
    Route::get('/bukti/{proof}', [FileController::class, 'proof'])->name('proof');
    Route::get('/bukti-pembayaran/{payment}', [FileController::class, 'paymentProof'])->name('payment.proof');
    Route::get('/data-warga', [OwnerController::class, 'warga'])->name('warga');
    Route::get('/data-warga/excel', [OwnerController::class, 'wargaExcel'])->name('warga.excel');
    Route::get('/data-warga/pdf', [OwnerController::class, 'wargaPdf'])->name('warga.pdf');
    Route::get('/data-warga/{warga}/ktp', [OwnerController::class, 'wargaKtp'])->name('warga.ktp');

    Route::get('/whatsapp', [Admin\WhatsappController::class, 'index'])->name('whatsapp.index');
    Route::post('/whatsapp/kontak', [Admin\WhatsappController::class, 'storeContact'])->name('whatsapp.contact.store');
    Route::post('/whatsapp/pratinjau', [Admin\WhatsappController::class, 'preview'])->name('whatsapp.preview');
    Route::post('/whatsapp/kirim', [Admin\WhatsappController::class, 'send'])->name('whatsapp.send');
    Route::get('/whatsapp/{message}', [Admin\WhatsappController::class, 'show'])->name('whatsapp.show');
});