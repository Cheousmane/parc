<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\EquipmentChangeController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\ReportController;

// Tout l'API exige une session authentifiée.
// Écriture structurelle + gestion des comptes : administrateurs uniquement.
// Lecture + opérations courantes (mouvements, affectations, exports) : tout connecté.
Route::middleware('auth.simple')->group(function () {

    // --- Module Changements ---
    Route::get('/equipment-changes/stats', [EquipmentChangeController::class, 'stats']);
    Route::apiResource('equipment-changes', EquipmentChangeController::class)->only(['index', 'show']);
    Route::middleware('admin')->group(function () {
        Route::apiResource('equipment-changes', EquipmentChangeController::class)->only(['store', 'update', 'destroy']);
        Route::put('/equipment-changes/{id}/validate', [EquipmentChangeController::class, 'validateChange']);
    });

    // --- Référentiels (catégories, fournisseurs, lieux) ---
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
    Route::apiResource('suppliers', SupplierController::class)->only(['index', 'show']);
    Route::apiResource('locations', LocationController::class)->only(['index', 'show']);
    Route::middleware('admin')->group(function () {
        Route::apiResource('categories', CategoryController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('suppliers', SupplierController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('locations', LocationController::class)->only(['store', 'update', 'destroy']);
    });

    // --- Équipements ---
    Route::apiResource('items', ItemController::class)->only(['index', 'show']);
    Route::get('/stock/stats', [ItemController::class, 'stats']);
    Route::get('/items/export/excel', [ItemController::class, 'exportCsv']);
    Route::post('/items/{id}/movement', [ItemController::class, 'movement']);
    Route::post('/items/{id}/assign', [ItemController::class, 'assign']);
    Route::post('/items/{id}/release', [ItemController::class, 'release']);
    Route::middleware('admin')->group(function () {
        Route::apiResource('items', ItemController::class)->only(['store', 'update', 'destroy']);
    });

    // --- Mouvements de stock (lecture + export) ---
    Route::get('/stock-movements', [StockMovementController::class, 'index']);
    Route::get('/stock-movements/{id}', [StockMovementController::class, 'show']);
    Route::get('/stock-movements/export/excel', [StockMovementController::class, 'exportCsv']);

    // --- Journal d'audit (lecture, transparence interne) ---
    Route::get('/audit-logs', [AuditLogController::class, 'index']);

    // --- Utilisateurs : administrateurs uniquement ---
    Route::middleware('admin')->group(function () {
        Route::apiResource('users', UserController::class);
    });

    // --- Dashboard ---
    Route::get('/dashboard/stats', [\App\Http\Controllers\Api\DashboardController::class, 'stats']);

    // --- Rapports ---
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf']);
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel']);
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv']);
});
