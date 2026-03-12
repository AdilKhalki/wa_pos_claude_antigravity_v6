<?php

namespace App\Http\Controllers;

use App\Models\Banque;
use App\Models\Caisse;
use App\Models\CommandeClient;
use App\Models\CommandeFournisseur;
use App\Models\BonLivraison;
use App\Models\Devis;
use App\Models\FactureClient;
use App\Models\FactureFournisseur;
use App\Models\ReglementClient;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $data = array_merge(
            $this->kpiVentes(),
            $this->kpiTresorerie(),
            $this->kpiStock(),
            $this->kpiDocuments(),
            $this->chartsData(),
            $this->tops(),
            $this->rentabilite()
        );

        return view('dashboard', $data);
    }

    /* ─────────────────────────────────────────────────────── */
    private function kpiVentes(): array
    {
        $debutMois     = now()->startOfMonth();
        $finMois       = now()->endOfMonth();
        $debutAnnee    = now()->startOfYear();
        $moisPrecedent = now()->subMonth();
        $statutsCA     = ['validee', 'partiellement_payee', 'payee'];

        $caMois = FactureClient::whereIn('statut', $statutsCA)
            ->whereBetween('date_facture', [$debutMois, $finMois])
            ->sum('total_ttc');

        $caMoisPrec = FactureClient::whereIn('statut', $statutsCA)
            ->whereYear('date_facture', $moisPrecedent->year)
            ->whereMonth('date_facture', $moisPrecedent->month)
            ->sum('total_ttc');

        $caAnnee = FactureClient::whereIn('statut', $statutsCA)
            ->whereBetween('date_facture', [$debutAnnee, now()])
            ->sum('total_ttc');

        $evolutionMois = $caMoisPrec > 0
            ? round((($caMois - $caMoisPrec) / $caMoisPrec) * 100, 1)
            : null;

        $creancesClients = FactureClient::whereIn('statut', ['validee', 'partiellement_payee'])
            ->sum('montant_restant');

        $creancesEnRetard = FactureClient::whereIn('statut', ['validee', 'partiellement_payee'])
            ->where('date_echeance', '<', now())
            ->sum('montant_restant');

        $dettesFournisseurs = FactureFournisseur::whereIn('statut', ['validee', 'partiellement_payee'])
            ->sum('montant_restant');

        $encaissementsMois = ReglementClient::whereBetween('date_reglement', [$debutMois, $finMois])
            ->sum('montant');

        return compact(
            'caMois', 'caMoisPrec', 'caAnnee', 'evolutionMois',
            'creancesClients', 'creancesEnRetard', 'dettesFournisseurs',
            'encaissementsMois'
        );
    }

    /* ─────────────────────────────────────────────────────── */
    private function kpiTresorerie(): array
    {
        $montantCaisses = Caisse::where('actif', true)->sum('solde_actuel');
        $montantBanques = Banque::where('actif', true)->sum('solde_actuel');

        return compact('montantCaisses', 'montantBanques');
    }

    /* ─────────────────────────────────────────────────────── */
    private function kpiStock(): array
    {
        $valeurStock = Stock::sum(DB::raw('quantite * cout_moyen'));

        $stockCritique = DB::table('stocks as s')
            ->join('articles as a', 'a.id', '=', 's.article_id')
            ->join('depots as d', 'd.id', '=', 's.depot_id')
            ->where('a.gestion_stock', true)
            ->where('a.actif', true)
            ->whereRaw('s.quantite <= a.stock_alerte AND a.stock_alerte > 0')
            ->select('a.reference', 'a.designation', 's.quantite', 'a.stock_min', 'a.stock_alerte', 'd.nom as depot')
            ->orderBy('s.quantite')
            ->limit(10)
            ->get();

        $nbArticlesStockCritique = $stockCritique->count();

        return compact('valeurStock', 'stockCritique', 'nbArticlesStockCritique');
    }

    /* ─────────────────────────────────────────────────────── */
    private function kpiDocuments(): array
    {
        $devisEnAttente    = Devis::where('statut', 'envoye')->count();
        $commandesEnCours  = CommandeClient::whereIn('statut', ['confirmee', 'en_preparation', 'partiellement_livree'])->count();
        $blAValider        = BonLivraison::where('statut', 'brouillon')->count();
        $facturesNonPayees = FactureClient::whereIn('statut', ['validee', 'partiellement_payee'])->count();
        $cmdFournEnAttente = CommandeFournisseur::whereIn('statut', ['envoyee', 'partiellement_recue'])->count();
        $totalDocsEnAttente = $devisEnAttente + $commandesEnCours + $blAValider + $facturesNonPayees + $cmdFournEnAttente;

        return compact(
            'devisEnAttente', 'commandesEnCours', 'blAValider',
            'facturesNonPayees', 'cmdFournEnAttente', 'totalDocsEnAttente'
        );
    }

    /* ─────────────────────────────────────────────────────── */
    private function chartsData(): array
    {
        $caParMois = collect(range(11, 0))->map(function ($offset) {
            $mois   = now()->subMonths($offset);
            $ca     = FactureClient::whereIn('statut', ['validee', 'partiellement_payee', 'payee'])
                ->whereYear('date_facture', $mois->year)->whereMonth('date_facture', $mois->month)->sum('total_ttc');
            $achats = FactureFournisseur::whereIn('statut', ['validee', 'partiellement_payee', 'payee'])
                ->whereYear('date_facture', $mois->year)->whereMonth('date_facture', $mois->month)->sum('total_ttc');
            return ['mois' => $mois->format('M y'), 'ca' => round($ca, 2), 'achats' => round($achats, 2)];
        });

        $caParClient = DB::table('factures_clients as fc')
            ->join('clients as c', 'c.id', '=', 'fc.client_id')
            ->whereIn('fc.statut', ['validee', 'partiellement_payee', 'payee'])
            ->whereYear('fc.date_facture', now()->year)
            ->select('c.nom', DB::raw('SUM(fc.total_ttc) as ca'))
            ->groupBy('fc.client_id', 'c.nom')
            ->orderByDesc('ca')->limit(8)->get();

        $caParArticle = DB::table('factures_clients_lignes as fl')
            ->join('factures_clients as fc', 'fc.id', '=', 'fl.facture_client_id')
            ->join('articles as a', 'a.id', '=', 'fl.article_id')
            ->whereIn('fc.statut', ['validee', 'partiellement_payee', 'payee'])
            ->whereYear('fc.date_facture', now()->year)
            ->select('a.designation', DB::raw('SUM(fl.montant_ttc) as ca'), DB::raw('SUM(fl.quantite) as qte'))
            ->groupBy('fl.article_id', 'a.designation')
            ->orderByDesc('ca')->limit(8)->get();

        return compact('caParMois', 'caParClient', 'caParArticle');
    }

    /* ─────────────────────────────────────────────────────── */
    private function tops(): array
    {
        $topClients = DB::table('factures_clients as fc')
            ->join('clients as c', 'c.id', '=', 'fc.client_id')
            ->whereIn('fc.statut', ['validee', 'partiellement_payee', 'payee'])
            ->whereYear('fc.date_facture', now()->year)
            ->select('c.id', 'c.nom',
                DB::raw('COUNT(fc.id) as nb_factures'),
                DB::raw('SUM(fc.total_ttc) as ca_ttc'),
                DB::raw('SUM(fc.montant_restant) as restant'))
            ->groupBy('fc.client_id', 'c.id', 'c.nom')
            ->orderByDesc('ca_ttc')->limit(10)->get();

        $topProduits = DB::table('factures_clients_lignes as fl')
            ->join('factures_clients as fc', 'fc.id', '=', 'fl.facture_client_id')
            ->join('articles as a', 'a.id', '=', 'fl.article_id')
            ->whereIn('fc.statut', ['validee', 'partiellement_payee', 'payee'])
            ->whereYear('fc.date_facture', now()->year)
            ->select('a.reference', 'a.designation',
                DB::raw('SUM(fl.quantite) as qte_vendue'),
                DB::raw('SUM(fl.montant_ttc) as ca_ttc'),
                DB::raw('AVG(fl.prix_net_ht) as prix_moyen'))
            ->groupBy('fl.article_id', 'a.reference', 'a.designation')
            ->orderByDesc('ca_ttc')->limit(10)->get();

        return compact('topClients', 'topProduits');
    }

    /* ─────────────────────────────────────────────────────── */
    private function rentabilite(): array
    {
        $debutAnnee = now()->startOfYear();

        $caHtAnnee = FactureClient::whereIn('statut', ['validee', 'partiellement_payee', 'payee'])
            ->whereBetween('date_facture', [$debutAnnee, now()])->sum('total_ht');

        $coutVentes = (float) DB::table('factures_clients_lignes as fl')
            ->join('factures_clients as fc', 'fc.id', '=', 'fl.facture_client_id')
            ->join('articles as a', 'a.id', '=', 'fl.article_id')
            ->whereIn('fc.statut', ['validee', 'partiellement_payee', 'payee'])
            ->whereBetween('fc.date_facture', [$debutAnnee, now()])
            ->sum(DB::raw('fl.quantite * a.cout_moyen'));

        $margebrute    = $caHtAnnee - $coutVentes;
        $tauxMarge     = $caHtAnnee > 0 ? round(($margebrute / $caHtAnnee) * 100, 1) : 0;
        $achatsHtAnnee = FactureFournisseur::whereIn('statut', ['validee', 'partiellement_payee', 'payee'])
            ->whereBetween('date_facture', [$debutAnnee, now()])->sum('total_ht');

        return compact('caHtAnnee', 'coutVentes', 'margebrute', 'tauxMarge', 'achatsHtAnnee');
    }
}
