<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Provider;
use App\Http\Controllers\System;
use App\Http\Controllers\ServiceReportController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

Route::middleware(SecurityHeaders::class)->group(function () {
    /* ---- Sisi publik / customer (tanpa akun) ---- */
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/jadi-penyedia', [HomeController::class, 'becomeProvider'])->name('providers.join');
    Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog');

    Route::get('/jasa/{slug}', [CatalogController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('services.show');
    Route::get('/jasa/{slug}/pesan', [OrderController::class, 'create'])->where('slug', '[a-z0-9\-]+')->name('orders.create');
    Route::post('/jasa/{slug}/pesan', [OrderController::class, 'store'])->where('slug', '[a-z0-9\-]+')->middleware('throttle:order')->name('orders.store');
    Route::post('/jasa/{slug}/lapor', [ServiceReportController::class, 'store'])->where('slug', '[a-z0-9\-]+')->middleware('throttle:report')->name('services.report');

    Route::get('/lacak', [TrackingController::class, 'form'])->name('track');
    Route::post('/lacak', [TrackingController::class, 'lookup'])->middleware('throttle:track')->name('track.lookup');
    Route::middleware('throttle:track')->where(['code' => '[A-Za-z0-9\-]{1,30}'])->group(function () {
        Route::get('/pesanan/{code}', [TrackingController::class, 'show'])->name('orders.show');
        Route::post('/pesanan/{code}/transfer', [TrackingController::class, 'claim'])->name('orders.claim');
        Route::post('/pesanan/{code}/ulasan', [TrackingController::class, 'review'])->name('orders.review');
        Route::post('/pesanan/{code}/komplain', [TrackingController::class, 'complain'])->name('orders.complain');
    });

    if (app()->environment('local')) {
        Route::view('/design', 'design');
    }

    /* ---- Tiga pintu masuk terpisah (hanya untuk tamu) ---- */
    Route::middleware('guest')->group(function () {
        Route::get('/masuk', [LoginController::class, 'create'])->defaults('portal', 'customer')->name('login');
        Route::post('/masuk', [LoginController::class, 'store'])->defaults('portal', 'customer')->middleware('throttle:auth-ip')->name('login.store');

        Route::get('/provider/masuk', [LoginController::class, 'create'])->defaults('portal', 'provider')->name('provider.login');
        Route::post('/provider/masuk', [LoginController::class, 'store'])->defaults('portal', 'provider')->middleware('throttle:auth-ip')->name('provider.login.store');

        Route::get('/admin/masuk', [LoginController::class, 'create'])->defaults('portal', 'admin')->name('admin.login');
        Route::post('/admin/masuk', [LoginController::class, 'store'])->defaults('portal', 'admin')->middleware('throttle:auth-ip')->name('admin.login.store');

        Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
        Route::post('/daftar', [RegisterController::class, 'store'])->middleware('throttle:register')->name('register.store');

        Route::get('/lupa-password', [PasswordResetController::class, 'request'])->name('password.request');
        Route::post('/lupa-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:password-reset')->name('password.email');
        Route::get('/atur-ulang-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
        Route::post('/atur-ulang-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset')->name('password.update');
    });

    /* ---- Sesi dan verifikasi email ---- */
    Route::middleware('auth')->group(function () {
        Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/email/verifikasi', [EmailVerificationController::class, 'notice'])->name('verification.notice');
        Route::get('/email/verifikasi/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
        Route::post('/email/kirim-ulang', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('verification.send');
    });

    /* ---- Area per role. Pemeriksaan role dilakukan di server (EnsureRole). ---- */
    Route::middleware(['auth', EnsureRole::class.':customer,provider,admin,superadmin', NoIndex::class])->group(function () {
        Route::get('/pengaturan-akun', [AccountSettingsController::class, 'edit'])->name('account.settings');
        Route::put('/pengaturan-akun/profil', [AccountSettingsController::class, 'updateProfile'])->middleware('throttle:20,1')->name('account.settings.profile');
        Route::put('/pengaturan-akun/password', [AccountSettingsController::class, 'updatePassword'])->middleware('throttle:10,1')->name('account.settings.password');
    });

    Route::middleware(['auth', EnsureRole::class.':customer', 'verified'])->group(function () {
        Route::get('/akun', [AccountController::class, 'index'])->name('customer.home');
    });

    Route::get('/media/{media}', [MediaController::class, 'show'])->whereNumber('media')->name('media.show');

    Route::middleware(['auth', EnsureRole::class.':provider'])->prefix('provider')->name('provider.')->group(function () {
        Route::get('/', Provider\DashboardController::class)->name('dashboard');

        Route::get('/profil', [Provider\ProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [Provider\ProfileController::class, 'update'])->middleware('throttle:20,1')->name('profile.update');

        Route::get('/jasa', [Provider\ServiceController::class, 'index'])->name('services.index');
        Route::get('/jasa/buat', [Provider\ServiceController::class, 'create'])->name('services.create');
        Route::post('/jasa', [Provider\ServiceController::class, 'store'])->name('services.store');
        Route::get('/jasa/{id}/ubah', [Provider\ServiceController::class, 'edit'])->whereNumber('id')->name('services.edit');
        Route::put('/jasa/{id}', [Provider\ServiceController::class, 'update'])->whereNumber('id')->name('services.update');
        Route::post('/jasa/{id}/aktif', [Provider\ServiceController::class, 'toggle'])->whereNumber('id')->name('services.toggle');
        Route::post('/jasa/{id}/ajukan-ulang', [Provider\ServiceController::class, 'resubmit'])->whereNumber('id')->name('services.resubmit');
        Route::post('/jasa/{id}/arsip', [Provider\ServiceController::class, 'archive'])->whereNumber('id')->name('services.archive');

        Route::get('/pesanan', [Provider\OrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{code}', [Provider\OrderController::class, 'show'])->where('code', '[A-Za-z0-9\-]{1,30}')->name('orders.show');
        Route::post('/pesanan/{code}/status', [Provider\OrderController::class, 'transition'])->where('code', '[A-Za-z0-9\-]{1,30}')->name('orders.transition');

        Route::get('/pendapatan', Provider\EarningsController::class)->name('earnings');

        Route::get('/portofolio', [Provider\PortfolioController::class, 'index'])->name('portfolio');
        Route::post('/portofolio', [Provider\PortfolioController::class, 'store'])->middleware('throttle:20,1')->name('portfolio.store');
        Route::post('/portofolio/{id}/arsip', [Provider\PortfolioController::class, 'archive'])->whereNumber('id')->name('portfolio.archive');
        Route::post('/portofolio/{id}/urutan', [Provider\PortfolioController::class, 'move'])->whereNumber('id')->name('portfolio.move');
    });

    /* ---- Admin: operasi bisnis marketplace ---- */
    Route::middleware(['auth', EnsureRole::class.':admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/provider', [Admin\ProviderController::class, 'index'])->name('providers');
        Route::post('/provider', [Admin\ProviderController::class, 'store'])->name('providers.store');
        Route::post('/provider/{id}/setujui', [Admin\ProviderController::class, 'approve'])->whereNumber('id')->name('providers.approve');
        Route::post('/provider/{id}/tolak', [Admin\ProviderController::class, 'reject'])->whereNumber('id')->name('providers.reject');
        Route::post('/provider/{id}/aktif', [Admin\ProviderController::class, 'toggle'])->whereNumber('id')->name('providers.toggle');

        Route::get('/jasa', [Admin\ServiceController::class, 'index'])->name('services');
        Route::post('/jasa/{id}/setujui', [Admin\ServiceController::class, 'approve'])->whereNumber('id')->name('services.approve');
        Route::post('/jasa/{id}/perbaikan', [Admin\ServiceController::class, 'revision'])->whereNumber('id')->name('services.revision');
        Route::post('/jasa/{id}/tolak', [Admin\ServiceController::class, 'reject'])->whereNumber('id')->name('services.reject');
        Route::post('/jasa/{id}/nonaktifkan', [Admin\ServiceController::class, 'deactivate'])->whereNumber('id')->name('services.deactivate');
        Route::post('/jasa/{id}/aktifkan', [Admin\ServiceController::class, 'reactivate'])->whereNumber('id')->name('services.reactivate');

        Route::get('/kategori', [Admin\CategoryController::class, 'index'])->name('categories');
        Route::post('/kategori', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::put('/kategori/{id}', [Admin\CategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
        Route::post('/kategori/{id}/aktif', [Admin\CategoryController::class, 'toggle'])->whereNumber('id')->name('categories.toggle');

        Route::get('/laporan-layanan', [Admin\ServiceReportController::class, 'index'])->name('reports');
        Route::post('/laporan-layanan/{id}', [Admin\ServiceReportController::class, 'handle'])->whereNumber('id')->name('reports.handle');

        Route::get('/pesanan', [Admin\OrderController::class, 'index'])->name('orders');
        Route::get('/pesanan/{code}', [Admin\OrderController::class, 'show'])->where('code', '[A-Za-z0-9\-]{1,30}')->name('orders.show');
        Route::post('/pesanan/{code}/batal', [Admin\OrderController::class, 'cancel'])->where('code', '[A-Za-z0-9\-]{1,30}')->name('orders.cancel');

        Route::get('/pembayaran', [Admin\PaymentController::class, 'index'])->name('payments');
        Route::post('/pembayaran/{code}/verifikasi', [Admin\PaymentController::class, 'verify'])->where('code', '[A-Za-z0-9\-]{1,30}')->name('payments.verify');
        Route::post('/pembayaran/{code}/gagal', [Admin\PaymentController::class, 'fail'])->where('code', '[A-Za-z0-9\-]{1,30}')->name('payments.fail');

        Route::get('/komisi', Admin\CommissionController::class)->name('commissions');
        Route::get('/komplain', [Admin\ComplaintController::class, 'index'])->name('complaints');
        Route::post('/komplain/{id}', [Admin\ComplaintController::class, 'handle'])->whereNumber('id')->name('complaints.handle');
        Route::get('/laporan', Admin\AnalyticsController::class)->name('analytics');

        Route::get('/landing', [Admin\LandingController::class, 'edit'])->name('landing');
        Route::put('/landing', [Admin\LandingController::class, 'update'])->name('landing.update');

        Route::get('/akun', [Admin\UserController::class, 'index'])->name('users');
        Route::post('/akun/{id}/aktif', [Admin\UserController::class, 'toggle'])->whereNumber('id')->name('users.toggle');
    });

    /* ---- Superadmin: sistem, role, konfigurasi, monitoring ---- */
    Route::middleware(['auth', EnsureRole::class.':superadmin'])->prefix('sistem')->name('system.')->group(function () {
        Route::get('/', System\OverviewController::class)->name('overview');
        Route::get('/pengguna', [System\UserController::class, 'index'])->name('users');
        Route::post('/pengguna/{id}/role', [System\UserController::class, 'role'])->whereNumber('id')->name('users.role');
        Route::post('/pengguna/{id}/aktif', [System\UserController::class, 'toggle'])->whereNumber('id')->name('users.toggle');
        Route::get('/konfigurasi', [System\ConfigController::class, 'edit'])->name('config');
        Route::put('/konfigurasi', [System\ConfigController::class, 'update'])->name('config.update');
    });

    /* ---- Audit log: hanya-baca untuk Admin dan Superadmin ---- */
    Route::middleware(['auth', EnsureRole::class.':admin,superadmin'])->get('/audit-log', \App\Http\Controllers\AuditController::class)->name('audit');
});
