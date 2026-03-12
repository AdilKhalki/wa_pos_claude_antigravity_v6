<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ─── Permissions ──────────────────────────────────────────────────
        $permissions = [
            // Référentiels
            'clients.view', 'clients.create', 'clients.edit', 'clients.delete',
            'fournisseurs.view', 'fournisseurs.create', 'fournisseurs.edit', 'fournisseurs.delete',
            'articles.view', 'articles.create', 'articles.edit', 'articles.delete',
            'categories.manage', 'unites.manage', 'taxes.manage',

            // Ventes
            'devis.view', 'devis.create', 'devis.edit', 'devis.delete', 'devis.send',
            'commandes_clients.view', 'commandes_clients.create', 'commandes_clients.edit',
            'bons_livraison.view', 'bons_livraison.create', 'bons_livraison.edit', 'bons_livraison.validate',
            'factures_clients.view', 'factures_clients.create', 'factures_clients.edit', 'factures_clients.validate',
            'avoirs_clients.view', 'avoirs_clients.create',
            'reglements_clients.view', 'reglements_clients.create',

            // Achats
            'commandes_fournisseurs.view', 'commandes_fournisseurs.create', 'commandes_fournisseurs.edit',
            'bons_reception.view', 'bons_reception.create', 'bons_reception.edit', 'bons_reception.validate',
            'factures_fournisseurs.view', 'factures_fournisseurs.create',
            'reglements_fournisseurs.view', 'reglements_fournisseurs.create',

            // Stock
            'stock.view', 'stock.mouvements.view', 'stock.transferts', 'inventaires.view',
            'inventaires.create', 'inventaires.validate',

            // Trésorerie
            'caisses.view', 'caisses.manage', 'banques.view', 'banques.manage',

            // Administration
            'administrer', 'users.manage', 'roles.manage', 'logs.view', 'parametres.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // ─── Rôles ─────────────────────────────────────────────────────────
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdmin->givePermissionTo(Permission::all());

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->givePermissionTo(Permission::whereNotIn('name', ['roles.manage'])->get());

        $commercial = Role::firstOrCreate(['name' => 'commercial']);
        $commercial->givePermissionTo([
            'clients.view', 'clients.create', 'clients.edit',
            'devis.view', 'devis.create', 'devis.edit', 'devis.send',
            'commandes_clients.view', 'commandes_clients.create', 'commandes_clients.edit',
            'bons_livraison.view', 'factures_clients.view', 'factures_clients.create',
            'avoirs_clients.view', 'avoirs_clients.create',
            'reglements_clients.view', 'reglements_clients.create',
            'articles.view', 'stock.view',
        ]);

        $magasinier = Role::firstOrCreate(['name' => 'magasinier']);
        $magasinier->givePermissionTo([
            'bons_livraison.view', 'bons_livraison.create', 'bons_livraison.edit', 'bons_livraison.validate',
            'bons_reception.view', 'bons_reception.create', 'bons_reception.edit', 'bons_reception.validate',
            'stock.view', 'stock.mouvements.view', 'stock.transferts',
            'inventaires.view', 'inventaires.create', 'inventaires.validate',
            'articles.view',
        ]);

        $comptable = Role::firstOrCreate(['name' => 'comptable']);
        $comptable->givePermissionTo([
            'clients.view', 'fournisseurs.view',
            'factures_clients.view', 'factures_clients.validate',
            'avoirs_clients.view', 'avoirs_clients.create',
            'reglements_clients.view', 'reglements_clients.create',
            'factures_fournisseurs.view', 'factures_fournisseurs.create',
            'reglements_fournisseurs.view', 'reglements_fournisseurs.create',
            'caisses.view', 'caisses.manage', 'banques.view', 'banques.manage',
            'logs.view',
        ]);

        $acheteur = Role::firstOrCreate(['name' => 'acheteur']);
        $acheteur->givePermissionTo([
            'fournisseurs.view', 'fournisseurs.create', 'fournisseurs.edit',
            'articles.view', 'articles.create', 'articles.edit',
            'commandes_fournisseurs.view', 'commandes_fournisseurs.create', 'commandes_fournisseurs.edit',
            'bons_reception.view', 'bons_reception.create', 'bons_reception.edit', 'bons_reception.validate',
            'factures_fournisseurs.view', 'factures_fournisseurs.create',
            'stock.view', 'stock.mouvements.view',
        ]);

        $consultant = Role::firstOrCreate(['name' => 'consultant']);
        $consultant->givePermissionTo([
            'clients.view', 'fournisseurs.view', 'articles.view',
            'devis.view', 'commandes_clients.view', 'bons_livraison.view',
            'factures_clients.view', 'avoirs_clients.view', 'reglements_clients.view',
            'commandes_fournisseurs.view', 'bons_reception.view', 'factures_fournisseurs.view',
            'stock.view', 'stock.mouvements.view', 'inventaires.view',
            'caisses.view', 'banques.view', 'logs.view',
        ]);
    }
}
