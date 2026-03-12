<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\AvoirClient;
use App\Models\AvoirClientLigne;
use App\Models\BonLivraison;
use App\Models\BonLivraisonLigne;
use App\Models\BonReception;
use App\Models\BonReceptionLigne;
use App\Models\Caisse;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\CommandeClientLigne;
use App\Models\CommandeFournisseur;
use App\Models\CommandeFournisseurLigne;
use App\Models\FactureClient;
use App\Models\FactureClientLigne;
use App\Models\FactureFournisseur;
use App\Models\FactureFournisseurLigne;
use App\Models\Fournisseur;
use App\Models\MouvementCaisse;
use App\Models\ReglementClient;
use App\Models\ReglementClientAffectation;
use App\Models\ReglementFournisseur;
use App\Models\ReglementFournisseurAffectation;
use App\Models\Stock as StockArticle;
use App\Models\StockMouvement;
use App\Services\DocumentNumerotationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestDataSeeder extends Seeder
{
    private DocumentNumerotationService $num;
    private int $userId = 1;
    private int $agenceId = 1;
    private int $depotId = 1;
    private int $categorieId = 1;
    private int $uniteId = 1;
    private int $taxe20Id = 4;
    private int $taxe10Id = 3;
    private int $taxe0Id = 1;
    private int $modeVirement = 3;
    private int $modeEspeces = 1;
    private int $modeCB = 4;

    public function run(): void
    {
        $this->num = app(DocumentNumerotationService::class);

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // Truncate all test data tables before re-seeding
        $this->command->info('→ Nettoyage des données existantes...');
        DB::table('reglements_fournisseurs_affectations')->truncate();
        DB::table('reglements_clients_affectations')->truncate();
        DB::table('reglements_fournisseurs')->truncate();
        DB::table('reglements_clients')->truncate();
        DB::table('factures_fournisseurs_lignes')->truncate();
        DB::table('factures_fournisseurs')->truncate();
        DB::table('factures_clients_lignes')->truncate();
        DB::table('factures_clients')->truncate();
        DB::table('avoirs_clients_lignes')->truncate();
        DB::table('avoirs_clients')->truncate();
        DB::table('bons_reception_lignes')->truncate();
        DB::table('bons_reception')->truncate();
        DB::table('bons_livraison_lignes')->truncate();
        DB::table('bons_livraison')->truncate();
        DB::table('commandes_fournisseurs_lignes')->truncate();
        DB::table('commandes_fournisseurs')->truncate();
        DB::table('commandes_clients_lignes')->truncate();
        DB::table('commandes_clients')->truncate();
        DB::table('devis_lignes')->truncate();
        DB::table('devis')->truncate();
        DB::table('mouvements_caisse')->truncate();
        DB::table('stock_mouvements')->truncate();
        DB::table('stocks')->truncate();
        DB::table('articles')->truncate();
        DB::table('clients')->truncate();
        DB::table('fournisseurs')->truncate();
        // Reset document sequences for test data
        DB::table('document_sequences')->update(['dernier_numero' => 0]);

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->command->info('→ Clients...');
        $clients = $this->seedClients();

        $this->command->info('→ Fournisseurs...');
        $fournisseurs = $this->seedFournisseurs();

        $this->command->info('→ Articles...');
        $articles = $this->seedArticles();

        $this->command->info('→ Stock initial...');
        $this->seedStockInitial($articles);

        $this->command->info('→ Devis...');
        $this->seedDevis($clients, $articles);

        $this->command->info('→ Commandes + BL + Factures + Règlements clients...');
        $this->seedVentesCycle($clients, $articles);

        $this->command->info('→ Avoirs clients...');
        $this->seedAvoirs($clients, $articles);

        $this->command->info('→ Achats (CF + BR + FF + RF)...');
        $this->seedAchatsCycle($fournisseurs, $articles);

        $this->command->info('→ Mouvements caisse...');
        $this->seedMouvementsCaisse();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->command->info('✅ TestDataSeeder terminé !');
    }

    // ─────────────────────────────────────────────────────────────
    // CLIENTS
    // ─────────────────────────────────────────────────────────────
    private function seedClients(): array
    {
        $data = [
            ['type'=>'entreprise','nom'=>'Tech Solutions','raison_sociale'=>'Tech Solutions SARL','ville'=>'Paris','email'=>'contact@techsolutions.fr','telephone'=>'0123456789'],
            ['type'=>'entreprise','nom'=>'Innova Group','raison_sociale'=>'Innova Group SAS','ville'=>'Lyon','email'=>'info@innovagroup.fr','telephone'=>'0456789012'],
            ['type'=>'entreprise','nom'=>'Digital Factory','raison_sociale'=>'Digital Factory SA','ville'=>'Bordeaux','email'=>'hello@digitalfactory.fr','telephone'=>'0567890123'],
            ['type'=>'entreprise','nom'=>'Nexus Corp','raison_sociale'=>'Nexus Corp SAS','ville'=>'Marseille','email'=>'nexus@nexuscorp.fr','telephone'=>'0678901234'],
            ['type'=>'entreprise','nom'=>'Alpha Services','raison_sociale'=>'Alpha Services EURL','ville'=>'Toulouse','email'=>'alpha@alphaservices.fr','telephone'=>'0789012345'],
            ['type'=>'entreprise','nom'=>'Beta Systèmes','raison_sociale'=>'Beta Systèmes SA','ville'=>'Nantes','email'=>'contact@betasystemes.fr','telephone'=>'0890123456'],
            ['type'=>'entreprise','nom'=>'Gamma Tech','raison_sociale'=>'Gamma Tech SAS','ville'=>'Strasbourg','email'=>'info@gammatech.fr','telephone'=>'0901234567'],
            ['type'=>'entreprise','nom'=>'Delta Consulting','raison_sociale'=>'Delta Consulting SARL','ville'=>'Lille','email'=>'delta@deltaconsulting.fr','telephone'=>'0112345678'],
            ['type'=>'entreprise','nom'=>'Epsilon Digital','raison_sociale'=>'Epsilon Digital SAS','ville'=>'Rennes','email'=>'epsilon@epsilondigital.fr','telephone'=>'0223456789'],
            ['type'=>'entreprise','nom'=>'Zeta Network','raison_sociale'=>'Zeta Network SA','ville'=>'Nice','email'=>'zeta@zetanetwork.fr','telephone'=>'0334567890'],
            ['type'=>'entreprise','nom'=>'Eta Solutions','raison_sociale'=>'Eta Solutions SARL','ville'=>'Montpellier','email'=>'eta@etasolutions.fr','telephone'=>'0445678901'],
            ['type'=>'entreprise','nom'=>'Theta Informatique','raison_sociale'=>'Theta Informatique SAS','ville'=>'Grenoble','email'=>'theta@theta-info.fr','telephone'=>'0556789012'],
            ['type'=>'entreprise','nom'=>'Iota Systems','raison_sociale'=>'Iota Systems EURL','ville'=>'Dijon','email'=>'iota@iotasystems.fr','telephone'=>'0667890123'],
            ['type'=>'entreprise','nom'=>'Kappa Conseil','raison_sociale'=>'Kappa Conseil SA','ville'=>'Reims','email'=>'kappa@kappaconseil.fr','telephone'=>'0778901234'],
            ['type'=>'entreprise','nom'=>'Lambda Tech','raison_sociale'=>'Lambda Tech SAS','ville'=>'Toulon','email'=>'lambda@lambdatech.fr','telephone'=>'0889012345'],
            ['type'=>'particulier','nom'=>'Martin','prenom'=>'Jean','ville'=>'Paris','email'=>'jean.martin@email.fr','telephone'=>'0611223344'],
            ['type'=>'particulier','nom'=>'Dupont','prenom'=>'Marie','ville'=>'Lyon','email'=>'marie.dupont@email.fr','telephone'=>'0622334455'],
            ['type'=>'particulier','nom'=>'Bernard','prenom'=>'Pierre','ville'=>'Bordeaux','email'=>'pierre.bernard@email.fr','telephone'=>'0633445566'],
            ['type'=>'particulier','nom'=>'Thomas','prenom'=>'Sophie','ville'=>'Marseille','email'=>'sophie.thomas@email.fr','telephone'=>'0644556677'],
            ['type'=>'particulier','nom'=>'Robert','prenom'=>'Michel','ville'=>'Toulouse','email'=>'michel.robert@email.fr','telephone'=>'0655667788'],
        ];

        $clients = [];
        foreach ($data as $i => $row) {
            $code = 'CLI' . str_pad(Client::max('id') + 1 + $i, 4, '0', STR_PAD_LEFT);
            $clients[] = Client::create(array_merge([
                'code' => $code,
                'agence_id' => $this->agenceId,
                'mode_reglement_id' => [1,3,4,5][$i % 4],
                'adresse' => ($i+1).' Rue de la Paix',
                'code_postal' => '7500' . ($i % 10),
                'pays' => 'FR',
                'remise_pct' => [0, 2, 5, 0, 3][$i % 5],
                'delai_reglement' => [0, 30, 45, 60][$i % 4],
                'encours_max' => [5000, 10000, 20000, 50000][$i % 4],
                'actif' => true,
            ], $row));
        }
        return $clients;
    }

    // ─────────────────────────────────────────────────────────────
    // FOURNISSEURS
    // ─────────────────────────────────────────────────────────────
    private function seedFournisseurs(): array
    {
        $data = [
            ['nom'=>'Electro Supply','ville'=>'Paris','email'=>'contact@electrosupply.fr','telephone'=>'0123456000'],
            ['nom'=>'InfoParts Pro','ville'=>'Lyon','email'=>'info@infopartspro.fr','telephone'=>'0456789000'],
            ['nom'=>'TechImport','ville'=>'Bordeaux','email'=>'hello@techimport.fr','telephone'=>'0567890000'],
            ['nom'=>'Composants Plus','ville'=>'Marseille','email'=>'composants@composantsplus.fr','telephone'=>'0678901000'],
            ['nom'=>'DataDistrib','ville'=>'Nantes','email'=>'data@datadistrib.fr','telephone'=>'0789012000'],
            ['nom'=>'Hardware Net','ville'=>'Lille','email'=>'hardware@hardwarenet.fr','telephone'=>'0890123000'],
            ['nom'=>'SoftSource','ville'=>'Toulouse','email'=>'soft@softsource.fr','telephone'=>'0901234000'],
            ['nom'=>'CloudVendor','ville'=>'Strasbourg','email'=>'cloud@cloudvendor.fr','telephone'=>'0112345000'],
        ];

        $fournisseurs = [];
        foreach ($data as $i => $row) {
            $code = 'FOU' . str_pad(Fournisseur::max('id') + 1 + $i, 4, '0', STR_PAD_LEFT);
            $fournisseurs[] = Fournisseur::create(array_merge([
                'code' => $code,
                'agence_id' => $this->agenceId,
                'mode_reglement_id' => [3, 5, 6][$i % 3],
                'adresse' => ($i+1).' Avenue du Commerce',
                'code_postal' => '6900' . ($i % 10),
                'pays' => 'FR',
                'delai_livraison' => [30, 45, 60][$i % 3],
                'actif' => true,
            ], $row));
        }
        return $fournisseurs;
    }

    // ─────────────────────────────────────────────────────────────
    // ARTICLES
    // ─────────────────────────────────────────────────────────────
    private function seedArticles(): array
    {
        $articlesData = [
            // Informatique cat=3
            ['ref'=>'PC-001','des'=>'PC Bureau HP EliteDesk','pa'=>580,'pv'=>895,'cat'=>3,'uni'=>1,'tva'=>4,'stock_min'=>2,'stock_max'=>20],
            ['ref'=>'PC-002','des'=>'Laptop Dell Latitude 14"','pa'=>720,'pv'=>1100,'cat'=>3,'uni'=>1,'tva'=>4,'stock_min'=>2,'stock_max'=>15],
            ['ref'=>'PC-003','des'=>'MacBook Air M2 13"','pa'=>1050,'pv'=>1490,'cat'=>3,'uni'=>1,'tva'=>4,'stock_min'=>1,'stock_max'=>10],
            ['ref'=>'ECRAN-001','des'=>'Écran 27" 4K LG','pa'=>280,'pv'=>420,'cat'=>3,'uni'=>1,'tva'=>4,'stock_min'=>3,'stock_max'=>20],
            ['ref'=>'CLAV-001','des'=>'Clavier mécanique sans fil','pa'=>45,'pv'=>79,'cat'=>3,'uni'=>1,'tva'=>4,'stock_min'=>5,'stock_max'=>30],
            ['ref'=>'SOUR-001','des'=>'Souris ergonomique Logitech','pa'=>25,'pv'=>49,'cat'=>3,'uni'=>1,'tva'=>4,'stock_min'=>5,'stock_max'=>30],
            ['ref'=>'CASQ-001','des'=>'Casque audio Plantronics','pa'=>60,'pv'=>109,'cat'=>3,'uni'=>1,'tva'=>4,'stock_min'=>3,'stock_max'=>20],
            ['ref'=>'DISC-001','des'=>'Disque SSD 1To Samsung','pa'=>85,'pv'=>139,'cat'=>3,'uni'=>1,'tva'=>4,'stock_min'=>5,'stock_max'=>40],
            ['ref'=>'RAM-001','des'=>'RAM 16Go DDR5','pa'=>55,'pv'=>89,'cat'=>3,'uni'=>1,'tva'=>4,'stock_min'=>5,'stock_max'=>30],
            // Électronique cat=4
            ['ref'=>'IMP-001','des'=>'Imprimante laser HP LaserJet','pa'=>180,'pv'=>279,'cat'=>4,'uni'=>1,'tva'=>4,'stock_min'=>2,'stock_max'=>10],
            ['ref'=>'SCAN-001','des'=>'Scanner A4 double face','pa'=>90,'pv'=>149,'cat'=>4,'uni'=>1,'tva'=>4,'stock_min'=>1,'stock_max'=>8],
            ['ref'=>'PROJ-001','des'=>'Vidéoprojecteur Full HD','pa'=>350,'pv'=>549,'cat'=>4,'uni'=>1,'tva'=>4,'stock_min'=>1,'stock_max'=>5],
            ['ref'=>'WIFI-001','des'=>'Routeur WiFi 6 ASUS','pa'=>95,'pv'=>159,'cat'=>4,'uni'=>1,'tva'=>4,'stock_min'=>2,'stock_max'=>15],
            ['ref'=>'SWITCH-001','des'=>'Switch réseau 24 ports','pa'=>120,'pv'=>199,'cat'=>4,'uni'=>1,'tva'=>4,'stock_min'=>1,'stock_max'=>8],
            ['ref'=>'UPS-001','des'=>'Onduleur 1000VA APC','pa'=>130,'pv'=>199,'cat'=>4,'uni'=>1,'tva'=>4,'stock_min'=>2,'stock_max'=>10],
            // Maintenance cat=5
            ['ref'=>'MAINT-001','des'=>'Maintenance PC annuelle','pa'=>0,'pv'=>150,'cat'=>5,'uni'=>6,'tva'=>4,'est_service'=>true,'stock_min'=>0,'stock_max'=>0],
            ['ref'=>'MAINT-002','des'=>'Installation réseau','pa'=>0,'pv'=>280,'cat'=>5,'uni'=>6,'tva'=>4,'est_service'=>true,'stock_min'=>0,'stock_max'=>0],
            ['ref'=>'MAINT-003','des'=>'Dépannage informatique','pa'=>0,'pv'=>85,'cat'=>5,'uni'=>6,'tva'=>4,'est_service'=>true,'stock_min'=>0,'stock_max'=>0],
            // Formation cat=6
            ['ref'=>'FORM-001','des'=>'Formation Office 365 (1j)','pa'=>0,'pv'=>650,'cat'=>6,'uni'=>7,'tva'=>3,'est_service'=>true,'stock_min'=>0,'stock_max'=>0],
            ['ref'=>'FORM-002','des'=>'Formation Cybersécurité (2j)','pa'=>0,'pv'=>1200,'cat'=>6,'uni'=>7,'tva'=>3,'est_service'=>true,'stock_min'=>0,'stock_max'=>0],
            ['ref'=>'FORM-003','des'=>'Formation ERP (3j)','pa'=>0,'pv'=>1800,'cat'=>6,'uni'=>7,'tva'=>3,'est_service'=>true,'stock_min'=>0,'stock_max'=>0],
            // Produits divers cat=1
            ['ref'=>'CONS-001','des'=>'Câble USB-C 2m','pa'=>5,'pv'=>12,'cat'=>1,'uni'=>1,'tva'=>4,'stock_min'=>10,'stock_max'=>100],
            ['ref'=>'CONS-002','des'=>'Câble HDMI 3m','pa'=>7,'pv'=>15,'cat'=>1,'uni'=>1,'tva'=>4,'stock_min'=>10,'stock_max'=>100],
            ['ref'=>'CONS-003','des'=>'Multiprise 6 prises parafoudre','pa'=>18,'pv'=>35,'cat'=>1,'uni'=>1,'tva'=>4,'stock_min'=>5,'stock_max'=>50],
            ['ref'=>'CONS-004','des'=>'Cartouche encre noire compatible','pa'=>8,'pv'=>18,'cat'=>1,'uni'=>1,'tva'=>4,'stock_min'=>10,'stock_max'=>60],
            ['ref'=>'CONS-005','des'=>'Papier A4 500 feuilles 80g','pa'=>4,'pv'=>9,'cat'=>1,'uni'=>1,'tva'=>4,'stock_min'=>20,'stock_max'=>200],
            ['ref'=>'CONS-006','des'=>'Nettoyant écran + lingettes','pa'=>3,'pv'=>8,'cat'=>1,'uni'=>1,'tva'=>4,'stock_min'=>10,'stock_max'=>80],
            // Services cat=2
            ['ref'=>'SERV-001','des'=>'Assistance téléphonique (h)','pa'=>0,'pv'=>45,'cat'=>2,'uni'=>6,'tva'=>4,'est_service'=>true,'stock_min'=>0,'stock_max'=>0],
            ['ref'=>'SERV-002','des'=>'Infogérance mensuelle','pa'=>0,'pv'=>350,'cat'=>2,'uni'=>8,'tva'=>4,'est_service'=>true,'stock_min'=>0,'stock_max'=>0],
            ['ref'=>'SERV-003','des'=>'Audit informatique','pa'=>0,'pv'=>890,'cat'=>2,'uni'=>8,'tva'=>4,'est_service'=>true,'stock_min'=>0,'stock_max'=>0],
        ];

        $taxeMap = [3 => 3, 4 => 4, 1 => 1];
        $articles = [];
        foreach ($articlesData as $row) {
            $pa = $row['pa'];
            $pv = $row['pv'];
            $tvaId = $row['tva'];
            $taux = match($tvaId) { 3 => 10, 4 => 20, default => 0 };
            $pvTtc = round($pv * (1 + $taux/100), 4);
            $estService = $row['est_service'] ?? false;

            $articles[] = Article::create([
                'reference'       => $row['ref'],
                'designation'     => $row['des'],
                'categorie_id'    => $row['cat'],
                'unite_id'        => $row['uni'],
                'taxe_id'         => $tvaId,
                'prix_achat_ht'   => $pa,
                'prix_vente_ht'   => $pv,
                'prix_vente_ttc'  => $pvTtc,
                'cout_moyen'      => $pa ?: $pv * 0.6,
                'stock_min'       => $row['stock_min'],
                'stock_max'       => $row['stock_max'],
                'stock_alerte'    => $row['stock_min'] * 1.5,
                'gestion_stock'   => !$estService,
                'est_service'     => $estService,
                'actif'           => true,
            ]);
        }
        return $articles;
    }

    // ─────────────────────────────────────────────────────────────
    // STOCK INITIAL
    // ─────────────────────────────────────────────────────────────
    private function seedStockInitial(array $articles): void
    {
        foreach ($articles as $article) {
            if (!$article->gestion_stock) continue;

            $qteInitiale = rand(5, 30);
            StockArticle::create([
                'article_id'    => $article->id,
                'depot_id'      => $this->depotId,
                'quantite'      => $qteInitiale,
                'cout_moyen'    => $article->prix_achat_ht,
            ]);

            $dateInit = now()->subMonths(6);
            StockMouvement::create([
                'article_id'     => $article->id,
                'depot_id'       => $this->depotId,
                'type'           => 'entree',
                'motif'          => 'Stock initial',
                'quantite'       => $qteInitiale,
                'cout_unitaire'  => $article->prix_achat_ht,
                'cout_total'     => round($qteInitiale * $article->prix_achat_ht, 4),
                'stock_avant'    => 0,
                'stock_apres'    => $qteInitiale,
                'document_numero'=> 'INIT-2026',
                'user_id'        => $this->userId,
                'date_mouvement' => $dateInit,
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────
    // DEVIS
    // ─────────────────────────────────────────────────────────────
    private function seedDevis(array $clients, array $articles): void
    {
        $statuts = ['brouillon','envoye','accepte','accepte','refuse','expire'];

        for ($i = 0; $i < 30; $i++) {
            $client = $clients[$i % count($clients)];
            $statut = $statuts[$i % count($statuts)];
            $date = now()->subDays(rand(10, 180));
            $lignes = $this->genererLignes($articles, rand(1, 4));
            $totaux = $this->calculerTotaux($lignes);

            $devis = DB::table('devis')->insertGetId([
                'numero'         => $this->num->generer('devis'),
                'client_id'      => $client->id,
                'user_id'        => $this->userId,
                'agence_id'      => $this->agenceId,
                'date_devis'     => $date->toDateString(),
                'date_validite'  => $date->copy()->addDays(30)->toDateString(),
                'statut'         => $statut,
                'total_ht'       => $totaux['ht'],
                'total_tva'      => $totaux['tva'],
                'total_ttc'      => $totaux['ttc'],
                'notes'          => null,
                'created_at'     => $date,
                'updated_at'     => $date,
            ]);

            foreach ($lignes as $ordre => $l) {
                DB::table('devis_lignes')->insert([
                    'devis_id'         => $devis,
                    'article_id'       => $l['article_id'],
                    'ordre'            => $ordre,
                    'designation'      => $l['designation'],
                    'quantite'         => $l['quantite'],
                    'prix_unitaire_ht' => $l['prix_unitaire_ht'],
                    'remise_pct'       => $l['remise_pct'],
                    'prix_net_ht'      => $l['prix_net_ht'],
                    'taux_tva'         => $l['taux_tva'],
                    'montant_tva'      => $l['montant_tva'],
                    'montant_ttc'      => $l['montant_ttc'],
                    'created_at'       => $date,
                    'updated_at'       => $date,
                ]);
            }
        }
    }

    // ─────────────────────────────────────────────────────────────
    // CYCLE VENTES : Commande → BL → Facture → Règlement
    // ─────────────────────────────────────────────────────────────
    private function seedVentesCycle(array $clients, array $articles): void
    {
        for ($i = 0; $i < 25; $i++) {
            $client = $clients[$i % count($clients)];
            $dateCmd = now()->subDays(rand(5, 170));
            $lignes = $this->genererLignes($articles, rand(1, 5));
            $totaux = $this->calculerTotaux($lignes);

            // ── Commande client
            $cmdId = DB::table('commandes_clients')->insertGetId([
                'numero'             => $this->num->generer('commande_client'),
                'client_id'          => $client->id,
                'user_id'            => $this->userId,
                'agence_id'          => $this->agenceId,
                'date_commande'      => $dateCmd->toDateString(),
                'date_livraison_souhaitee'=> $dateCmd->copy()->addDays(7)->toDateString(),
                'statut'             => 'livree',
                'total_ht'           => $totaux['ht'],
                'total_tva'          => $totaux['tva'],
                'total_ttc'          => $totaux['ttc'],
                'notes'              => null,
                'created_at'         => $dateCmd,
                'updated_at'         => $dateCmd,
            ]);

            foreach ($lignes as $ordre => $l) {
                DB::table('commandes_clients_lignes')->insert([
                    'commande_client_id' => $cmdId,
                    'article_id'         => $l['article_id'],
                    'ordre'              => $ordre,
                    'designation'        => $l['designation'],
                    'quantite'           => $l['quantite'],
                    'quantite_livree'    => $l['quantite'],
                    'prix_unitaire_ht'   => $l['prix_unitaire_ht'],
                    'remise_pct'         => $l['remise_pct'],
                    'prix_net_ht'        => $l['prix_net_ht'],
                    'taux_tva'           => $l['taux_tva'],
                    'montant_tva'        => $l['montant_tva'],
                    'montant_ttc'        => $l['montant_ttc'],
                    'created_at'         => $dateCmd,
                    'updated_at'         => $dateCmd,
                ]);
            }

            // ── Bon de livraison
            $dateBL = $dateCmd->copy()->addDays(rand(1, 5));
            $blId = DB::table('bons_livraison')->insertGetId([
                'numero'             => $this->num->generer('bon_livraison'),
                'commande_client_id' => $cmdId,
                'client_id'          => $client->id,
                'depot_id'           => $this->depotId,
                'user_id'            => $this->userId,
                'date_bl'            => $dateBL->toDateString(),
                'statut'             => 'facture',
                'total_ht'           => $totaux['ht'],
                'total_tva'          => $totaux['tva'],
                'total_ttc'          => $totaux['ttc'],
                'notes'              => null,
                'created_at'         => $dateBL,
                'updated_at'         => $dateBL,
            ]);

            foreach ($lignes as $ordre => $l) {
                DB::table('bons_livraison_lignes')->insert([
                    'bon_livraison_id'   => $blId,
                    'article_id'         => $l['article_id'],
                    'ordre'              => $ordre,
                    'designation'        => $l['designation'],
                    'quantite'           => $l['quantite'],
                    'prix_unitaire_ht'   => $l['prix_unitaire_ht'],
                    'remise_pct'         => $l['remise_pct'],
                    'prix_net_ht'        => $l['prix_net_ht'],
                    'taux_tva'           => $l['taux_tva'],
                    'montant_tva'        => $l['montant_tva'],
                    'montant_ttc'        => $l['montant_ttc'],
                    'created_at'         => $dateBL,
                    'updated_at'         => $dateBL,
                ]);
            }

            // ── Facture client
            $dateFF = $dateBL->copy()->addDays(rand(0, 3));
            $statutF = $i < 5 ? 'validee' : ($i < 10 ? 'partiellement_payee' : 'payee');
            $montantPaye = match($statutF) {
                'payee'             => $totaux['ttc'],
                'partiellement_payee' => round($totaux['ttc'] * 0.5, 2),
                default             => 0,
            };

            $factureId = DB::table('factures_clients')->insertGetId([
                'numero'          => $this->num->generer('facture_client'),
                'client_id'       => $client->id,
                'bon_livraison_id'=> $blId,
                'user_id'         => $this->userId,
                'agence_id'       => $this->agenceId,
                'date_facture'    => $dateFF->toDateString(),
                'date_echeance'   => $dateFF->copy()->addDays(30)->toDateString(),
                'statut'          => $statutF,
                'total_ht'        => $totaux['ht'],
                'total_tva'       => $totaux['tva'],
                'total_ttc'       => $totaux['ttc'],
                'montant_paye'    => $montantPaye,
                'montant_restant' => $totaux['ttc'] - $montantPaye,
                'notes'           => null,
                'created_at'      => $dateFF,
                'updated_at'      => $dateFF,
            ]);

            foreach ($lignes as $ordre => $l) {
                DB::table('factures_clients_lignes')->insert([
                    'facture_client_id'  => $factureId,
                    'article_id'         => $l['article_id'],
                    'ordre'              => $ordre,
                    'designation'        => $l['designation'],
                    'quantite'           => $l['quantite'],
                    'prix_unitaire_ht'   => $l['prix_unitaire_ht'],
                    'remise_pct'         => $l['remise_pct'],
                    'prix_net_ht'        => $l['prix_net_ht'],
                    'taux_tva'           => $l['taux_tva'],
                    'montant_tva'        => $l['montant_tva'],
                    'montant_ttc'        => $l['montant_ttc'],
                    'created_at'         => $dateFF,
                    'updated_at'         => $dateFF,
                ]);
            }

            // ── Règlement client si payé
            if ($montantPaye > 0) {
                $dateReg = $dateFF->copy()->addDays(rand(5, 25));
                $caisse = Caisse::first();
                $regId = DB::table('reglements_clients')->insertGetId([
                    'numero'      => $this->num->generer('reglement_client'),
                    'client_id'   => $client->id,
                    'user_id'     => $this->userId,
                    'caisse_id'   => $caisse?->id,
                    'banque_id'   => null,
                    'mode_reglement_id' => $this->modeCB,
                    'date_reglement'    => $dateReg->toDateString(),
                    'montant'           => $montantPaye,
                    'reference'         => 'REG-' . rand(10000, 99999),
                    'notes'             => null,
                    'created_at'        => $dateReg,
                    'updated_at'        => $dateReg,
                ]);

                DB::table('reglements_clients_affectations')->insert([
                    'reglement_client_id' => $regId,
                    'facture_client_id'   => $factureId,
                    'montant_affecte'     => $montantPaye,
                    'affecte_at'          => $dateReg,
                    'created_at'          => $dateReg,
                    'updated_at'          => $dateReg,
                ]);

                // Mouvement caisse
                if ($caisse) {
                    $soldeAvant = (float) $caisse->solde_actuel;
                    DB::table('mouvements_caisse')->insert([
                        'caisse_id'     => $caisse->id,
                        'user_id'       => $this->userId,
                        'type'          => 'encaissement',
                        'montant'       => $montantPaye,
                        'solde_avant'   => $soldeAvant,
                        'solde_apres'   => $soldeAvant + $montantPaye,
                        'libelle'       => 'Règlement '.$client->nom,
                        'date_mouvement'=> $dateReg->toDateString(),
                        'created_at'    => $dateReg,
                        'updated_at'    => $dateReg,
                    ]);
                    $caisse->increment('solde_actuel', $montantPaye);
                    $caisse->refresh();
                }
            }
        }
    }

    // ─────────────────────────────────────────────────────────────
    // AVOIRS
    // ─────────────────────────────────────────────────────────────
    private function seedAvoirs(array $clients, array $articles): void
    {
        for ($i = 0; $i < 5; $i++) {
            $client = $clients[$i % count($clients)];
            $date = now()->subDays(rand(5, 60));
            $lignes = $this->genererLignes($articles, rand(1, 2));
            $totaux = $this->calculerTotaux($lignes);

            $avoirId = DB::table('avoirs_clients')->insertGetId([
                'numero'       => $this->num->generer('avoir_client'),
                'client_id'    => $client->id,
                'user_id'      => $this->userId,
                'agence_id'    => $this->agenceId,
                'date_avoir'   => $date->toDateString(),
                'statut'       => 'valide',
                'motif'        => 'retour_marchandise',
                'total_ht'     => $totaux['ht'],
                'total_tva'    => $totaux['tva'],
                'total_ttc'    => $totaux['ttc'],
                'montant_affecte' => 0,
                'montant_restant' => $totaux['ttc'],
                'created_at'   => $date,
                'updated_at'   => $date,
            ]);

            foreach ($lignes as $ordre => $l) {
                DB::table('avoirs_clients_lignes')->insert([
                    'avoir_client_id'    => $avoirId,
                    'article_id'         => $l['article_id'],
                    'ordre'              => $ordre,
                    'designation'        => $l['designation'],
                    'quantite'           => $l['quantite'],
                    'prix_unitaire_ht'   => $l['prix_unitaire_ht'],
                    'remise_pct'         => $l['remise_pct'],
                    'prix_net_ht'        => $l['prix_net_ht'],
                    'taux_tva'           => $l['taux_tva'],
                    'montant_tva'        => $l['montant_tva'],
                    'montant_ttc'        => $l['montant_ttc'],
                    'created_at'         => $date,
                    'updated_at'         => $date,
                ]);
            }
        }
    }

    // ─────────────────────────────────────────────────────────────
    // CYCLE ACHATS : CF → BR → FF → RF
    // ─────────────────────────────────────────────────────────────
    private function seedAchatsCycle(array $fournisseurs, array $articles): void
    {
        $articlesPhysiques = array_filter($articles, fn($a) => $a->gestion_stock);
        $articlesPhysiques = array_values($articlesPhysiques);

        for ($i = 0; $i < 12; $i++) {
            $fournisseur = $fournisseurs[$i % count($fournisseurs)];
            $dateCmd = now()->subDays(rand(10, 150));
            $lignes = $this->genererLignesAchat($articlesPhysiques, rand(2, 5));
            $totaux = $this->calculerTotaux($lignes);

            // ── Commande fournisseur
            $cfId = DB::table('commandes_fournisseurs')->insertGetId([
                'numero'              => $this->num->generer('commande_fournisseur'),
                'fournisseur_id'      => $fournisseur->id,
                'user_id'             => $this->userId,
                'date_commande'       => $dateCmd->toDateString(),
                'date_livraison_prevue' => $dateCmd->copy()->addDays(7)->toDateString(),
                'statut'              => 'recue',
                'total_ht'            => $totaux['ht'],
                'total_tva'           => $totaux['tva'],
                'total_ttc'           => $totaux['ttc'],
                'notes'               => null,
                'created_at'          => $dateCmd,
                'updated_at'          => $dateCmd,
            ]);

            foreach ($lignes as $ordre => $l) {
                DB::table('commandes_fournisseurs_lignes')->insert([
                    'commande_fournisseur_id' => $cfId,
                    'article_id'              => $l['article_id'],
                    'ordre'                   => $ordre,
                    'designation'             => $l['designation'],
                    'quantite'                => $l['quantite'],
                    'quantite_recue'          => $l['quantite'],
                    'prix_unitaire_ht'        => $l['prix_unitaire_ht'],
                    'remise_pct'              => $l['remise_pct'],
                    'prix_net_ht'             => $l['prix_net_ht'],
                    'taux_tva'                => $l['taux_tva'],
                    'montant_tva'             => $l['montant_tva'],
                    'montant_ttc'             => $l['montant_ttc'],
                    'created_at'              => $dateCmd,
                    'updated_at'              => $dateCmd,
                ]);
            }

            // ── Bon de réception
            $dateBR = $dateCmd->copy()->addDays(rand(3, 7));
            $brId = DB::table('bons_reception')->insertGetId([
                'numero'                  => $this->num->generer('bon_reception'),
                'commande_fournisseur_id' => $cfId,
                'fournisseur_id'          => $fournisseur->id,
                'depot_id'                => $this->depotId,
                'user_id'                 => $this->userId,
                'date_br'                 => $dateBR->toDateString(),
                'statut'                  => 'facture',
                'total_ht'                => $totaux['ht'],
                'total_tva'               => $totaux['tva'],
                'total_ttc'               => $totaux['ttc'],
                'notes'                   => null,
                'created_at'              => $dateBR,
                'updated_at'              => $dateBR,
            ]);

            foreach ($lignes as $ordre => $l) {
                DB::table('bons_reception_lignes')->insert([
                    'bon_reception_id'   => $brId,
                    'article_id'         => $l['article_id'],
                    'ordre'              => $ordre,
                    'designation'        => $l['designation'],
                    'quantite'           => $l['quantite'],
                    'prix_unitaire_ht'   => $l['prix_unitaire_ht'],
                    'remise_pct'         => $l['remise_pct'],
                    'prix_net_ht'        => $l['prix_net_ht'],
                    'taux_tva'           => $l['taux_tva'],
                    'montant_tva'        => $l['montant_tva'],
                    'montant_ttc'        => $l['montant_ttc'],
                    'created_at'         => $dateBR,
                    'updated_at'         => $dateBR,
                ]);

                // Mise à jour stock
                $stock = StockArticle::where('article_id', $l['article_id'])->where('depot_id', $this->depotId)->first();
                $stockAvant = $stock ? (float) $stock->quantite : 0;
                if ($stock) {
                    $ancienneQte = $stock->quantite;
                    $ancienCmup = $stock->cout_moyen;
                    $nouvelleQte = $ancienneQte + $l['quantite'];
                    $nouveauCmup = $nouvelleQte > 0
                        ? round(($ancienneQte * $ancienCmup + $l['quantite'] * $l['prix_net_ht']) / $nouvelleQte, 4)
                        : $l['prix_net_ht'];
                    $stock->update(['quantite' => $nouvelleQte, 'cout_moyen' => $nouveauCmup]);
                }

                StockMouvement::create([
                    'article_id'     => $l['article_id'],
                    'depot_id'       => $this->depotId,
                    'type'           => 'entree',
                    'motif'          => 'Réception fournisseur',
                    'quantite'       => $l['quantite'],
                    'cout_unitaire'  => $l['prix_net_ht'],
                    'cout_total'     => round($l['quantite'] * $l['prix_net_ht'], 4),
                    'stock_avant'    => $stockAvant,
                    'stock_apres'    => $stockAvant + $l['quantite'],
                    'document_type'  => 'bon_reception',
                    'document_id'    => $brId,
                    'document_numero'=> 'BR-'.$brId,
                    'user_id'        => $this->userId,
                    'date_mouvement' => $dateBR,
                ]);
            }

            // ── Facture fournisseur
            $dateFF = $dateBR->copy()->addDays(rand(1, 5));
            $statutFF = $i < 3 ? 'validee' : ($i < 7 ? 'partiellement_payee' : 'payee');
            $montantPaye = match($statutFF) {
                'payee'               => $totaux['ttc'],
                'partiellement_payee' => round($totaux['ttc'] * 0.5, 2),
                default               => 0,
            };

            $ffId = DB::table('factures_fournisseurs')->insertGetId([
                'numero'            => $this->num->generer('facture_fournisseur'),
                'fournisseur_id'    => $fournisseur->id,
                'bon_reception_id'  => $brId,
                'user_id'           => $this->userId,
                'date_facture'      => $dateFF->toDateString(),
                'date_echeance'     => $dateFF->copy()->addDays(30)->toDateString(),
                'numero_fournisseur'=> 'FF-' . rand(10000, 99999),
                'statut'            => $statutFF,
                'total_ht'          => $totaux['ht'],
                'total_tva'         => $totaux['tva'],
                'total_ttc'         => $totaux['ttc'],
                'montant_paye'      => $montantPaye,
                'montant_restant'   => $totaux['ttc'] - $montantPaye,
                'notes'             => null,
                'created_at'        => $dateFF,
                'updated_at'        => $dateFF,
            ]);

            foreach ($lignes as $ordre => $l) {
                DB::table('factures_fournisseurs_lignes')->insert([
                    'facture_fournisseur_id' => $ffId,
                    'article_id'             => $l['article_id'],
                    'ordre'                  => $ordre,
                    'designation'            => $l['designation'],
                    'quantite'               => $l['quantite'],
                    'prix_unitaire_ht'       => $l['prix_unitaire_ht'],
                    'remise_pct'             => $l['remise_pct'],
                    'prix_net_ht'            => $l['prix_net_ht'],
                    'taux_tva'               => $l['taux_tva'],
                    'montant_tva'            => $l['montant_tva'],
                    'montant_ttc'            => $l['montant_ttc'],
                    'created_at'             => $dateFF,
                    'updated_at'             => $dateFF,
                ]);
            }

            // ── Règlement fournisseur
            if ($montantPaye > 0) {
                $dateReg = $dateFF->copy()->addDays(rand(5, 20));
                $rfId = DB::table('reglements_fournisseurs')->insertGetId([
                    'numero'              => $this->num->generer('reglement_fournisseur'),
                    'fournisseur_id'      => $fournisseur->id,
                    'user_id'             => $this->userId,
                    'caisse_id'           => null,
                    'banque_id'           => null,
                    'mode_reglement_id'   => $this->modeVirement,
                    'date_reglement'      => $dateReg->toDateString(),
                    'montant'             => $montantPaye,
                    'reference'           => 'VIR-' . rand(10000, 99999),
                    'notes'               => null,
                    'created_at'          => $dateReg,
                    'updated_at'          => $dateReg,
                ]);

                DB::table('reglements_fournisseurs_affectations')->insert([
                    'reglement_fournisseur_id' => $rfId,
                    'facture_fournisseur_id'   => $ffId,
                    'montant_affecte'           => $montantPaye,
                    'affecte_at'               => $dateReg,
                    'created_at'               => $dateReg,
                    'updated_at'               => $dateReg,
                ]);
            }
        }
    }

    // ─────────────────────────────────────────────────────────────
    // MOUVEMENTS CAISSE
    // ─────────────────────────────────────────────────────────────
    private function seedMouvementsCaisse(): void
    {
        $caisse = Caisse::first();
        if (!$caisse) return;

        $operations = [
            ['encaissement', 'Vente comptoir divers', 250],
            ['decaissement', 'Achat fournitures bureau', -85],
            ['encaissement', 'Règlement client Jean Martin', 450],
            ['decaissement', 'Frais livraison', -35],
            ['encaissement', 'Acompte commande', 1200],
            ['decaissement', 'Petite caisse atelier', -150],
            ['encaissement', 'Vente comptoir matériel', 380],
            ['decaissement', 'Remboursement client', -90],
        ];

        foreach ($operations as $idx => [$type, $libelle, $montant]) {
            $absMontant = abs($montant);
            $date = now()->subDays($idx * 10 + rand(1, 5));
            $soldeAvant = (float) $caisse->solde_actuel;
            $soldeApres = $type === 'encaissement' ? $soldeAvant + $absMontant : $soldeAvant - $absMontant;
            DB::table('mouvements_caisse')->insert([
                'caisse_id'      => $caisse->id,
                'user_id'        => $this->userId,
                'type'           => $type,
                'montant'        => $absMontant,
                'solde_avant'    => $soldeAvant,
                'solde_apres'    => $soldeApres,
                'libelle'        => $libelle,
                'date_mouvement' => $date->toDateString(),
                'created_at'     => $date,
                'updated_at'     => $date,
            ]);
            if ($type === 'encaissement') {
                $caisse->increment('solde_actuel', $absMontant);
            } else {
                $caisse->decrement('solde_actuel', $absMontant);
            }
            $caisse->refresh();
        }
    }

    // ─────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────
    private function genererLignes(array $articles, int $nb): array
    {
        $lignes = [];
        $selection = array_rand($articles, min($nb, count($articles)));
        if (!is_array($selection)) $selection = [$selection];

        foreach ($selection as $idx) {
            $article = $articles[$idx];
            $qte = rand(1, 5);
            $remise = [0, 0, 0, 2, 5][$idx % 5];
            $prixNet = round($article->prix_vente_ht * (1 - $remise / 100), 4);
            $taux = $article->taxe?->taux ?? 20;
            $montantHT = round($prixNet * $qte, 4);
            $montantTVA = round($montantHT * $taux / 100, 4);
            $montantTTC = round($montantHT + $montantTVA, 4);

            $lignes[] = [
                'article_id'       => $article->id,
                'designation'      => $article->designation,
                'quantite'         => $qte,
                'prix_unitaire_ht' => $article->prix_vente_ht,
                'remise_pct'       => $remise,
                'prix_net_ht'      => $prixNet,
                'taux_tva'         => $taux,
                'montant_ht'       => $montantHT,
                'montant_tva'      => $montantTVA,
                'montant_ttc'      => $montantTTC,
            ];
        }
        return $lignes;
    }

    private function genererLignesAchat(array $articles, int $nb): array
    {
        $lignes = [];
        $selection = array_rand($articles, min($nb, count($articles)));
        if (!is_array($selection)) $selection = [$selection];

        foreach ($selection as $idx) {
            $article = $articles[$idx];
            $qte = rand(2, 10);
            $remise = 0;
            $prixAchat = $article->prix_achat_ht ?: round($article->prix_vente_ht * 0.6, 4);
            $prixNet = $prixAchat;
            $taux = $article->taxe?->taux ?? 20;
            $montantHT = round($prixNet * $qte, 4);
            $montantTVA = round($montantHT * $taux / 100, 4);
            $montantTTC = round($montantHT + $montantTVA, 4);

            $lignes[] = [
                'article_id'       => $article->id,
                'designation'      => $article->designation,
                'quantite'         => $qte,
                'prix_unitaire_ht' => $prixAchat,
                'remise_pct'       => 0,
                'prix_net_ht'      => $prixNet,
                'taux_tva'         => $taux,
                'montant_ht'       => $montantHT,
                'montant_tva'      => $montantTVA,
                'montant_ttc'      => $montantTTC,
            ];
        }
        return $lignes;
    }

    private function calculerTotaux(array $lignes): array
    {
        $ht  = round(array_sum(array_column($lignes, 'montant_ht')), 2);
        $tva = round(array_sum(array_column($lignes, 'montant_tva')), 2);
        $ttc = round($ht + $tva, 2);
        return ['ht' => $ht, 'tva' => $tva, 'ttc' => $ttc];
    }
}
