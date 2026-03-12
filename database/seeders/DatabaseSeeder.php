<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SocieteSeeder::class,          // 1. Société + Agence + Dépôt
            RolesPermissionsSeeder::class, // 2. Rôles et permissions Spatie
            UsersSeeder::class,            // 3. Utilisateurs
            ReferentielsSeeder::class,     // 4. Taxes, Unités, Catégories, Modes règlement, Caisses, Banques, Séquences
        ]);
    }
}
