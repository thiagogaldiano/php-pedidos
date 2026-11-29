<?php

declare(strict_types=1);

use App\Http\Controllers\OrderController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/healthz', static fn (): JsonResponse => new JsonResponse(['status' => 'ok']));
Route::get('/metrics', [OrderController::class, 'metrics']);
Route::post('/pedidos', [OrderController::class, 'store']);
