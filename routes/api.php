<?php

use App\Http\Controllers\AdminController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CookController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\ServiceTypeController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');





/*
|--------------------------------------------------------------------------
| API Routes - Version 1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public routes (no authentication required)
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware(['throttle:5,1']); // 5 attempts per minute

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware(['throttle:10,1']); // 10 attempts per minute

        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
            ->middleware(['throttle:3,1']);

        Route::post('/reset-password', [AuthController::class, 'resetPassword'])
            ->middleware(['throttle:3,1']);

        Route::post('/verify-email', [AuthController::class, 'verifyEmail'])
            ->middleware(['throttle:5,1']);

        Route::post('/resend-verification', [AuthController::class, 'resendVerification'])
            ->middleware(['throttle:3,1']);
    });

    // Public cook search (allow guests to browse)
    Route::get('/cooks', [CookController::class, 'index'])
        ->middleware(['throttle:60,1']);

    Route::get('/cooks/{cook}', [CookController::class, 'show'])
        ->middleware(['throttle:60,1']);

    // System configurations (public)
    Route::get('/config', function () {
        $configs = \App\Models\SystemConfig::public()->get()
            ->keyBy('key')
            ->map(fn($config) => $config->getTypedValue());

        return response()->json([
            'success' => true,
            'data' => $configs
        ]);
    });

    // Webhook endpoints (no auth, but signature verification)
    Route::prefix('webhooks')->group(function () {
        Route::post('/mpesa', [WebhookController::class, 'mpesa'])
            ->name('webhooks.mpesa');

        Route::post('/stripe', [WebhookController::class, 'stripe'])
            ->name('webhooks.stripe');

        Route::post('/flutterwave', [WebhookController::class, 'flutterwave'])
            ->name('webhooks.flutterwave');
    });

    // Protected routes (authentication required)
    Route::middleware(['auth:sanctum', 'verified', 'active.user'])->group(function () {

        // User profile and account management
        Route::prefix('user')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::patch('/profile', [AuthController::class, 'updateProfile'])
                ->middleware(['throttle:10,1']);
            Route::post('/upload-avatar', [UserController::class, 'uploadAvatar'])
                ->middleware(['throttle:5,1']);
            Route::post('/change-password', [UserController::class, 'changePassword'])
                ->middleware(['throttle:5,1']);
            Route::delete('/account', [UserController::class, 'deleteAccount'])
                ->middleware(['throttle:3,1']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });

        // Cook-specific routes
        Route::prefix('cooks')->group(function () {
            Route::get('/{cook}/availability', [CookController::class, 'availability']);

            // Cook profile management (cook role only)
            Route::middleware(['role:cook'])->group(function () {
                Route::post('/profile', [CookController::class, 'updateProfile'])
                    ->middleware(['throttle:10,1']);
                Route::post('/documents', [CookController::class, 'uploadDocuments'])
                    ->middleware(['throttle:5,1']);
                Route::post('/availability', [CookController::class, 'setAvailability'])
                    ->middleware(['throttle:20,1']);
                Route::delete('/availability/{slot}', [CookController::class, 'removeAvailability']);
                Route::patch('/settings', [CookController::class, 'updateSettings']);
            });
        });

        // Booking management
        Route::prefix('bookings')->group(function () {
            Route::get('/', [BookingController::class, 'index'])
                ->middleware(['throttle:60,1']);

            Route::post('/quote', [BookingController::class, 'quote'])
                ->middleware(['throttle:30,1']);

            Route::post('/', [BookingController::class, 'store'])
                ->middleware(['throttle:10,1']);

            Route::get('/{booking}', [BookingController::class, 'show'])
                ->middleware(['can:view,booking']);

            // Booking actions
            Route::post('/{booking}/accept', [BookingController::class, 'accept'])
                ->middleware(['can:accept,booking', 'role:cook']);

            Route::post('/{booking}/decline', [BookingController::class, 'decline'])
                ->middleware(['can:decline,booking', 'role:cook']);

            Route::post('/{booking}/start', [BookingController::class, 'start'])
                ->middleware(['can:start,booking']);

            Route::post('/{booking}/complete', [BookingController::class, 'complete'])
                ->middleware(['can:complete,booking']);

            Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])
                ->middleware(['can:cancel,booking', 'throttle:5,1']);

            Route::post('/{booking}/dispute', [BookingController::class, 'createDispute'])
                ->middleware(['can:dispute,booking', 'throttle:3,1']);
        });

        // Payment management
        Route::prefix('payments')->group(function () {
            Route::post('/initiate', [PaymentController::class, 'initiate'])
                ->middleware(['throttle:10,1']);

            Route::get('/status/{reference}', [PaymentController::class, 'status'])
                ->middleware(['throttle:30,1']);

            Route::get('/methods', [PaymentController::class, 'getPaymentMethods']);

            Route::post('/cards', [PaymentController::class, 'saveCard'])
                ->middleware(['throttle:5,1']);

            Route::delete('/cards/{cardId}', [PaymentController::class, 'deleteCard']);
        });

        // Reviews and ratings
        Route::prefix('reviews')->group(function () {
            Route::post('/', [ReviewController::class, 'store'])
                ->middleware(['throttle:10,1']);

            Route::get('/my', [ReviewController::class, 'myReviews']);

            Route::patch('/{review}', [ReviewController::class, 'update'])
                ->middleware(['can:update,review']);

            Route::delete('/{review}', [ReviewController::class, 'destroy'])
                ->middleware(['can:delete,review']);

            Route::post('/{review}/report', [ReviewController::class, 'report'])
                ->middleware(['throttle:5,1']);
        });

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])
                ->middleware(['throttle:60,1']);

            Route::post('/mark-read', [NotificationController::class, 'markAsRead']);
            Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead']);
            Route::delete('/{notification}', [NotificationController::class, 'delete']);

            // Push notification settings
            Route::post('/device-token', [NotificationController::class, 'updateDeviceToken']);
            Route::patch('/preferences', [NotificationController::class, 'updatePreferences']);
        });

        // Analytics (cook only)
        Route::prefix('analytics')->middleware(['role:cook'])->group(function () {
            Route::get('/dashboard', [CookController::class, 'getDashboardStats']);
            Route::get('/earnings', [CookController::class, 'getEarnings']);
            Route::get('/performance', [CookController::class, 'getPerformanceMetrics']);
        });

        // Admin routes
        Route::prefix('admin')->middleware(['role:admin'])->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard']);
            Route::get('/users', [AdminController::class, 'users']);
            Route::get('/bookings', [AdminController::class, 'bookings']);
            Route::get('/disputes', [AdminController::class, 'disputes']);
            Route::get('/reports', [AdminController::class, 'reports']);

            // Cook verification
            Route::post('/cooks/{cook}/verify', [AdminController::class, 'verifyCook']);
            Route::post('/cooks/{cook}/reject', [AdminController::class, 'rejectCook']);
            Route::post('/cooks/{cook}/suspend', [AdminController::class, 'suspendCook']);

            // System management
            Route::get('/configs', [AdminController::class, 'getConfigs']);
            Route::patch('/configs', [AdminController::class, 'updateConfigs']);
        });


        // Service Type Routes
        Route::prefix('service-types')->group(function () {
            // Public routes
            Route::get('active', [ServiceTypeController::class, 'active']);

            // Protected routes (add authentication middleware as needed)
            Route::middleware(['auth:sanctum'])->group(function () {
                Route::get('/', [ServiceTypeController::class, 'index']);
                Route::post('/', [ServiceTypeController::class, 'store']);
                Route::get('{serviceType}', [ServiceTypeController::class, 'show']);
                Route::put('{serviceType}', [ServiceTypeController::class, 'update']);
                Route::delete('{serviceType}', [ServiceTypeController::class, 'destroy']);
                Route::patch('{serviceType}/toggle-status', [ServiceTypeController::class, 'toggleStatus']);
            });
        });
    });
});
