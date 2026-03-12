<?php

namespace Database\Seeders;

use App\Models\Banque;
use App\Models\Caisse;
use App\Models\Categorie;
use App\Models\DocumentSequence;
use App\Models\Marque;
use App\Models\ModeReglement;
use App\Models\Taxe;
use App\Models\Unite;
use Illuminate\Database\Seeder;

class ReferentielsSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Taxes ─────────────────────────────────────────────────────────
        Taxe::insert([
            ['code' => 'TVA0',   'nom' => 'Exonéré (0%)',     'taux' => 0,    'est_defaut' => false, 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'TVA55',  'nom' => 'TVA réduite (5,5%)', 'taux' => 5.5, 'est_defaut' => false, 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'TVA10',  'nom' => 'TVA intermédiaire (10%)', 'taux' => 10, 'est_defaut' => false, 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'TVA20',  'nom' => 'TVA normale (20%)', 'taux' => 20,  'est_defaut' => true,  'actif' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ─── Unités ────────────────────────────────────────────────────────
        Unite::insert([
            ['code' => 'U',    'nom' => 'Unité',    'symbole' => 'u',   'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'KG',   'nom' => 'Kilogramme', 'symbole' => 'kg', 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'L',    'nom' => 'Litre',    'symbole' => 'L',   'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'M',    'nom' => 'Mètre',    'symbole' => 'm',   'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'M2',   'nom' => 'Mètre carré', 'symbole' => 'm²', 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'HEURE', 'nom' => 'Heure',   'symbole' => 'h',   'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'JOUR', 'nom' => 'Jour',     'symbole' => 'j',   'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'FORFAIT', 'nom' => 'Forfait', 'symbole' => 'fft', 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ─── Catégories ────────────────────────────────────────────────────
        $cat1 = Categorie::create(['code' => 'PROD', 'nom' => 'Produits', 'actif' => true]);
        $cat2 = Categorie::create(['code' => 'SERV', 'nom' => 'Services', 'actif' => true]);
        Categorie::create(['code' => 'PROD-INFO', 'nom' => 'Informatique', 'parent_id' => $cat1->id, 'actif' => true]);
        Categorie::create(['code' => 'PROD-ELECT', 'nom' => 'Électronique', 'parent_id' => $cat1->id, 'actif' => true]);
        Categorie::create(['code' => 'SERV-MAINT', 'nom' => 'Maintenance', 'parent_id' => $cat2->id, 'actif' => true]);
        Categorie::create(['code' => 'SERV-FORM', 'nom' => 'Formation', 'parent_id' => $cat2->id, 'actif' => true]);

        // ─── Modes de règlement ────────────────────────────────────────────
        ModeReglement::insert([
            ['code' => 'ESP',   'nom' => 'Espèces',         'type' => 'especes',  'delai_jours' => 0,  'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'CHQ',   'nom' => 'Chèque',          'type' => 'cheque',   'delai_jours' => 0,  'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'VIR',   'nom' => 'Virement',        'type' => 'virement', 'delai_jours' => 0,  'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'CB',    'nom' => 'Carte bancaire',  'type' => 'carte',    'delai_jours' => 0,  'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '30J',   'nom' => '30 jours net',    'type' => 'virement', 'delai_jours' => 30, 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '45JFDM', 'nom' => '45 jours fin de mois', 'type' => 'virement', 'delai_jours' => 45, 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => '60J',   'nom' => '60 jours net',    'type' => 'virement', 'delai_jours' => 60, 'actif' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ─── Marques ───────────────────────────────────────────────────────
        Marque::insert([
            ['code' => 'GEN',   'nom' => 'Générique',  'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'APPLE', 'nom' => 'Apple',      'actif' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'SAMSUNG', 'nom' => 'Samsung',  'actif' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ─── Caisses ───────────────────────────────────────────────────────
        $agence = \App\Models\Agence::first();
        Caisse::create([
            'agence_id'    => $agence?->id,
            'code'         => 'CAISSE-01',
            'nom'          => 'Caisse principale',
            'solde_initial' => 0,
            'solde_actuel' => 0,
            'actif'        => true,
        ]);

        Banque::create([
            'agence_id'    => $agence?->id,
            'code'         => 'BNP-01',
            'nom'          => 'Compte BNP',
            'nom_banque'   => 'BNP Paribas',
            'solde_initial' => 0,
            'solde_actuel' => 0,
            'actif'        => true,
        ]);

        // ─── Séquences de documents ────────────────────────────────────────
        $annee = now()->year;
        $types = [
            ['type' => 'devis',                'prefix' => 'DEV'],
            ['type' => 'commande_client',      'prefix' => 'CC'],
            ['type' => 'bon_livraison',        'prefix' => 'BL'],
            ['type' => 'facture_client',       'prefix' => 'FC'],
            ['type' => 'avoir_client',         'prefix' => 'AC'],
            ['type' => 'commande_fournisseur', 'prefix' => 'CF'],
            ['type' => 'bon_reception',        'prefix' => 'BR'],
            ['type' => 'facture_fournisseur',  'prefix' => 'FF'],
            ['type' => 'reglement_client',     'prefix' => 'RC'],
            ['type' => 'reglement_fournisseur', 'prefix' => 'RF'],
            ['type' => 'inventaire',           'prefix' => 'INV'],
        ];

        foreach ($types as $seq) {
            DocumentSequence::firstOrCreate(
                ['type' => $seq['type'], 'annee' => $annee],
                ['prefix' => $seq['prefix'], 'dernier_numero' => 0, 'nb_chiffres' => 5]
            );
        }
    }
}
