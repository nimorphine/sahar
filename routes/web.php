<?php

use App\Http\Controllers\LeaveBalanceController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return redirect()->route('leave.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    // Leave / Remote Work module
    Route::get('/leave', [LeaveRequestController::class, 'index'])->name('leave.dashboard');
    Route::post('/leave', [LeaveRequestController::class, 'store'])->name('leave.store');
    Route::put('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'update'])->name('leave.update');
    Route::delete('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'destroy'])->name('leave.destroy');
    Route::post('/leave/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->name('leave.approve');
    Route::post('/leave/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->name('leave.reject');
    Route::get('/leave/events', [LeaveRequestController::class, 'events'])->name('leave.events');
    Route::get('/leave-requests/export', [LeaveRequestController::class, 'export'])->name('leave.export');
    Route::get('/leave-requests/hourly-report', [LeaveRequestController::class, 'hourlyReport'])->name('leave.hourly-report');
    Route::get('/leave-requests/summary-report', [LeaveRequestController::class, 'summaryReport'])->name('leave.summary-report');
    Route::get('/leave-requests/summary-report/export', [LeaveRequestController::class, 'exportSummary'])->name('leave.summary-report.export');

    // Leave Balances management (managers)
    Route::get('/leave-balances', [LeaveBalanceController::class, 'index'])->name('leave.balances.index');
    Route::put('/leave-balances/{user}', [LeaveBalanceController::class, 'update'])->name('leave.balances.update');
    Route::post('/leave-balances/monthly-check', [LeaveBalanceController::class, 'monthlyCheck'])->name('leave.balances.monthly-check');

    // User Management (managers)
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
