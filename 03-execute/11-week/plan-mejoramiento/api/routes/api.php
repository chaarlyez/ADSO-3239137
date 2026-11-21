<?php

use Illuminate\Support\Facades\Route;

// Único endpoint público junto con el login (CA-01.3). El resto de rutas del contrato
// (auth, equipment, teachers, loans, loan-lines, overdue, reports) se montan en el D6,
// cuando existan los controladores (tarea T-18).
Route::get('/health', fn () => response()->json(['status' => 'ok']));
