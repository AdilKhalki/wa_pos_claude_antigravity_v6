<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('dashboard', \App\Http\Controllers\DashboardController::class)->name('dashboard');

    // ─── VENTES ────────────────────────────────────────────────────────────────
    Route::prefix('ventes')->name('ventes.')->group(function () {
        Volt::route('devis', 'ventes.devis.index')->name('devis.index');
        Volt::route('devis/creer', 'ventes.devis.form')->name('devis.create');
        Volt::route('devis/{id}', 'ventes.devis.show')->name('devis.show');
        Volt::route('devis/{id}/modifier', 'ventes.devis.form')->name('devis.form');

        Volt::route('commandes', 'ventes.commandes.index')->name('commandes.index');
        Volt::route('commandes/creer', 'ventes.commandes.form')->name('commandes.create');
        Volt::route('commandes/{id}', 'ventes.commandes.show')->name('commandes.show');
        Volt::route('commandes/{id}/modifier', 'ventes.commandes.form')->name('commandes.form');

        Volt::route('bons-livraison', 'ventes.bons-livraison.index')->name('bons-livraison.index');
        Volt::route('bons-livraison/creer', 'ventes.bons-livraison.form')->name('bons-livraison.create');
        Volt::route('bons-livraison/{id}', 'ventes.bons-livraison.show')->name('bons-livraison.show');
        Volt::route('bons-livraison/{id}/modifier', 'ventes.bons-livraison.form')->name('bons-livraison.form');

        Volt::route('factures', 'ventes.factures.index')->name('factures.index');
        Volt::route('factures/creer', 'ventes.factures.form')->name('factures.create');
        Volt::route('factures/{id}', 'ventes.factures.show')->name('factures.show');
        Volt::route('factures/{id}/modifier', 'ventes.factures.form')->name('factures.form');

        Volt::route('avoirs', 'ventes.avoirs.index')->name('avoirs.index');
        Volt::route('avoirs/creer', 'ventes.avoirs.form')->name('avoirs.create');
        Volt::route('avoirs/{id}', 'ventes.avoirs.show')->name('avoirs.show');
        Volt::route('avoirs/{id}/modifier', 'ventes.avoirs.form')->name('avoirs.form');

        Volt::route('reglements', 'ventes.reglements.index')->name('reglements.index');
        Volt::route('reglements/creer', 'ventes.reglements.form')->name('reglements.create');
        Volt::route('reglements/{id}', 'ventes.reglements.show')->name('reglements.show');
        Volt::route('reglements/{id}/modifier', 'ventes.reglements.form')->name('reglements.form');
    });

    // ─── ACHATS ────────────────────────────────────────────────────────────────
    Route::prefix('achats')->name('achats.')->group(function () {
        Volt::route('commandes', 'achats.commandes.index')->name('commandes.index');
        Volt::route('commandes/creer', 'achats.commandes.form')->name('commandes.create');
        Volt::route('commandes/{id}', 'achats.commandes.show')->name('commandes.show');
        Volt::route('commandes/{id}/modifier', 'achats.commandes.form')->name('commandes.form');

        Volt::route('bons-reception', 'achats.bons-reception.index')->name('bons-reception.index');
        Volt::route('bons-reception/creer', 'achats.bons-reception.form')->name('bons-reception.create');
        Volt::route('bons-reception/{id}', 'achats.bons-reception.show')->name('bons-reception.show');
        Volt::route('bons-reception/{id}/modifier', 'achats.bons-reception.form')->name('bons-reception.form');

        Volt::route('factures', 'achats.factures.index')->name('factures.index');
        Volt::route('factures/creer', 'achats.factures.form')->name('factures.create');
        Volt::route('factures/{id}', 'achats.factures.show')->name('factures.show');
        Volt::route('factures/{id}/modifier', 'achats.factures.form')->name('factures.form');

        Volt::route('reglements', 'achats.reglements.index')->name('reglements.index');
        Volt::route('reglements/creer', 'achats.reglements.form')->name('reglements.create');
        Volt::route('reglements/{id}', 'achats.reglements.show')->name('reglements.show');
        Volt::route('reglements/{id}/modifier', 'achats.reglements.form')->name('reglements.form');
    });

    // ─── STOCK ─────────────────────────────────────────────────────────────────
    Route::prefix('stock')->name('stock.')->group(function () {
        Volt::route('/', 'stock.index')->name('index');
        Volt::route('mouvements', 'stock.mouvements')->name('mouvements');
        Volt::route('transferts', 'stock.transferts')->name('transferts');
        Volt::route('inventaires', 'stock.inventaires.index')->name('inventaires.index');
        Volt::route('inventaires/creer', 'stock.inventaires.form')->name('inventaires.create');
        Volt::route('inventaires/{id}', 'stock.inventaires.show')->name('inventaires.show');
        Volt::route('inventaires/{id}/modifier', 'stock.inventaires.form')->name('inventaires.form');
    });

    // ─── TRÉSORERIE ────────────────────────────────────────────────────────────
    Route::prefix('tresorerie')->name('tresorerie.')->group(function () {
        Volt::route('caisses', 'tresorerie.caisses.index')->name('caisses.index');
        Volt::route('caisses/{id}', 'tresorerie.caisses.show')->name('caisses.show');
        Volt::route('caisses/{id}/mouvements', 'tresorerie.caisses.form')->name('caisses.form');

        Volt::route('banques', 'tresorerie.banques.index')->name('banques.index');
        Volt::route('banques/{id}', 'tresorerie.banques.show')->name('banques.show');
        Volt::route('banques/{id}/mouvements', 'tresorerie.banques.form')->name('banques.form');
    });

    // ─── RÉFÉRENTIELS ──────────────────────────────────────────────────────────
    Route::prefix('referentiels')->name('referentiels.')->group(function () {
        Volt::route('clients', 'referentiels.clients.index')->name('clients.index');
        Volt::route('clients/creer', 'referentiels.clients.form')->name('clients.create');
        Volt::route('clients/{id}', 'referentiels.clients.show')->name('clients.show');
        Volt::route('clients/{id}/modifier', 'referentiels.clients.form')->name('clients.form');

        Volt::route('fournisseurs', 'referentiels.fournisseurs.index')->name('fournisseurs.index');
        Volt::route('fournisseurs/creer', 'referentiels.fournisseurs.form')->name('fournisseurs.create');
        Volt::route('fournisseurs/{id}', 'referentiels.fournisseurs.show')->name('fournisseurs.show');
        Volt::route('fournisseurs/{id}/modifier', 'referentiels.fournisseurs.form')->name('fournisseurs.form');

        Volt::route('articles', 'referentiels.articles.index')->name('articles.index');
        Volt::route('articles/creer', 'referentiels.articles.form')->name('articles.create');
        Volt::route('articles/{id}', 'referentiels.articles.show')->name('articles.show');
        Volt::route('articles/{id}/modifier', 'referentiels.articles.form')->name('articles.form');

        Volt::route('categories', 'referentiels.categories.index')->name('categories.index');
        Volt::route('unites', 'referentiels.unites.index')->name('unites.index');
        Volt::route('taxes', 'referentiels.taxes.index')->name('taxes.index');
    });

    // ─── ADMINISTRATION ────────────────────────────────────────────────────────
    Route::prefix('admin')->name('admin.')->middleware('can:administrer')->group(function () {
        Volt::route('utilisateurs', 'admin.users.index')->name('users.index');
        Volt::route('utilisateurs/creer', 'admin.users.form')->name('users.create');
        Volt::route('utilisateurs/{user}/modifier', 'admin.users.form')->name('users.form');

        Volt::route('roles', 'admin.roles.index')->name('roles.index');
        Volt::route('journal', 'admin.logs.index')->name('logs.index');
        Volt::route('parametres', 'admin.parametres')->name('parametres');
    });

    // ─── RAPPORTS ──────────────────────────────────────────────────────────────
    Route::prefix('rapports')->name('rapports.')->group(function () {
        Volt::route('achats',          'rapports.achats')->name('achats');
        Volt::route('ventes',          'rapports.ventes')->name('ventes');
        Volt::route('bons-livraison',  'rapports.bons-livraison')->name('bons-livraison');
        Volt::route('clients',         'rapports.clients')->name('clients');
        Volt::route('fournisseurs',    'rapports.fournisseurs')->name('fournisseurs');
        Volt::route('factures',        'rapports.factures')->name('factures');
        Volt::route('stock',           'rapports.stock')->name('stock');
        Volt::route('croises',         'rapports.croises')->name('croises');
    });

    // ─── PDF ────────────────────────────────────────────────────────────────────
    Route::get('pdf/facture/{facture}',     [\App\Http\Controllers\PdfController::class, 'facture'])->name('ventes.factures.pdf');
    Route::get('pdf/devis/{devis}',         [\App\Http\Controllers\PdfController::class, 'devis'])->name('ventes.devis.pdf');
    Route::get('pdf/bon-livraison/{bl}',    [\App\Http\Controllers\PdfController::class, 'bonLivraison'])->name('ventes.bons-livraison.pdf');
    Route::get('pdf/commande/{commande}',   [\App\Http\Controllers\PdfController::class, 'commande'])->name('ventes.commandes.pdf');
    Route::get('pdf/avoir/{avoir}',         [\App\Http\Controllers\PdfController::class, 'avoir'])->name('ventes.avoirs.pdf');
});

require __DIR__.'/settings.php';
