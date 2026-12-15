<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StorageController;

// Pages publiques
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');

// Médias (photos équipements / changements) servis depuis storage/app/public.
// On n'utilise pas /storage/... : sur les déploiements XAMPP sans lien
// public/storage, cette URL tombe sur la route interne de Laravel pour le
// disque « local » (URL signée) et renvoie 403.
Route::get('/media/{path}', [StorageController::class, 'show'])->where('path', '.*')->name('media.show');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Pages protégées (tout connecté)
Route::middleware('auth.simple')->group(function () {
    Route::get('/', function () {
        return redirect('/dashboard');
    });

    Route::get('/dashboard', function () {
        return Inertia::render('DashboardPage');
    })->name('dashboard');

    // Module Changements (liste visible par tous)
    Route::get('/changements', function () {
        return Inertia::render('ChangesPage');
    })->name('changements');

    // Module Gestion de Stock (consultation + opérations courantes)
    Route::get('/stock', function () {
        return Inertia::render('stock/StockPage');
    })->name('stock');

    Route::get('/stock/items', function () {
        return Inertia::render('stock/ItemsPage');
    })->name('stock.items');

    Route::get('/stock/mouvements', function () {
        return Inertia::render('stock/MovementsPage');
    })->name('stock.mouvements');

    Route::get('/stock/audit', function () {
        return Inertia::render('stock/AuditPage');
    })->name('stock.audit');

    // Rapports
    Route::get('/rapports', function () {
        return Inertia::render('ReportsPage');
    })->name('rapports');

    Route::get('/parametres', [SettingsController::class, 'index'])->name('parametres');
    Route::post('/parametres/profile', [SettingsController::class, 'updateProfile'])->name('parametres.profile');
    Route::post('/parametres/password', [SettingsController::class, 'updatePassword'])->name('parametres.password');

    // Pages d'administration (écriture structurelle + comptes)
    Route::middleware('admin')->group(function () {
        Route::get('/changements/creer', function () {
            return Inertia::render('CreateChangePage');
        })->name('changements.creer');

        Route::get('/stock/items/create', function () {
            return Inertia::render('stock/ItemFormPage');
        })->name('stock.items.create');

        Route::get('/stock/items/{id}/edit', function ($id) {
            $item = \App\Models\Item::findOrFail($id);
            return Inertia::render('stock/ItemFormPage', ['item' => $item]);
        })->name('stock.items.edit');

        Route::get('/stock/references', function () {
            return Inertia::render('stock/ReferencesPage');
        })->name('stock.references');

        Route::get('/utilisateurs', function () {
            return Inertia::render('UsersPage');
        })->name('utilisateurs');
    });
});
