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

// Rutas del contrato (api-contract.md §12). Base `/api`. Públicas: login y health (CA-01.3).
// `auth.token` valida el token; `role:admin` exige rol admin. Las compartidas solo exigen token.

Route::get('/health', fn () => response()->json(['status' => 'ok']));
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth.token')->group(function (): void {
    // Usuarios — solo admin (HU-02)
    Route::post('/users', [UserController::class, 'store'])->middleware('role:admin');

    // Equipos (HU-03, HU-04)
    Route::get('/equipment', [EquipmentController::class, 'index']);
    Route::get('/equipment/{id}', [EquipmentController::class, 'show'])->whereNumber('id');
    Route::post('/equipment', [EquipmentController::class, 'store'])->middleware('role:admin');
    Route::patch('/equipment/{id}', [EquipmentController::class, 'update'])->whereNumber('id')->middleware('role:admin');
    Route::delete('/equipment/{id}', [EquipmentController::class, 'destroy'])->whereNumber('id')->middleware('role:admin');

    // Docentes (HU-05)
    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::post('/teachers', [TeacherController::class, 'store']);

    // Préstamos (HU-06, HU-08)
    Route::get('/loans/{id}', [LoanController::class, 'show'])->whereNumber('id');
    Route::post('/loans', [LoanController::class, 'store']);

    // Devoluciones (HU-07)
    Route::post('/loan-lines/{id}/return', [ReturnController::class, 'store'])->whereNumber('id');

    // Vencidos (HU-09)
    Route::get('/overdue', [OverdueController::class, 'index']);

    // Reporte de más solicitados — solo admin (HU-10)
    Route::get('/reports/most-requested', [ReportController::class, 'mostRequested'])->middleware('role:admin');
});
