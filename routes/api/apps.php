<?php

use App\Http\Controllers\Api\AdminAppApiController;
use App\Http\Controllers\Api\CoachApiController;
use App\Http\Controllers\Api\StaffAppApiController;
use Illuminate\Support\Facades\Route;

// Endpoints only the role apps need. Everything else the apps show comes from
// the same /api endpoints the current app uses, with the same permissions.

Route::middleware(['auth', 'app.access:staff'])->prefix('staff')->group(function () {
    Route::get('/today', [StaffAppApiController::class, 'today']);
});

Route::middleware(['auth', 'app.access:coach', 'permission:coach.members'])->prefix('coach')->group(function () {
    Route::get('/overview', [CoachApiController::class, 'overview']);
    Route::get('/members', [CoachApiController::class, 'members']);
    Route::get('/members/{member}', [CoachApiController::class, 'show']);
    Route::post('/members/{member}/claim', [CoachApiController::class, 'claim']);
    Route::delete('/members/{member}/claim', [CoachApiController::class, 'release']);
    Route::post('/members/{member}/check-ins', [CoachApiController::class, 'storeCheckIn']);

    Route::middleware('permission:meal_plans.manage')->group(function () {
        Route::post('/members/{member}/meal-plans', [CoachApiController::class, 'storeMealPlan']);
        Route::put('/meal-plans/{mealPlan}', [CoachApiController::class, 'updateMealPlan']);
        Route::delete('/meal-plans/{mealPlan}', [CoachApiController::class, 'endMealPlan']);
    });
});

Route::middleware(['auth', 'app.access:admin'])->prefix('admin')->group(function () {
    Route::get('/overview', [AdminAppApiController::class, 'overview']);
    Route::get('/app-access', [AdminAppApiController::class, 'appAccess'])->middleware('permission:roles.view');
    Route::put('/app-access/{role}', [AdminAppApiController::class, 'updateAppAccess'])->middleware('permission:roles.permissions');
});
