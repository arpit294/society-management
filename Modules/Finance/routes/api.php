<?php

use Illuminate\Support\Facades\Route;
use Modules\Finance\Http\Controllers\FinanceController;

Route::middleware(['auth:web'])->prefix('v1')->group(function () {
    Route::apiResource('finances', FinanceController::class)->names('finance');
});
