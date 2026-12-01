<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\ComentarioController;
use App\Http\Controllers\Api\FavoritoController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\ResenaController;
use App\Http\Controllers\Api\ReservacionController;
use App\Http\Controllers\Api\ServicioController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});
Route::apiResource('servicios', ServicioController::class)->only(['index', 'show']);
Route::apiResource('categorias', CategoriaController::class)->only(['index', 'show']);
Route::apiResource('comentarios', ComentarioController::class)->only(['index', 'show']);
Route::get('resenas', [ResenaController::class, 'index']);

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
    Route::match(['put', 'patch'], 'me', [AuthController::class, 'updateMe']);
    Route::get('notificaciones', [NotificacionController::class, 'index']);
    Route::patch('notificaciones/{notificacion}/leer', [NotificacionController::class, 'marcarLeida']);
    Route::get('reservaciones', [ReservacionController::class, 'index']);
    Route::post('reservaciones', [ReservacionController::class, 'store']);
    Route::post('reservaciones/lote', [ReservacionController::class, 'storeMany']);
    Route::get('reservaciones/{reservacion}', [ReservacionController::class, 'show'])->whereNumber('reservacion');
    Route::patch('reservaciones/{reservacion}/cancelar', [ReservacionController::class, 'cancelar']);
    Route::patch('reservaciones/{reservacion}/confirmar', [ReservacionController::class, 'confirmar']);
    Route::post('resenas', [ResenaController::class, 'store']);
    Route::apiResource('comentarios', ComentarioController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('favoritos', FavoritoController::class)->except(['update']);

    Route::middleware('role:admin')->group(function () {
        Route::apiResource('servicios', ServicioController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('categorias', CategoriaController::class)->only(['store', 'update', 'destroy']);
        Route::get('reservaciones/reporte/ventas', [ReservacionController::class, 'reporte']);
        Route::patch('reservaciones/{reservacion}/estado', [ReservacionController::class, 'updateEstado']);
        Route::delete('reservaciones/{reservacion}', [ReservacionController::class, 'destroy']);
        Route::get('resenas/reporte/general', [ResenaController::class, 'reporte']);
        Route::apiResource('usuarios', UserController::class)->parameters(['usuarios' => 'user']);
    });
});
