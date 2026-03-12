<?php
use App\Models\FactureClient;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $date_debut = '';
    public string $date_fin = '';
    public string $client_id = '';
    public string $vendeur_id = '';
    public string $tab = 'clients';

    public function mount(): void
    {
        $this->date_debut = now()->startOfYear()->toDateString();
        $this->date_fin = now()->toDateString();
    }

    public function setTab(string $tab): void { $this->tab = $tab; }

    public function with(): array
    {
        $statutsValides = ['validee', 'partiellement_payee', 'payee'];

        // Ventes par client
        $queryClients = DB::table('factures_clients as fc')
            ->join('clients as c', 'fc.client_id', '=', 'c.id')
            ->whereIn('fc.statut', $statutsValides)
            ->whereBetween('fc.date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('fc.deleted_at');

        if ($this->client_id !== '') {
            $queryClients->where('fc.client_id', $this->client_id);
        }
        if ($this->vendeur_id !== '') {
            $queryClients->where('fc.user_id', $this->vendeur_id);
        }

        $ventesParClient = $queryClients
            ->select(
                'c.id',
                DB::raw("COALESCE(c.raison_sociale, CONCAT(COALESCE(c.prenom,''),' ',c.nom)) as nom_client"),
                'c.ville',
                'c.code',
                DB::raw('COUNT(fc.id) as nb_factures'),
                DB::raw('SUM(fc.total_ht) as total_ht'),
                DB::raw('SUM(fc.total_ttc) as total_ttc'),
                DB::raw('SUM(fc.montant_paye) as montant_paye'),
                DB::raw('SUM(fc.montant_restant) as montant_restant')
            )
            ->groupBy('c.id', 'c.raison_sociale', 'c.prenom', 'c.nom', 'c.ville', 'c.code')
            ->orderByDesc('total_ttc')
            ->limit(20)
            ->get();

        // Ventes par article
        $queryArticles = DB::table('factures_clients_lignes as fcl')
            ->join('factures_clients as fc', 'fcl.facture_client_id', '=', 'fc.id')
            ->join('articles as a', 'fcl.article_id', '=', 'a.id')
            ->whereIn('fc.statut', $statutsValides)
            ->whereBetween('fc.date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('fc.deleted_at');

        if ($this->client_id !== '') {
            $queryArticles->where('fc.client_id', $this->client_id);
        }
        if ($this->vendeur_id !== '') {
            $queryArticles->where('fc.user_id', $this->vendeur_id);
        }

        $ventesParArticle = $queryArticles
            ->select(
                'a.id',
                'a.reference',
                'a.designation',
                DB::raw('SUM(fcl.quantite) as quantite_totale'),
                DB::raw('SUM(fcl.quantite * fcl.prix_net_ht) as ca_ht'),
                DB::raw('SUM(fcl.montant_ttc) as ca_ttc'),
                DB::raw('COUNT(DISTINCT fc.id) as nb_factures')
            )
            ->groupBy('a.id', 'a.reference', 'a.designation')
            ->orderByDesc('ca_ttc')
            ->limit(20)
            ->get();

        // Ventes par vendeur
        $ventesParVendeur = DB::table('factures_clients as fc')
            ->join('users as u', 'fc.user_id', '=', 'u.id')
            ->whereIn('fc.statut', $statutsValides)
            ->whereBetween('fc.date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('fc.deleted_at')
            ->select(
                'u.id',
                'u.name',
                'u.email',
                DB::raw('COUNT(fc.id) as nb_factures'),
                DB::raw('SUM(fc.total_ht) as total_ht'),
                DB::raw('SUM(fc.total_ttc) as total_ttc'),
                DB::raw('SUM(fc.montant_paye) as montant_paye')
            )
            ->groupBy('u.id', 'u.name', 'u.email')
            ->orderByDesc('total_ttc')
            ->get();

        // Comparatif N vs N-1 (12 mois)
        $anneeN = now()->year;
        $anneeN1 = $anneeN - 1;
        $comparatifNvsN1 = [];

        for ($mois = 1; $mois <= 12; $mois++) {
            $debutMois = \Carbon\Carbon::createFromDate($anneeN, $mois, 1)->startOfMonth();
            $finMois = $debutMois->copy()->endOfMonth();
            $debutMoisN1 = \Carbon\Carbon::createFromDate($anneeN1, $mois, 1)->startOfMonth();
            $finMoisN1 = $debutMoisN1->copy()->endOfMonth();

            $caN = DB::table('factures_clients')
                ->whereIn('statut', $statutsValides)
                ->whereBetween('date_facture', [$debutMois->toDateString(), $finMois->toDateString()])
                ->whereNull('deleted_at')
                ->sum('total_ttc');

            $caN1 = DB::table('factures_clients')
                ->whereIn('statut', $statutsValides)
                ->whereBetween('date_facture', [$debutMoisN1->toDateString(), $finMoisN1->toDateString()])
                ->whereNull('deleted_at')
                ->sum('total_ttc');

            $comparatifNvsN1[] = [
                'mois'       => $debutMois->translatedFormat('M'),
                'mois_num'   => $mois,
                'ca_n'       => $caN,
                'ca_n1'      => $caN1,
                'evolution'  => $caN1 > 0 ? (($caN - $caN1) / $caN1) * 100 : null,
            ];
        }

        // Top clients (5)
        $topClients = $ventesParClient->take(5);

        // Top articles (5)
        $topArticles = $ventesParArticle->take(5);

        // Totaux globaux
        $totauxQuery = DB::table('factures_clients')
            ->whereIn('statut', $statutsValides)
            ->whereBetween('date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at');

        if ($this->client_id !== '') {
            $totauxQuery->where('client_id', $this->client_id);
        }
        if ($this->vendeur_id !== '') {
            $totauxQuery->where('user_id', $this->vendeur_id);
        }

        $totaux = $totauxQuery->selectRaw('SUM(total_ht) as total_ht, SUM(total_ttc) as total_ttc, COUNT(id) as nb')->first();

        // Listes pour filtres
        $clientsList = DB::table('clients')
            ->whereNull('deleted_at')
            ->where('actif', true)
            ->select('id', DB::raw("COALESCE(raison_sociale, CONCAT(COALESCE(prenom,''),' ',nom)) as nom_client"))
            ->orderBy('nom_client')
            ->get();

        $vendeursList = DB::table('users')
            ->where('actif', true)
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return [
            'ventesParClient'    => $ventesParClient,
            'ventesParArticle'   => $ventesParArticle,
            'ventesParVendeur'   => $ventesParVendeur,
            'comparatifNvsN1'    => $comparatifNvsN1,
            'topClients'         => $topClients,
            'topArticles'        => $topArticles,
            'totalVentesHT'      => $totaux->total_ht ?? 0,
            'totalVentesTTC'     => $totaux->total_ttc ?? 0,
            'nbFactures'         => $totaux->nb ?? 0,
            'clientsList'        => $clientsList,
            'vendeursList'       => $vendeursList,
            'anneeN'             => $anneeN,
            'anneeN1'            => $anneeN1,
        ];
    }
}; ?>

<x-layouts::app title="Rapport Ventes">
    <div class="space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">📈 Rapport Ventes</flux:heading>
            <div class="text-sm text-gray-500">
                Période : {{ \Carbon\Carbon::parse($date_debut)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($date_fin)->format('d/m/Y') }}
            </div>
        </div>

        {{-- Filtres --}}
        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3 items-end">
                <flux:input wire:model.live="date_debut" type="date" label="Du" />
                <flux:input wire:model.live="date_fin" type="date" label="Au" />
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">Client</label>
                    <select wire:model.live="client_id" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 min-w-[180px]">
                        <option value="">Tous les clients</option>
                        @foreach($clientsList as $c)
                            <option value="{{ $c->id }}">{{ $c->nom_client }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">Vendeur</label>
                    <select wire:model.live="vendeur_id" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 min-w-[160px]">
                        <option value="">Tous les vendeurs</option>
                        @foreach($vendeursList as $v)
                            <option value="{{ $v->id }}">{{ $v->name }}</option>
                        @endforeach
                    </select>
                </div>
                <flux:button wire:click="$set('client_id', ''); $set('vendeur_id', '')" variant="ghost" size="sm">
                    Réinitialiser
                </flux:button>
            </div>
        </flux:card>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">CA HT</div>
                <div class="text-2xl font-bold text-gray-800">{{ number_format($totalVentesHT, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Hors taxes</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">CA TTC</div>
                <div class="text-2xl font-bold text-green-600">{{ number_format($totalVentesTTC, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Toutes taxes</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Nb Factures</div>
                <div class="text-2xl font-bold text-gray-800">{{ $nbFactures }}</div>
                <div class="text-xs text-gray-400 mt-1">Factures validées</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Panier Moyen</div>
                <div class="text-2xl font-bold text-gray-800">
                    {{ $nbFactures > 0 ? number_format($totalVentesTTC / $nbFactures, 2, ',', ' ') : '0,00' }} €
                </div>
                <div class="text-xs text-gray-400 mt-1">Par facture TTC</div>
            </flux:card>
        </div>

        {{-- Onglets --}}
        <div class="flex gap-2 border-b border-gray-200">
            <button wire:click="setTab('clients')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'clients' ? 'border-b-2 border-green-600 text-green-600' : 'text-gray-500 hover:text-gray-700' }}">
                Clients
            </button>
            <button wire:click="setTab('articles')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'articles' ? 'border-b-2 border-green-600 text-green-600' : 'text-gray-500 hover:text-gray-700' }}">
                Articles
            </button>
            <button wire:click="setTab('vendeurs')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'vendeurs' ? 'border-b-2 border-green-600 text-green-600' : 'text-gray-500 hover:text-gray-700' }}">
                Vendeurs
            </button>
            <button wire:click="setTab('comparatif')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'comparatif' ? 'border-b-2 border-green-600 text-green-600' : 'text-gray-500 hover:text-gray-700' }}">
                N vs N-1
            </button>
        </div>

        {{-- Tab: Ventes par Client --}}
        @if($tab === 'clients')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Top 20 Clients</flux:heading>
                <p class="text-sm text-gray-500">Classement par CA TTC sur la période</p>
            </div>
            @if($ventesParClient->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune vente sur cette période.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">#</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Code</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Client</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Ville</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Fact.</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Payé</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Restant</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">% CA</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($ventesParClient as $index => $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $row->code }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ trim($row->nom_client) }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $row->ville ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_factures }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->total_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold text-green-700">{{ number_format($row->total_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-green-600">{{ number_format($row->montant_paye, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right {{ $row->montant_restant > 0 ? 'text-red-600 font-semibold' : 'text-gray-400' }}">
                                {{ number_format($row->montant_restant, 2, ',', ' ') }} €
                            </td>
                            <td class="px-4 py-3 text-right text-gray-500">
                                @if($totalVentesTTC > 0)
                                    {{ number_format(($row->total_ttc / $totalVentesTTC) * 100, 1, ',', ' ') }} %
                                @else —
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-gray-700">Total affiché</td>
                            <td class="px-4 py-3 text-right">{{ number_format($ventesParClient->sum('total_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-green-700">{{ number_format($ventesParClient->sum('total_ttc'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-green-600">{{ number_format($ventesParClient->sum('montant_paye'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-red-600">{{ number_format($ventesParClient->sum('montant_restant'), 2, ',', ' ') }} €</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: Ventes par Article --}}
        @if($tab === 'articles')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Top 20 Articles Vendus</flux:heading>
                <p class="text-sm text-gray-500">Classement par CA TTC</p>
            </div>
            @if($ventesParArticle->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune vente sur cette période.</div>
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
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Fact.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($ventesParArticle as $index => $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row->reference }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->designation }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->quantite_totale, 2, ',', ' ') }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->ca_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold text-green-700">{{ number_format($row->ca_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ $row->nb_factures }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: Ventes par Vendeur --}}
        @if($tab === 'vendeurs')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Ventes par Vendeur</flux:heading>
                <p class="text-sm text-gray-500">Performance par commercial sur la période</p>
            </div>
            @if($ventesParVendeur->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune donnée sur cette période.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">#</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Vendeur</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Email</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Factures</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">% Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($ventesParVendeur as $index => $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->name }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ $row->email }}</td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_factures }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->total_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold text-green-700">{{ number_format($row->total_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-500">
                                @if($totalVentesTTC > 0)
                                    {{ number_format(($row->total_ttc / $totalVentesTTC) * 100, 1, ',', ' ') }} %
                                @else —
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: Comparatif N vs N-1 --}}
        @if($tab === 'comparatif')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Comparatif {{ $anneeN }} vs {{ $anneeN1 }}</flux:heading>
                <p class="text-sm text-gray-500">Évolution mensuelle du CA TTC</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Mois</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA {{ $anneeN1 }} TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA {{ $anneeN }} TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Évolution</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Barre</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($comparatifNvsN1 as $row)
                        @php
                            $maxCa = collect($comparatifNvsN1)->max(fn($r) => max($r['ca_n'], $r['ca_n1']));
                            $barN  = $maxCa > 0 ? ($row['ca_n'] / $maxCa) * 100 : 0;
                            $barN1 = $maxCa > 0 ? ($row['ca_n1'] / $maxCa) * 100 : 0;
                            $evol  = $row['evolution'];
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-700 capitalize">{{ $row['mois'] }}</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ number_format($row['ca_n1'], 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold text-green-700">{{ number_format($row['ca_n'], 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right">
                                @if($evol !== null)
                                    <span class="{{ $evol >= 0 ? 'text-green-600' : 'text-red-600' }} font-semibold">
                                        {{ $evol >= 0 ? '+' : '' }}{{ number_format($evol, 1, ',', ' ') }} %
                                    </span>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 w-40">
                                <div class="flex flex-col gap-1">
                                    <div class="flex items-center gap-1">
                                        <div class="h-2 bg-gray-300 rounded" style="width: {{ $barN1 }}px; max-width: 120px;"></div>
                                        <span class="text-xs text-gray-400">N-1</span>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <div class="h-2 bg-green-500 rounded" style="width: {{ $barN }}px; max-width: 120px;"></div>
                                        <span class="text-xs text-green-600">N</span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-4 py-3 text-gray-700">Total annuel</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ number_format(collect($comparatifNvsN1)->sum('ca_n1'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-green-700">{{ number_format(collect($comparatifNvsN1)->sum('ca_n'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right">
                                @php
                                    $totalN1 = collect($comparatifNvsN1)->sum('ca_n1');
                                    $totalN  = collect($comparatifNvsN1)->sum('ca_n');
                                    $evolTotal = $totalN1 > 0 ? (($totalN - $totalN1) / $totalN1) * 100 : null;
                                @endphp
                                @if($evolTotal !== null)
                                    <span class="{{ $evolTotal >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                        {{ $evolTotal >= 0 ? '+' : '' }}{{ number_format($evolTotal, 1, ',', ' ') }} %
                                    </span>
                                @else N/A
                                @endif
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
