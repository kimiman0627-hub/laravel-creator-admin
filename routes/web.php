<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SettlementController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
});

if (config('app.demo')) {
    Route::get('/demo/{role}', DemoLoginController::class)->whereIn('role', ['admin', 'manager'])->name('demo.login');
}

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');

    Route::get('/creators', [CreatorController::class, 'index'])->name('creators.index');

    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/export', [PaymentController::class, 'export'])->name('payments.export');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund'])->name('payments.refund');

    Route::get('/settlements', [SettlementController::class, 'index'])->name('settlements.index');

    // 최고관리자 전용: 정산 확정·지급, 작업 로그
    Route::middleware('role:admin')->group(function () {
        Route::post('/settlements/generate', [SettlementController::class, 'generate'])->name('settlements.generate');
        Route::post('/settlements/approve-all', [SettlementController::class, 'approveAll'])->name('settlements.approve-all');
        Route::post('/settlements/{settlement}/approve', [SettlementController::class, 'approve'])->name('settlements.approve');
        Route::post('/settlements/{settlement}/pay', [SettlementController::class, 'pay'])->name('settlements.pay');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('logs.index');
    });
});
