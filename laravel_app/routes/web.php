<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminCommunityController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CommunityReplyController;
use App\Http\Controllers\CommunityThreadController;
use App\Http\Controllers\XenditWebhookController;
use App\Http\Middleware\EnsureCommunityAccess;
use App\Http\Middleware\TrackVisitorAnalytics;
use Illuminate\Support\Facades\Route;

Route::middleware(TrackVisitorAnalytics::class)->group(function (): void {
    Route::get('/', function () {
        return view('dashboard');
    });

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/thank-you', [CheckoutController::class, 'success'])->name('checkout.thankyou');
});

Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/success', [CheckoutController::class, 'legacySuccessRedirect'])->name('checkout.success');
Route::get('/checkout/failed', [CheckoutController::class, 'failed'])->name('checkout.failed');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.store');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
Route::get('/admin/community', [AdminCommunityController::class, 'index'])->name('admin.community.index');
Route::post('/admin/community/categories', [AdminCommunityController::class, 'storeCategory'])->name('admin.community.categories.store');
Route::put('/admin/community/categories/{category}', [AdminCommunityController::class, 'updateCategory'])->name('admin.community.categories.update');
Route::delete('/admin/community/categories/{category}', [AdminCommunityController::class, 'destroyCategory'])->name('admin.community.categories.destroy');
Route::patch('/admin/community/threads/{thread}', [AdminCommunityController::class, 'moderateThread'])->name('admin.community.threads.moderate');
Route::delete('/admin/community/threads/{thread}', [AdminCommunityController::class, 'destroyThread'])->name('admin.community.threads.destroy');
Route::post('/admin/community/threads/{thread}/restore', [AdminCommunityController::class, 'restoreThread'])->name('admin.community.threads.restore');
Route::patch('/admin/community/reports/{report}', [AdminCommunityController::class, 'updateReport'])->name('admin.community.reports.update');
Route::get('/admin/analytics/summary', [AdminDashboardController::class, 'analyticsSummary'])->name('admin.analytics.summary');
Route::post('/admin/payment-price', [AdminDashboardController::class, 'updatePaymentPrice'])->name('admin.payment-price.update');
Route::post('/admin/checkout-exit-offer', [AdminDashboardController::class, 'updateCheckoutExitOffer'])->name('admin.checkout-exit-offer.update');
Route::post('/admin/coupons', [AdminDashboardController::class, 'storeCoupon'])->name('admin.coupons.store');
Route::delete('/admin/coupons/{coupon}', [AdminDashboardController::class, 'destroyCoupon'])->name('admin.coupons.destroy');
Route::post('/admin/students/enroll', [AdminDashboardController::class, 'enroll'])->name('admin.students.enroll');
Route::post('/admin/orders/{order}/approve', [AdminDashboardController::class, 'approve'])->name('admin.orders.approve');
Route::delete('/admin/orders/{order}', [AdminDashboardController::class, 'destroy'])->name('admin.orders.destroy');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::get('/lms/dashboard', [CheckoutController::class, 'dashboard'])->name('lms.dashboard');
Route::get('/lms/resources/laravel-shared-hosting-setup-prompt', [CheckoutController::class, 'resourcePrompt'])->name('lms.resources.laravel-setup-prompt');
Route::post('/lms/pending-payment/retry', [CheckoutController::class, 'retryPendingPayment'])->name('lms.pending-payment.retry');

Route::middleware(EnsureCommunityAccess::class)->prefix('community')->name('community.')->group(function (): void {
    Route::get('/', [CommunityController::class, 'index'])->name('index');
    Route::get('/categories/{category}', [CommunityController::class, 'category'])->name('categories.show');
    Route::patch('/preferences', [CommunityController::class, 'updatePreferences'])->name('preferences.update');
    Route::get('/images/{image}', [CommunityController::class, 'image'])->name('images.show');

    Route::get('/threads/create', [CommunityThreadController::class, 'create'])->name('threads.create');
    Route::post('/threads', [CommunityThreadController::class, 'store'])
        ->middleware('throttle:community-threads')
        ->name('threads.store');
    Route::get('/threads/{thread}', [CommunityThreadController::class, 'show'])->name('threads.show');
    Route::get('/threads/{thread}/edit', [CommunityThreadController::class, 'edit'])->name('threads.edit');
    Route::put('/threads/{thread}', [CommunityThreadController::class, 'update'])->name('threads.update');
    Route::delete('/threads/{thread}', [CommunityThreadController::class, 'destroy'])->name('threads.destroy');
    Route::patch('/threads/{thread}/solution', [CommunityThreadController::class, 'solve'])->name('threads.solve');
    Route::post('/threads/{thread}/report', [CommunityThreadController::class, 'report'])->name('threads.report');

    Route::post('/threads/{thread}/replies', [CommunityReplyController::class, 'store'])
        ->middleware('throttle:community-replies')
        ->name('replies.store');
    Route::get('/replies/{reply}/edit', [CommunityReplyController::class, 'edit'])->name('replies.edit');
    Route::put('/replies/{reply}', [CommunityReplyController::class, 'update'])->name('replies.update');
    Route::delete('/replies/{reply}', [CommunityReplyController::class, 'destroy'])->name('replies.destroy');
    Route::post('/replies/{reply}/report', [CommunityReplyController::class, 'report'])->name('replies.report');
});

Route::post('/webhooks/xendit/invoice', [XenditWebhookController::class, 'invoice'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class])
    ->name('webhooks.xendit.invoice');
