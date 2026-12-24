<?php

// Enquiry-only wholesale listings. Loaded before web.php so /{slug} does not swallow them.

use App\Http\Controllers\Admin\AdminWholesaleListingController;
use App\Http\Controllers\Seller\WholesaleListingController as SellerWholesaleListingController;
use App\Http\Controllers\WholesaleListingController;

Route::controller(WholesaleListingController::class)->group(function () {
    Route::get('/wholesale', 'index')->name('wholesale.index');
    // Signs the buyer in first, then brings them back to the product.
    Route::get('/wholesale/{slug}/enquire', 'enquire')->middleware(['user', 'unbanned'])->name('wholesale.enquire');
    Route::post('/wholesale/{slug}/contact', 'contact')->middleware(['auth', 'unbanned', 'throttle:5,1'])->name('wholesale.contact');
    Route::get('/wholesale/{slug}', 'show')->name('wholesale.show');

    // PayHere (/payhere* is already CSRF exempt)
    Route::post('/payhere/wholesale/notify', 'payhereNotify')->name('payhere.wholesale.notify');
    Route::any('/payhere/wholesale/return', 'payhereReturn')->name('payhere.wholesale.return');
    Route::any('/payhere/wholesale/cancel', 'payhereCancel')->name('payhere.wholesale.cancel');
});

Route::group(['prefix' => 'seller', 'as' => 'seller.wholesale.', 'middleware' => ['seller', 'verified', 'user', 'unbanned', 'prevent-back-history']], function () {
    Route::controller(SellerWholesaleListingController::class)->group(function () {
        Route::get('/wholesale-listings', 'index')->name('index');
        Route::post('/wholesale-listings/{id}/buy', 'buy')->name('buy');
        Route::post('/wholesale-listings/payments/{id}/pay', 'pay')->name('pay');
        Route::get('/wholesale-listings/create', 'create')->name('create');
        Route::post('/wholesale-listings', 'store')->name('store');
        Route::get('/wholesale-listings/{id}/edit', 'edit')->name('edit');
        Route::post('/wholesale-listings/{id}', 'update')->name('update');
        Route::post('/wholesale-listings/{id}/renew', 'renew')->name('renew');
        Route::post('/wholesale-listings/{id}/delete', 'destroy')->name('destroy');
    });
});

Route::group(['prefix' => 'admin', 'as' => 'admin.wholesale.', 'middleware' => ['auth', 'admin']], function () {
    Route::controller(AdminWholesaleListingController::class)->group(function () {
        Route::get('/wholesale-listings', 'index')->name('index');
        Route::get('/wholesale-listings/payments', 'payments')->name('payments');
        Route::get('/wholesale-listings/settings', 'editSettings')->name('settings.edit');
        Route::post('/wholesale-listings/settings', 'saveSettings')->name('settings');
        Route::post('/wholesale-listings/payments/{id}/approve', 'approve')->name('approve');
        Route::post('/wholesale-listings/payments/{id}/reject', 'reject')->name('reject');
        Route::get('/wholesale-listings/create', 'create')->name('create');
        Route::post('/wholesale-listings', 'store')->name('store');
        Route::post('/wholesale-listings/{id}/toggle', 'toggle')->name('toggle');
        Route::post('/wholesale-listings/{id}/delete', 'destroy')->name('destroy');
    });
});
