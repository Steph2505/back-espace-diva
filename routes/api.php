<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\VenteController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MagasinController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\ApprovisionnementController;
use App\Http\Controllers\TransfertController;

// ─── Auth API (legacy + mobile) ───────────────────────────────────────────────
Route::post('/login',           [LoginController::class, 'login']);
Route::post('/forget-password', [LoginController::class, 'forgetPassword']);
Route::post('/reset-password',  [LoginController::class, 'resetPassword']);

// ─── Endpoints AJAX (utilisés par Alpine.js dans les vues Blade) ──────────────
// Ces routes sont appelées depuis le navigateur avec la session active
Route::middleware(['web', 'auth', 'active'])->group(function () {
    Route::get('/ajax/articles',              [ArticleController::class,         'ajaxSearch'])->name('ajax.articles');
    Route::get('/ajax/articles/index',        [ArticleController::class,         'ajaxIndex'])->name('ajax.articles.index');
    Route::get('/ajax/clients',               [ClientController::class,          'ajaxSearch'])->name('ajax.clients');
    Route::get('/ajax/clients/index',         [ClientController::class,          'ajaxIndex'])->name('ajax.clients.index');
    Route::get('/ajax/stock/index',           [StockController::class,           'ajaxIndex'])->name('ajax.stock.index');
    Route::get('/ajax/stock/mouvements',      [StockController::class,           'ajaxMouvements'])->name('ajax.stock.mouvements');
    Route::get('/ajax/stock/alertes',         [StockController::class,           'alertes'])->name('ajax.alertes');
    Route::get('/ajax/stock/{magasin}',       [StockController::class,           'ajaxStock'])->name('ajax.stock');
    Route::get('/ajax/dashboard/stats',       [DashboardController::class,       'ajaxStats'])->name('ajax.dashboard');
    Route::get('/ajax/ventes',                [VenteController::class,           'index'])->name('ajax.ventes');
    Route::get('/ajax/users/index',           [UserController::class,            'ajaxIndex'])->name('ajax.users.index');
    Route::get('/ajax/magasins/index',        [MagasinController::class,         'ajaxIndex'])->name('ajax.magasins.index');
    Route::get('/ajax/categories/index',      [CategorieController::class,       'ajaxIndex'])->name('ajax.categories.index');
    Route::get('/ajax/categories/{id}',       [CategorieController::class,       'ajaxShow'])->name('ajax.categories.show');
    Route::get('/ajax/fournisseurs/index',    [FournisseurController::class,     'ajaxIndex'])->name('ajax.fournisseurs.index');
    Route::get('/ajax/approvisionnements',    [ApprovisionnementController::class,'ajaxIndex'])->name('ajax.appros.index');
    Route::get('/ajax/transferts',            [TransfertController::class,       'ajaxIndex'])->name('ajax.transferts.index');
});
