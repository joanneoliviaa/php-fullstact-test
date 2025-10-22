<?php

use App\Http\Controllers\MyClientController;

Route::prefix('clients')->group(function () {
    Route::get('/', [MyClientController::class, 'index']);
    Route::post('/', [MyClientController::class, 'store']);
    Route::get('/{slug}', [MyClientController::class, 'show']);
    Route::put('/{slug}', [MyClientController::class, 'update']);
    Route::delete('/{slug}', [MyClientController::class, 'destroy']);
});
