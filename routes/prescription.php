<?php

// Prescription upload and review. Loaded before web.php so /{slug} does not swallow them.
// The "presctiption" spelling in the public URL and route name is kept: menus and the sitemap use it.

use App\Http\Controllers\Admin\PrescriptionController as AdminPrescriptionController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\Seller\PrescriptionController as SellerPrescriptionController;

Route::get('/upload_presctiption', [PrescriptionController::class, 'index'])->name('customer.upload-presctiption');

Route::group(['middleware' => ['customer', 'verified', 'unbanned', 'prevent-back-history']], function () {
    Route::post('/prescription/save', [PrescriptionController::class, 'save'])->middleware('throttle:10,1')->name('customer.prescription.save');
    Route::get('/my-prescriptions', [PrescriptionController::class, 'mine'])->name('customer.prescriptions.index');
});

// Who may see which file is decided in the controller.
Route::get('/prescription-file/{id}/{index}', [PrescriptionController::class, 'file'])
    ->middleware(['auth', 'unbanned'])->whereNumber(['id', 'index'])->name('prescription.file');

Route::group(['prefix' => 'seller', 'as' => 'seller.prescriptions.', 'middleware' => ['seller', 'verified', 'user', 'unbanned', 'prevent-back-history']], function () {
    Route::controller(SellerPrescriptionController::class)->group(function () {
        Route::get('/prescriptions', 'index')->name('index');
        Route::get('/prescriptions/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/prescriptions/{id}', 'update')->whereNumber('id')->name('update');
    });
});

Route::group(['prefix' => 'admin', 'as' => 'admin.prescriptions.', 'middleware' => ['auth', 'admin', 'prevent-back-history']], function () {
    Route::controller(AdminPrescriptionController::class)->group(function () {
        Route::get('/prescriptions', 'index')->name('index');
        Route::get('/prescriptions/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/prescriptions/{id}/delete', 'destroy')->whereNumber('id')->name('destroy');
    });
});
