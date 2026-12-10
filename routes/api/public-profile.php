<?php

use App\Http\Controllers\Api\MemberMealPlanPublicController;
use App\Http\Controllers\Api\MemberPortalShareController;
use App\Http\Controllers\Api\PublicProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->group(function () {
    Route::post('/request-otp', [PublicProfileController::class, 'requestOtp'])->middleware('throttle:5,1');
    Route::post('/verify-otp', [PublicProfileController::class, 'verifyOtp'])->middleware('throttle:10,1');
    Route::post('/activity', [PublicProfileController::class, 'logActivity'])->middleware('throttle:60,1');

    // Public event pages — no auth required
    Route::get('/event/{slug}', [PublicProfileController::class, 'showEvent']);
    Route::post('/event/{slug}/register', [PublicProfileController::class, 'registerEvent'])->middleware('throttle:10,1');

    // Upcoming events — public, no auth required
    Route::get('/upcoming-events', [PublicProfileController::class, 'getUpcomingEvents']);

    // Public gym member terms and conditions
    Route::get('/terms-and-conditions', [PublicProfileController::class, 'termsAndConditions']);

    // Gym logo served same-origin so share images drawn on a canvas can be exported
    Route::get('/share-assets/logo', [MemberPortalShareController::class, 'logo']);

    Route::middleware('pp.token')->group(function () {
        Route::get('/attendance', [MemberPortalShareController::class, 'attendance']);
        Route::get('/share-assets/photo', [MemberPortalShareController::class, 'photo']);
        Route::get('/member-profile', [PublicProfileController::class, 'getProfile']);
        Route::get('/wallet/transactions', [PublicProfileController::class, 'getWalletTransactions']);
        Route::post('/body-measurements', [PublicProfileController::class, 'storeBodyMeasurement']);
        Route::get('/notifications', [PublicProfileController::class, 'getNotifications']);
        Route::get('/meal-plan', [MemberMealPlanPublicController::class, 'show']);
        Route::get('/event/{slug}/my-registration', [PublicProfileController::class, 'getMyEventRegistration']);
        Route::put('/event/{slug}/my-registration', [PublicProfileController::class, 'updateMyEventRegistration']);
    });
});
