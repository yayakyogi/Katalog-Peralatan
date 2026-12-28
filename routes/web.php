<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserDepartmentController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/equipment');

Route::middleware('auth')->group(function () {
    // Tidak ada halaman detail. Otorisasi per aksi: EquipmentController::middleware().
    Route::resource('equipment', EquipmentController::class)->except('show');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('departments', DepartmentController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('locations', LocationController::class)->only(['index', 'create', 'store', 'edit', 'update']);

    Route::get('/users/departments', [UserDepartmentController::class, 'index'])
        ->name('users.departments.index');
    Route::get('/users/{user}/department', [UserDepartmentController::class, 'edit'])
        ->name('users.department.edit');
    Route::put('/users/{user}/department', [UserDepartmentController::class, 'update'])
        ->name('users.department.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
