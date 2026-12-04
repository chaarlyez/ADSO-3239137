<?php

declare(strict_types=1);

use App\Infrastructure\Http\Controllers\AuthController;
use App\Infrastructure\Http\Controllers\EquipmentController;
use App\Infrastructure\Http\Controllers\LoanController;
use App\Infrastructure\Http\Controllers\OverdueController;
use App\Infrastructure\Http\Controllers\ReportController;
use App\Infrastructure\Http\Controllers\ReturnController;
use App\Infrastructure\Http\Controllers\TeacherController;
use App\Infrastructure\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Contract routes (api-contract.md §12). Base `/api`. Public: login and health (CA-01.3).
// `auth.token` validates the token; `role:admin` requires the admin role. The shared ones only require a token.

Route::get('/health', fn () => response()->json(['status' => 'ok']));
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth.token')->group(function (): void {
    // Users — admin only (HU-02)
    Route::post('/users', [UserController::class, 'store'])->middleware('role:admin');

    // Equipment (HU-03, HU-04)
    Route::get('/equipment', [EquipmentController::class, 'index']);
    Route::get('/equipment/{id}', [EquipmentController::class, 'show'])->whereNumber('id');
    Route::post('/equipment', [EquipmentController::class, 'store'])->middleware('role:admin');
    Route::patch('/equipment/{id}', [EquipmentController::class, 'update'])->whereNumber('id')->middleware('role:admin');
    Route::delete('/equipment/{id}', [EquipmentController::class, 'destroy'])->whereNumber('id')->middleware('role:admin');

    // Teachers (HU-05)
    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::post('/teachers', [TeacherController::class, 'store']);

    // Loans (HU-06, HU-08)
    Route::get('/loans/{id}', [LoanController::class, 'show'])->whereNumber('id');
    Route::post('/loans', [LoanController::class, 'store']);

    // Returns (HU-07)
    Route::post('/loan-lines/{id}/return', [ReturnController::class, 'store'])->whereNumber('id');

    // Overdue (HU-09)
    Route::get('/overdue', [OverdueController::class, 'index']);

    // Most-requested report — admin only (HU-10)
    Route::get('/reports/most-requested', [ReportController::class, 'mostRequested'])->middleware('role:admin');
});
