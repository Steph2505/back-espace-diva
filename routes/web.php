<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TransfertController;
use App\Http\Controllers\VenteController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\ApprovisionnementController;
use App\Http\Controllers\MagasinController;
use App\Http\Controllers\UserController;

// ─── Auth publique ─────────────────────────────────────────────────────────────
Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Mot de passe oublié
Route::get('/password/forgot',          [PasswordResetController::class, 'showForgot'])->name('password.request');
Route::post('/password/forgot',         [PasswordResetController::class, 'sendResetLink'])->name('password.email');
Route::get('/password/reset/{token}',   [PasswordResetController::class, 'showReset'])->name('password.reset');
Route::post('/password/reset',          [PasswordResetController::class, 'resetPassword'])->name('password.update');

// ─── Routes protégées ──────────────────────────────────────────────────────────
Route::middleware(['auth', 'active', 'magasin.access'])->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Guide de style (catalogue des composants UI) — environnement local uniquement
    if (app()->environment('local')) {
        Route::view('/styleguide', 'styleguide')->name('styleguide');
    }

    // Profil utilisateur connecté
    Route::get('/profile',          [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile',          [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password',[ProfileController::class, 'changePassword'])->name('profile.password');

    // ─── Articles ─────────────────────────────────────────────────────────────
    Route::get('/articles',              [ArticleController::class, 'webIndex'])->name('articles.index');
    Route::get('/articles/create',       [ArticleController::class, 'webCreate'])->name('articles.create');
    Route::post('/articles',             [ArticleController::class, 'webStore'])->name('articles.store');
    Route::get('/articles/{id}/edit',    [ArticleController::class, 'webEdit'])->name('articles.edit');
    Route::put('/articles/{id}',         [ArticleController::class, 'webUpdate'])->name('articles.update');
    Route::delete('/articles/{id}',      [ArticleController::class, 'webDestroy'])->name('articles.destroy');

    // ─── Catégories ───────────────────────────────────────────────────────────
    Route::get('/categories',                           [CategorieController::class, 'webIndex'])->name('categories.index');
    Route::post('/categories',                          [CategorieController::class, 'webStore'])->name('categories.store');
    Route::put('/categories/{id}',                      [CategorieController::class, 'webUpdate'])->name('categories.update');
    Route::delete('/categories/{id}',                   [CategorieController::class, 'webDestroy'])->name('categories.destroy');
    Route::post('/unites',                              [\App\Http\Controllers\UniteController::class, 'store'])->name('unites.store');
    Route::post('/type-stocks',                         [\App\Http\Controllers\TypeStockController::class, 'store'])->name('type_stocks.store');

    // ─── Stock ────────────────────────────────────────────────────────────────
    Route::get('/stock',                 [StockController::class, 'index'])->name('stock.index');
    Route::get('/stock/print',           [StockController::class, 'print'])->name('stock.print');
    Route::get('/stock/mouvements',      [StockController::class, 'mouvements'])->name('stock.mouvements');
    Route::post('/stock/ajustement',     [StockController::class, 'ajustement'])->name('stock.ajustement');

    // ─── Transferts inter-magasins ────────────────────────────────────────────
    Route::get('/transferts',            [TransfertController::class, 'index'])->name('transferts.index');
    Route::get('/transferts/create',     [TransfertController::class, 'create'])->name('transferts.create');
    Route::post('/transferts',           [TransfertController::class, 'store'])->name('transferts.store');
    Route::get('/transferts/{id}',       [TransfertController::class, 'show'])->name('transferts.show');
    Route::post('/transferts/{id}/confirmer', [TransfertController::class, 'confirmer'])->name('transferts.confirmer');
    Route::post('/transferts/{id}/annuler',   [TransfertController::class, 'annuler'])->name('transferts.annuler');

    // ─── Ventes ───────────────────────────────────────────────────────────────
    Route::get('/ventes',                [VenteController::class, 'index'])->name('ventes.index');
    Route::get('/ventes/create',         [VenteController::class, 'create'])->name('ventes.create');
    Route::post('/ventes',               [VenteController::class, 'store'])->name('ventes.store');
    Route::get('/ventes/{id}',           [VenteController::class, 'show'])->name('ventes.show');
    Route::get('/ventes/{id}/print',     [VenteController::class, 'print'])->name('ventes.print');
    Route::post('/ventes/{id}/valider',  [VenteController::class, 'valider'])->name('ventes.valider');
    Route::post('/ventes/{id}/annuler',  [VenteController::class, 'annuler'])->name('ventes.annuler');
    Route::post('/ventes/{id}/paiement', [PaiementController::class, 'store'])->name('paiements.store');

    // ─── Clients ──────────────────────────────────────────────────────────────
    Route::get('/clients',               [ClientController::class, 'index'])->name('clients.index');
    Route::post('/clients',              [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/{id}',          [ClientController::class, 'show'])->name('clients.show');
    Route::get('/clients/{id}/print',    [ClientController::class, 'print'])->name('clients.print');
    Route::put('/clients/{id}',          [ClientController::class, 'update'])->name('clients.update');
    Route::delete('/clients/{id}',       [ClientController::class, 'destroy'])->name('clients.destroy');

    // ─── Fournisseurs ─────────────────────────────────────────────────────────
    Route::get('/fournisseurs',          [FournisseurController::class, 'index'])->name('fournisseurs.index');
    Route::post('/fournisseurs',         [FournisseurController::class, 'store'])->name('fournisseurs.store');
    Route::put('/fournisseurs/{id}',     [FournisseurController::class, 'update'])->name('fournisseurs.update');
    Route::delete('/fournisseurs/{id}',  [FournisseurController::class, 'destroy'])->name('fournisseurs.destroy');

    // ─── Approvisionnements ───────────────────────────────────────────────────
    Route::get('/approvisionnements',             [ApprovisionnementController::class, 'index'])->name('approvisionnements.index');
    Route::get('/approvisionnements/create',      [ApprovisionnementController::class, 'create'])->name('approvisionnements.create');
    Route::post('/approvisionnements',            [ApprovisionnementController::class, 'store'])->name('approvisionnements.store');
    Route::get('/approvisionnements/{id}',        [ApprovisionnementController::class, 'show'])->name('approvisionnements.show');
    Route::post('/approvisionnements/{id}/recevoir', [ApprovisionnementController::class, 'recevoir'])->name('approvisionnements.recevoir');

    // ─── Magasins (admin/super_admin seulement) ───────────────────────────────
    Route::middleware('role:super_admin,admin')->group(function () {
        Route::get('/magasins',          [MagasinController::class, 'webIndex'])->name('magasins.index');
        Route::post('/magasins',         [MagasinController::class, 'webStore'])->name('magasins.store');
        Route::put('/magasins/{id}',     [MagasinController::class, 'webUpdate'])->name('magasins.update');
        Route::delete('/magasins/{id}',  [MagasinController::class, 'webDestroy'])->name('magasins.destroy');
    });

    // ─── Utilisateurs (admin/super_admin seulement) ───────────────────────────
    Route::middleware('role:super_admin,admin')->group(function () {
        Route::get('/users',             [UserController::class, 'webIndex'])->name('users.index');
        Route::post('/users',            [UserController::class, 'webStore'])->name('users.store');
        Route::put('/users/{id}',        [UserController::class, 'webUpdate'])->name('users.update');
        Route::delete('/users/{id}',     [UserController::class, 'webDestroy'])->name('users.destroy');
        Route::patch('/users/{id}/status', [UserController::class, 'webChangeStatus'])->name('users.status');
    });
});
