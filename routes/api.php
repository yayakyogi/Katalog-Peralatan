<?php

use App\Http\Controllers\Api\EquipmentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/equipment', [EquipmentController::class, 'index'])->name('api.equipment.index');
});
