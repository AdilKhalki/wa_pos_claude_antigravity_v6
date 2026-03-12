<?php

namespace Database\Seeders;

use App\Models\Agence;
use App\Models\Depot;
use App\Models\Societe;
use Illuminate\Database\Seeder;

class SocieteSeeder extends Seeder
{
    public function run(): void
    {
        $societe = Societe::create([
            'nom'            => 'Ma Société',
            'raison_sociale' => 'Ma Société SARL',
            'siret'          => '12345678901234',
            'tva_intra'      => 'FR12123456789',
            'adresse'        => '1 rue de la Paix',
            'code_postal'    => '75001',
            'ville'          => 'Paris',
            'pays'           => 'FR',
            'telephone'      => '01 23 45 67 89',
            'email'          => 'contact@masociete.fr',
            'devise'         => 'EUR',
            'symbole_devise' => '€',
            'pied_facture'   => 'Merci de votre confiance. SARL au capital de 10 000 €.',
            'actif'          => true,
        ]);

        $agence = Agence::create([
            'societe_id' => $societe->id,
            'code'       => 'SIEGE',
            'nom'        => 'Siège social',
            'adresse'    => '1 rue de la Paix',
            'code_postal' => '75001',
            'ville'      => 'Paris',
            'telephone'  => '01 23 45 67 89',
            'email'      => 'contact@masociete.fr',
            'actif'      => true,
        ]);

        Depot::create([
            'agence_id'    => $agence->id,
            'code'         => 'DEP-PRINCIPAL',
            'nom'          => 'Dépôt principal',
            'adresse'      => '1 rue de la Paix, 75001 Paris',
            'est_principal' => true,
            'actif'        => true,
        ]);
    }
}
