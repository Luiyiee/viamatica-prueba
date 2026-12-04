<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CargaMasivaController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

// --- Rutas publicas ---
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [PasswordController::class, 'forgot']);
Route::post('/reset-password', [PasswordController::class, 'reset']);

// --- Rutas protegidas (requieren sesion activa) ---
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Acciones administrativas sobre usuarios.
    Route::post('/usuarios/{usuario}/desbloquear', [UsuarioController::class, 'desbloquear']);
    Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado']);

    // Carga masiva (CSV/XLSX). Antes del apiResource para que no choque con /usuarios/{usuario}.
    Route::post('/usuarios/carga-masiva', [CargaMasivaController::class, 'store']);

    // CRUD de usuarios (index, store, show, update, destroy).
    Route::apiResource('usuarios', UsuarioController::class);

    // Dashboard (indicadores via procedimiento almacenado).
    Route::get('/dashboard/indicadores', [DashboardController::class, 'indicadores']);

    // Lista de roles (para los formularios de usuario).
    Route::get('/roles', fn () => \App\Models\Rol::all(['id', 'nombre']));
});
