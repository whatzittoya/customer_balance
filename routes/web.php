<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CustomerApp;
use App\Http\Controllers\MemberLinkController;
use App\Http\Controllers\Staff;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

/* ------------------------------------------------------------------ Super admin
 * Registered before the /{slug} catch-all so its paths always win.
 */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::match(['get', 'post'], 'setup', [Admin\AuthController::class, 'setup'])->name('setup');
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('logout', [Admin\AuthController::class, 'logout'])->name('logout');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', [Admin\ClientController::class, 'index'])->name('clients');
        Route::get('clients/new', [Admin\ClientController::class, 'create'])->name('clients.create');
        Route::post('clients', [Admin\ClientController::class, 'store'])->name('clients.store');
        Route::get('clients/{store}/edit', [Admin\ClientController::class, 'edit'])->whereNumber('store')->name('clients.edit');
        Route::post('clients/{store}', [Admin\ClientController::class, 'update'])->whereNumber('store')->name('clients.update');
        Route::post('clients/{store}/active', [Admin\ClientController::class, 'setActive'])->whereNumber('store')->name('clients.active');
        Route::post('clients/{store}/delete', [Admin\ClientController::class, 'destroy'])->whereNumber('store')->name('clients.destroy');
        Route::get('clients/{store}/sync', [Admin\ClientController::class, 'sync'])->whereNumber('store')->name('clients.sync');
        Route::get('clients/{store}/sync-app.zip', [Admin\ClientController::class, 'syncAgent'])->whereNumber('store')->name('clients.sync.zip');
        Route::post('clients/{store}/sync-key', [Admin\ClientController::class, 'rotateSyncKey'])->whereNumber('store')->name('clients.sync.key');

        Route::get('clients/{store}/employees', [Admin\EmployeeController::class, 'index'])->whereNumber('store')->name('employees');
        Route::get('clients/{store}/employees/new', [Admin\EmployeeController::class, 'create'])->whereNumber('store')->name('employees.create');
        Route::post('clients/{store}/employees', [Admin\EmployeeController::class, 'store'])->whereNumber('store')->name('employees.store');
        Route::get('clients/{store}/employees/{employee}/edit', [Admin\EmployeeController::class, 'edit'])->whereNumber(['store', 'employee'])->name('employees.edit');
        Route::post('clients/{store}/employees/{employee}', [Admin\EmployeeController::class, 'update'])->whereNumber(['store', 'employee'])->name('employees.update');
        Route::post('clients/{store}/employees/{employee}/access', [Admin\EmployeeController::class, 'access'])->whereNumber(['store', 'employee'])->name('employees.access');
        Route::post('clients/{store}/employees/{employee}/pin', [Admin\EmployeeController::class, 'resetPin'])->whereNumber(['store', 'employee'])->name('employees.pin');
    });
});

