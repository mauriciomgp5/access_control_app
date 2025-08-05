<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ControlIdController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Rotas da API Control iD
Route::prefix('controlid')->group(function () {
    Route::get('/devices', [ControlIdController::class, 'listDevices']);
    Route::post('/test-login', [ControlIdController::class, 'testLogin']);
    Route::post('/check-status', [ControlIdController::class, 'checkStatus']);
    Route::post('/sync-employees', [ControlIdController::class, 'syncEmployees']);
    Route::post('/sync-logs', [ControlIdController::class, 'syncLogs']);
}); 