<?php

namespace Database\Seeders;

use App\Models\Agence;
use App\Models\Depot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        $agence = Agence::first();
        $depot  = Depot::first();

        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@masociete.fr'],
            [
                'name'       => 'Super Administrateur',
                'password'   => Hash::make('password'),
                'agence_id'  => $agence?->id,
                'depot_id'   => $depot?->id,
                'actif'      => true,
            ]
        );
        $superAdmin->assignRole('super_admin');

        $commercial = User::firstOrCreate(
            ['email' => 'commercial@masociete.fr'],
            [
                'name'       => 'Jean Commercial',
                'password'   => Hash::make('password'),
                'agence_id'  => $agence?->id,
                'depot_id'   => $depot?->id,
                'actif'      => true,
            ]
        );
        $commercial->assignRole('commercial');

        $magasinier = User::firstOrCreate(
            ['email' => 'magasinier@masociete.fr'],
            [
                'name'       => 'Pierre Magasinier',
                'password'   => Hash::make('password'),
                'agence_id'  => $agence?->id,
                'depot_id'   => $depot?->id,
                'actif'      => true,
            ]
        );
        $magasinier->assignRole('magasinier');

        $comptable = User::firstOrCreate(
            ['email' => 'comptable@masociete.fr'],
            [
                'name'       => 'Marie Comptable',
                'password'   => Hash::make('password'),
                'agence_id'  => $agence?->id,
                'actif'      => true,
            ]
        );
        $comptable->assignRole('comptable');
    }
}
