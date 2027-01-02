<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminDashboardController;

// Official TWOMO Website & Legal Pages
Route::get('/', function () {
    return response()->file(public_path('twomo-site/index.html'));
})->name('site.home');

Route::get('/privacy', function () {
    return response()->file(public_path('twomo-site/privacy.html'));
})->name('site.privacy');

Route::get('/terms', function () {
    return response()->file(public_path('twomo-site/terms.html'));
})->name('site.terms');

Route::get('/refund', function () {
    return response()->file(public_path('twomo-site/refund.html'));
})->name('site.refund');

// Admin Panel Routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminDashboardController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminDashboardController::class, 'login'])->name('login.post');
    Route::post('/logout', [AdminDashboardController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/users', [AdminDashboardController::class, 'users'])->name('users');
    Route::post('/users/{id}/toggle', [AdminDashboardController::class, 'toggleUserStatus'])->name('users.toggle');
    Route::post('/users/{id}/subscription', [AdminDashboardController::class, 'updateUserSubscription'])->name('users.subscription');
    Route::get('/subscriptions', [AdminDashboardController::class, 'subscriptions'])->name('subscriptions');
    Route::post('/subscriptions/settings', [AdminDashboardController::class, 'saveMoyasarSettings'])->name('subscriptions.settings');
    Route::get('/trips', [AdminDashboardController::class, 'trips'])->name('trips');
    Route::get('/shipments', [AdminDashboardController::class, 'shipments'])->name('shipments');
    
    // Banners & Ads
    Route::get('/banners', [AdminDashboardController::class, 'banners'])->name('banners');
    Route::post('/banners', [AdminDashboardController::class, 'storeBanner'])->name('banners.store');
    Route::post('/banners/{id}/toggle', [AdminDashboardController::class, 'toggleBanner'])->name('banners.toggle');
    Route::delete('/banners/{id}', [AdminDashboardController::class, 'deleteBanner'])->name('banners.delete');

    // Borders Live Status Control
    Route::post('/borders/{id}/update', [AdminDashboardController::class, 'updateBorder'])->name('borders.update');

    // Road Radio Analytics & Moderation
    Route::get('/road-radio', [AdminDashboardController::class, 'roadRadio'])->name('road_radio');
    Route::delete('/road-radio/{id}', [AdminDashboardController::class, 'deleteRoadRadioAlert'])->name('road_radio.delete');

    // Support Tickets & Replies
    Route::get('/support', [AdminDashboardController::class, 'support'])->name('support');
    Route::post('/support/{userId}/reply', [AdminDashboardController::class, 'replySupport'])->name('support.reply');

    // Broadcast Push Notifications
    Route::get('/notifications', [AdminDashboardController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/send', [AdminDashboardController::class, 'sendBroadcastNotification'])->name('notifications.send');

    // Clean Demo / Dummy Data
    Route::post('/clean-demo-data', [AdminDashboardController::class, 'cleanDemoData'])->name('clean.demo');
});