/* ------------------------------------------------------------------ A store: /{slug}/... */
Route::prefix('{slug}')->where(['slug' => '[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?'])->middleware('store')->group(function () {

    // Member QR codes (printed cards and the app). Same URL as the original app.
    Route::get('c/{token}', MemberLinkController::class)->where('token', '[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+')->name('member.link');

    /* ---------- Staff */
    Route::get('login', [Staff\AuthController::class, 'show'])->name('staff.login');
    Route::post('login', [Staff\AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('logout', [Staff\AuthController::class, 'logout'])->name('staff.logout');

    Route::middleware('staff')->group(function () {
        Route::redirect('/', 'customers', 302);
        Route::get('customers', [Staff\CustomerController::class, 'index'])->name('staff.customers');
        Route::get('customers/{customer}', [Staff\CustomerController::class, 'show'])->whereNumber('customer')->name('staff.customer');
        Route::get('customers/{customer}/qr.png', [Staff\CustomerController::class, 'qrPng'])->whereNumber('customer')->name('staff.customer.qr')->middleware('nohistory');
        Route::post('customers/{customer}/email', [Staff\CustomerController::class, 'saveEmail'])->whereNumber('customer')->name('staff.customer.email');
        Route::get('app-qr.png', [Staff\CustomerController::class, 'appQr'])->name('staff.app.qr')->middleware('nohistory');
        Route::get('qr', [Staff\QrController::class, 'index'])->name('staff.qr');
        Route::post('qr/zip', [Staff\QrController::class, 'zip'])->name('staff.qr.zip');

        // Voucher QR codes from the customer app open here on a staff phone.
        Route::get('redeem/{token}', [Staff\RedeemController::class, 'show'])->where('token', '[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+')->name('staff.redeem.show');
        Route::post('redeem', [Staff\RedeemController::class, 'redeem'])->name('staff.redeem');

        // Phone preview of the customer app (Appearance page iframe).
        Route::get('app/preview', [CustomerApp\PageController::class, 'preview'])->name('app.preview')->middleware('nohistory');
    });

    Route::middleware('staff:admin')->group(function () {
        Route::post('customers/{customer}/message', [Staff\CustomerController::class, 'message'])->whereNumber('customer')->name('staff.customer.message');

        Route::get('vouchers', [Staff\VoucherController::class, 'index'])->name('staff.vouchers');
        Route::get('vouchers/new', [Staff\VoucherController::class, 'create'])->name('staff.vouchers.create');
        Route::post('vouchers', [Staff\VoucherController::class, 'store'])->name('staff.vouchers.store');
        Route::get('vouchers/{voucher}/edit', [Staff\VoucherController::class, 'edit'])->whereNumber('voucher')->name('staff.vouchers.edit');
        Route::post('vouchers/{voucher}', [Staff\VoucherController::class, 'update'])->whereNumber('voucher')->name('staff.vouchers.update');
        Route::post('vouchers/{voucher}/delete', [Staff\VoucherController::class, 'destroy'])->whereNumber('voucher')->name('staff.vouchers.destroy');

        Route::get('appearance', [Staff\AppearanceController::class, 'show'])->name('staff.appearance');
        Route::post('appearance', [Staff\AppearanceController::class, 'update'])->name('staff.appearance.update');
        Route::post('appearance/icon', [Staff\AppearanceController::class, 'uploadIcon'])->name('staff.icon.store');
        Route::post('appearance/icon/delete', [Staff\AppearanceController::class, 'removeIcon'])->name('staff.icon.destroy');
        Route::post('appearance/banners', [Staff\AppearanceController::class, 'addBanner'])->name('staff.banners.store');
        Route::post('appearance/banners/{banner}', [Staff\AppearanceController::class, 'updateBanner'])->whereNumber('banner')->name('staff.banners.update');
        Route::post('appearance/banners/{banner}/delete', [Staff\AppearanceController::class, 'deleteBanner'])->whereNumber('banner')->name('staff.banners.destroy');

        Route::get('tiers', [Staff\TierController::class, 'index'])->name('staff.tiers');
        Route::post('tiers', [Staff\TierController::class, 'store'])->name('staff.tiers.store');
        Route::post('tiers/{tier}', [Staff\TierController::class, 'update'])->whereNumber('tier')->name('staff.tiers.update');
        Route::post('tiers/{tier}/delete', [Staff\TierController::class, 'destroy'])->whereNumber('tier')->name('staff.tiers.destroy');

        Route::get('announcements', [Staff\AnnouncementController::class, 'index'])->name('staff.announcements');
        Route::post('announcements', [Staff\AnnouncementController::class, 'store'])->name('staff.announcements.store');
        Route::post('announcements/{announcement}/delete', [Staff\AnnouncementController::class, 'destroy'])->whereNumber('announcement')->name('staff.announcements.destroy');
    });

    /* ---------- Customer app (PWA) */
    Route::prefix('app')->name('app.')->group(function () {
        Route::get('manifest.webmanifest', [CustomerApp\PwaController::class, 'manifest'])->name('manifest')->middleware('nohistory');
        Route::get('sw.js', [CustomerApp\PwaController::class, 'serviceWorker'])->name('sw')->middleware('nohistory');
        Route::get('icon-{size}.png', [CustomerApp\PwaController::class, 'icon'])->whereNumber('size')->name('icon')->middleware('nohistory');
        Route::get('offline', [CustomerApp\PwaController::class, 'offline'])->name('offline')->middleware('nohistory');

        Route::get('login', [CustomerApp\AuthController::class, 'show'])->name('login');
        Route::post('login', [CustomerApp\AuthController::class, 'send'])->middleware('throttle:20,10');
        Route::get('verify', [CustomerApp\AuthController::class, 'showVerify'])->name('verify');
        Route::post('verify', [CustomerApp\AuthController::class, 'verify'])->middleware('throttle:30,10');
        Route::post('verify/resend', [CustomerApp\AuthController::class, 'resend'])->middleware('throttle:10,10')->name('resend');
        Route::get('login/restart', [CustomerApp\AuthController::class, 'restart'])->name('restart');
        Route::post('logout', [CustomerApp\AuthController::class, 'logout'])->name('logout');

        Route::middleware('customer')->group(function () {
            Route::get('/', [CustomerApp\PageController::class, 'home'])->name('home');
            Route::get('qr.png', [CustomerApp\PageController::class, 'memberQr'])->name('qr')->middleware('nohistory');
            Route::get('vouchers', [CustomerApp\PageController::class, 'vouchers'])->name('vouchers');
            Route::get('vouchers/{voucher}', [CustomerApp\PageController::class, 'voucher'])->whereNumber('voucher')->name('voucher');
            Route::get('vouchers/{voucher}/qr.png', [CustomerApp\PageController::class, 'voucherQr'])->whereNumber('voucher')->name('voucher.qr')->middleware('nohistory');
            Route::get('notifications', [CustomerApp\PageController::class, 'notifications'])->name('notifications');
            Route::get('history', [CustomerApp\PageController::class, 'history'])->name('history');
            Route::get('tiers', [CustomerApp\PageController::class, 'tiers'])->name('tiers');
            Route::get('profile', [CustomerApp\PageController::class, 'profile'])->name('profile');
        });
    });
});
