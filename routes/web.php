<?php

use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\ProfileController;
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
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
