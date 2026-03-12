<?php
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $date_debut = '';
    public string $date_fin = '';
    public string $tab = 'marge';

    public function mount(): void
    {
        $this->date_debut = now()->startOfYear()->toDateString();
        $this->date_fin = now()->toDateString();
    }

    public function setTab(string $tab): void { $this->tab = $tab; }

    public function with(): array
    {
        $statutsValides = ['validee', 'partiellement_payee', 'payee'];

        // Marge par article
        $margeParArticle = DB::table('factures_clients_lignes as fcl')
            ->join('factures_clients as fc', 'fcl.facture_client_id', '=', 'fc.id')
            ->join('articles as a', 'fcl.article_id', '=', 'a.id')
            ->leftJoin(DB::raw('(SELECT article_id, AVG(cout_moyen) as cout_moyen_stock FROM stocks GROUP BY article_id) as s'), 's.article_id', '=', 'a.id')
            ->whereIn('fc.statut', $statutsValides)
            ->whereBetween('fc.date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('fc.deleted_at')
            ->select(
                'a.id',
                'a.reference',
                'a.designation',
                DB::raw('SUM(fcl.quantite) as quantite'),
                DB::raw('SUM(fcl.quantite * fcl.prix_net_ht) as ca_ht'),
                DB::raw('SUM(fcl.montant_ttc) as ca_ttc'),
                DB::raw('AVG(COALESCE(s.cout_moyen_stock, a.prix_achat_ht)) as cout_moyen'),
                DB::raw('SUM(fcl.quantite * (fcl.prix_net_ht - COALESCE(s.cout_moyen_stock, a.prix_achat_ht))) as marge_ht'),
                DB::raw('CASE WHEN SUM(fcl.quantite * fcl.prix_net_ht) > 0 THEN (SUM(fcl.quantite * (fcl.prix_net_ht - COALESCE(s.cout_moyen_stock, a.prix_achat_ht))) / SUM(fcl.quantite * fcl.prix_net_ht)) * 100 ELSE 0 END as taux_marge')
            )
            ->groupBy('a.id', 'a.reference', 'a.designation')
            ->orderByDesc('marge_ht')
            ->limit(20)
            ->get();

        // CA par catégorie
        $caParCategorie = DB::table('factures_clients_lignes as fcl')
            ->join('factures_clients as fc', 'fcl.facture_client_id', '=', 'fc.id')
            ->join('articles as a', 'fcl.article_id', '=', 'a.id')
            ->leftJoin('categories as cat', 'a.categorie_id', '=', 'cat.id')
            ->whereIn('fc.statut', $statutsValides)
            ->whereBetween('fc.date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('fc.deleted_at')
            ->select(
                DB::raw('COALESCE(cat.id, 0) as cat_id'),
                DB::raw("COALESCE(cat.nom, 'Sans catégorie') as categorie"),
                DB::raw('SUM(fcl.quantite) as quantite'),
                DB::raw('SUM(fcl.quantite * fcl.prix_net_ht) as ca_ht'),
                DB::raw('SUM(fcl.montant_ttc) as ca_ttc'),
                DB::raw('COUNT(DISTINCT fc.id) as nb_factures'),
                DB::raw('COUNT(DISTINCT fc.client_id) as nb_clients')
            )
            ->groupBy('cat.id', 'cat.nom')
            ->orderByDesc('ca_ttc')
            ->get();

        // CA par région (ville client)
        $caParRegion = DB::table('factures_clients as fc')
            ->join('clients as c', 'fc.client_id', '=', 'c.id')
            ->whereIn('fc.statut', $statutsValides)
            ->whereBetween('fc.date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('fc.deleted_at')
            ->whereNotNull('c.ville')
            ->where('c.ville', '!=', '')
            ->select(
                'c.ville',
                DB::raw('COUNT(DISTINCT fc.id) as nb_factures'),
                DB::raw('COUNT(DISTINCT fc.client_id) as nb_clients'),
                DB::raw('SUM(fc.total_ht) as ca_ht'),
                DB::raw('SUM(fc.total_ttc) as ca_ttc')
            )
            ->groupBy('c.ville')
            ->orderByDesc('ca_ttc')
            ->limit(15)
            ->get();

        // Évolution mensuelle sur 12 mois (CA ventes, Achats, Marge)
        $evolutionMensuelle = [];
        $anneeN = now()->year;

        for ($mois = 1; $mois <= 12; $mois++) {
            $debut = \Carbon\Carbon::createFromDate($anneeN, $mois, 1)->startOfMonth()->toDateString();
            $fin   = \Carbon\Carbon::createFromDate($anneeN, $mois, 1)->endOfMonth()->toDateString();

            $caVentes = DB::table('factures_clients')
                ->whereIn('statut', $statutsValides)
                ->whereBetween('date_facture', [$debut, $fin])
                ->whereNull('deleted_at')
                ->sum('total_ht');

            $caAchats = DB::table('factures_fournisseurs')
                ->whereIn('statut', $statutsValides)
                ->whereBetween('date_facture', [$debut, $fin])
                ->whereNull('deleted_at')
                ->sum('total_ht');

            $evolutionMensuelle[] = [
                'mois'       => \Carbon\Carbon::createFromDate($anneeN, $mois, 1)->translatedFormat('M'),
                'mois_num'   => $mois,
                'ca_ventes'  => $caVentes,
                'ca_achats'  => $caAchats,
                'marge'      => $caVentes - $caAchats,
                'taux_marge' => $caVentes > 0 ? (($caVentes - $caAchats) / $caVentes) * 100 : 0,
            ];
        }

        // KPIs globaux
        $totalCAHT = DB::table('factures_clients')
            ->whereIn('statut', $statutsValides)
            ->whereBetween('date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at')
            ->sum('total_ht');

        $totalAchatsHT = DB::table('factures_fournisseurs')
            ->whereIn('statut', $statutsValides)
            ->whereBetween('date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at')
            ->sum('total_ht');

        $margeGlobale = $totalCAHT - $totalAchatsHT;
        $tauxMargeGlobal = $totalCAHT > 0 ? ($margeGlobale / $totalCAHT) * 100 : 0;

        return [
            'margeParArticle'    => $margeParArticle,
            'caParCategorie'     => $caParCategorie,
            'caParRegion'        => $caParRegion,
            'evolutionMensuelle' => $evolutionMensuelle,
            'totalCAHT'          => $totalCAHT,
            'totalAchatsHT'      => $totalAchatsHT,
            'margeGlobale'       => $margeGlobale,
            'tauxMargeGlobal'    => $tauxMargeGlobal,
            'anneeN'             => $anneeN,
        ];
    }
}; ?>

<x-layouts::app title="Rapports Croisés">
    <div class="space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">🔀 Rapports Croisés & Analyses</flux:heading>
            <div class="text-sm text-gray-500">
                Période : {{ \Carbon\Carbon::parse($date_debut)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($date_fin)->format('d/m/Y') }}
            </div>
        </div>

        {{-- Filtres --}}
        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3 items-end">
                <flux:input wire:model.live="date_debut" type="date" label="Du" />
                <flux:input wire:model.live="date_fin" type="date" label="Au" />
                <flux:button wire:click="$set('date_debut', now()->startOfYear()->toDateString()); $set('date_fin', now()->toDateString())" variant="ghost" size="sm">
                    Année en cours
                </flux:button>
                <flux:button wire:click="$set('date_debut', now()->subYear()->startOfYear()->toDateString()); $set('date_fin', now()->subYear()->endOfYear()->toDateString())" variant="ghost" size="sm">
                    Année précédente
                </flux:button>
            </div>
        </flux:card>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">CA Ventes HT</div>
                <div class="text-2xl font-bold text-green-700">{{ number_format($totalCAHT, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Factures clients validées</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">CA Achats HT</div>
                <div class="text-2xl font-bold text-blue-700">{{ number_format($totalAchatsHT, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Factures fournisseurs</div>
            </flux:card>
            <flux:card class="p-4 {{ $margeGlobale >= 0 ? 'bg-green-50' : 'bg-red-50' }}">
                <div class="text-sm text-gray-500 mb-1">Marge Brute</div>
                <div class="text-2xl font-bold {{ $margeGlobale >= 0 ? 'text-green-700' : 'text-red-700' }}">{{ number_format($margeGlobale, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">CA HT - Achats HT</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Taux de Marge</div>
                <div class="text-2xl font-bold {{ $tauxMargeGlobal >= 30 ? 'text-green-700' : ($tauxMargeGlobal >= 15 ? 'text-yellow-600' : 'text-red-600') }}">
                    {{ number_format($tauxMargeGlobal, 1, ',', ' ') }} %
                </div>
                <div class="text-xs text-gray-400 mt-1">Marge / CA HT</div>
            </flux:card>
        </div>

        {{-- Onglets --}}
        <div class="flex gap-2 border-b border-gray-200">
            <button wire:click="setTab('marge')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'marge' ? 'border-b-2 border-purple-600 text-purple-600' : 'text-gray-500 hover:text-gray-700' }}">
                Marge par Article
            </button>
            <button wire:click="setTab('categorie')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'categorie' ? 'border-b-2 border-purple-600 text-purple-600' : 'text-gray-500 hover:text-gray-700' }}">
                CA par Catégorie
            </button>
            <button wire:click="setTab('region')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'region' ? 'border-b-2 border-purple-600 text-purple-600' : 'text-gray-500 hover:text-gray-700' }}">
                CA par Région
            </button>
            <button wire:click="setTab('evolution')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'evolution' ? 'border-b-2 border-purple-600 text-purple-600' : 'text-gray-500 hover:text-gray-700' }}">
                Évolution {{ $anneeN }}
            </button>
        </div>

        {{-- Tab: Marge par Article --}}
        @if($tab === 'marge')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Analyse de Marge par Article</flux:heading>
                <p class="text-sm text-gray-500">Top 20 articles — Marge = Prix vente net HT - Coût moyen pondéré</p>
            </div>
            @if($margeParArticle->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune donnée sur cette période.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">#</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Référence</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Désignation</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Qté</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Coût Moy.</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Marge HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Taux Marge</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($margeParArticle as $index => $row)
                        @php
                            $txMarge = $row->taux_marge;
                            $txClass = $txMarge >= 30 ? 'text-green-700 font-bold' : ($txMarge >= 15 ? 'text-yellow-600 font-semibold' : 'text-red-600 font-semibold');
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row->reference }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->designation }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->quantite, 2, ',', ' ') }}</td>
                            <td class="px-4 py-3 text-right text-green-700">{{ number_format($row->ca_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ number_format($row->cout_moyen, 4, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $row->marge_ht >= 0 ? 'text-green-700' : 'text-red-600' }}">
                                {{ number_format($row->marge_ht, 2, ',', ' ') }} €
                            </td>
                            <td class="px-4 py-3 text-right {{ $txClass }}">
                                {{ number_format($txMarge, 1, ',', ' ') }} %
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-gray-700">Total</td>
                            <td class="px-4 py-3 text-right text-green-700">{{ number_format($margeParArticle->sum('ca_ht'), 2, ',', ' ') }} €</td>
                            <td></td>
                            <td class="px-4 py-3 text-right text-green-700">{{ number_format($margeParArticle->sum('marge_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right">
                                @php $caTotal = $margeParArticle->sum('ca_ht'); $margeTotal = $margeParArticle->sum('marge_ht'); @endphp
                                {{ $caTotal > 0 ? number_format(($margeTotal / $caTotal) * 100, 1, ',', ' ') : '0,0' }} %
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: CA par Catégorie --}}
        @if($tab === 'categorie')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Chiffre d'Affaires par Catégorie</flux:heading>
                <p class="text-sm text-gray-500">Répartition du CA TTC par famille d'articles</p>
            </div>
            @if($caParCategorie->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune donnée sur cette période.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">#</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Catégorie</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Qté Vendue</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Factures</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Clients</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">% CA</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Barre</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $totalCatTTC = $caParCategorie->sum('ca_ttc'); @endphp
                        @foreach($caParCategorie as $index => $row)
                        @php $pct = $totalCatTTC > 0 ? ($row->ca_ttc / $totalCatTTC) * 100 : 0; @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->categorie }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->quantite, 2, ',', ' ') }}</td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_factures }}</td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_clients }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->ca_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold text-purple-700">{{ number_format($row->ca_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ number_format($pct, 1, ',', ' ') }} %</td>
                            <td class="px-4 py-3">
                                <div class="h-3 bg-purple-400 rounded" style="width: {{ min($pct * 1.4, 140) }}px;"></div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-gray-700">Total</td>
                            <td class="px-4 py-3 text-right">{{ number_format($caParCategorie->sum('ca_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-purple-700">{{ number_format($caParCategorie->sum('ca_ttc'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right">100 %</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: CA par Région --}}
        @if($tab === 'region')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Chiffre d'Affaires par Région (Ville)</flux:heading>
                <p class="text-sm text-gray-500">Top 15 villes clientes par CA TTC</p>
            </div>
            @if($caParRegion->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune donnée de localisation disponible.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">#</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Ville</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Clients</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Factures</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">% CA</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Barre</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $totalRegionTTC = $caParRegion->sum('ca_ttc'); @endphp
                        @foreach($caParRegion as $index => $row)
                        @php $pct = $totalRegionTTC > 0 ? ($row->ca_ttc / $totalRegionTTC) * 100 : 0; @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->ville }}</td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_clients }}</td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_factures }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->ca_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold text-blue-700">{{ number_format($row->ca_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ number_format($pct, 1, ',', ' ') }} %</td>
                            <td class="px-4 py-3">
                                <div class="h-3 bg-blue-400 rounded" style="width: {{ min($pct * 1.6, 160) }}px;"></div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-gray-700">Total affiché</td>
                            <td class="px-4 py-3 text-right">{{ number_format($caParRegion->sum('ca_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-blue-700">{{ number_format($caParRegion->sum('ca_ttc'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right">100 %</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: Évolution Mensuelle --}}
        @if($tab === 'evolution')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Évolution Mensuelle {{ $anneeN }}</flux:heading>
                <p class="text-sm text-gray-500">CA ventes HT, Achats HT et Marge brute mois par mois</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Mois</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA Ventes HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA Achats HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Marge HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Taux Marge</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Visualisation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php
                            $maxCA = collect($evolutionMensuelle)->max('ca_ventes');
                        @endphp
                        @foreach($evolutionMensuelle as $row)
                        @php
                            $txMarge = $row['taux_marge'];
                            $txClass = $txMarge >= 30 ? 'text-green-700' : ($txMarge >= 15 ? 'text-yellow-600' : 'text-red-600');
                            $isFuture = $row['mois_num'] > now()->month && now()->year == $anneeN;
                        @endphp
                        <tr class="{{ $isFuture ? 'opacity-40' : 'hover:bg-gray-50' }}">
                            <td class="px-4 py-3 font-medium text-gray-700 capitalize">
                                {{ $row['mois'] }}
                                @if($row['mois_num'] == now()->month && now()->year == $anneeN)
                                    <span class="ml-1 text-xs text-blue-500">(cours)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-green-700">{{ number_format($row['ca_ventes'], 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-blue-700">{{ number_format($row['ca_achats'], 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-bold {{ $row['marge'] >= 0 ? 'text-green-700' : 'text-red-600' }}">
                                {{ number_format($row['marge'], 2, ',', ' ') }} €
                            </td>
                            <td class="px-4 py-3 text-right {{ $txClass }} font-semibold">
                                {{ number_format($txMarge, 1, ',', ' ') }} %
                            </td>
                            <td class="px-4 py-3 w-48">
                                @if($row['ca_ventes'] > 0 && $maxCA > 0)
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-1">
                                        <div class="h-2 bg-green-400 rounded" style="width: {{ ($row['ca_ventes'] / $maxCA) * 100 }}px; max-width: 100px;"></div>
                                        <span class="text-xs text-green-500">V</span>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <div class="h-2 bg-blue-400 rounded" style="width: {{ $maxCA > 0 ? ($row['ca_achats'] / $maxCA) * 100 : 0 }}px; max-width: 100px;"></div>
                                        <span class="text-xs text-blue-500">A</span>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <div class="h-2 {{ $row['marge'] >= 0 ? 'bg-emerald-500' : 'bg-red-400' }} rounded" style="width: {{ $maxCA > 0 ? (abs($row['marge']) / $maxCA) * 100 : 0 }}px; max-width: 100px;"></div>
                                        <span class="text-xs text-emerald-600">M</span>
                                    </div>
                                </div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-4 py-3 text-gray-700">Total {{ $anneeN }}</td>
                            <td class="px-4 py-3 text-right text-green-700">{{ number_format(collect($evolutionMensuelle)->sum('ca_ventes'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-blue-700">{{ number_format(collect($evolutionMensuelle)->sum('ca_achats'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-green-700">{{ number_format(collect($evolutionMensuelle)->sum('marge'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right">
                                @php
                                    $totalV = collect($evolutionMensuelle)->sum('ca_ventes');
                                    $totalM = collect($evolutionMensuelle)->sum('marge');
                                @endphp
                                {{ $totalV > 0 ? number_format(($totalM / $totalV) * 100, 1, ',', ' ') : '0,0' }} %
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </flux:card>
        @endif

    </div>
</x-layouts::app>
