<?php

use Illuminate\Support\Facades\Route;
use Modules\Newsletter\Http\Controllers\NewsletterController;

Route::middleware('web')->prefix('newsletter')->name('newsletter.')->group(function (): void {
    Route::post('subscribe', [NewsletterController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('subscribe');

    // Confirm and resend outcomes redirect here with a flashed payload; subscribing toasts instead.
    Route::get('status', [NewsletterController::class, 'status'])->name('status');

    Route::get('confirm', [NewsletterController::class, 'confirm'])
        ->middleware('throttle:6,1')
        ->name('confirm');

    Route::post('confirm', [NewsletterController::class, 'resend'])
        ->middleware('throttle:6,1');
});
