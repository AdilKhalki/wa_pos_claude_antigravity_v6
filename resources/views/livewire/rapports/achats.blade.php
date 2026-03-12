<?php
use App\Models\CommandeFournisseur;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $date_debut = '';
    public string $date_fin = '';
    public string $fournisseur_id = '';
    public string $tab = 'fournisseurs';

    public function mount(): void
    {
        $this->date_debut = now()->startOfYear()->toDateString();
        $this->date_fin = now()->toDateString();
    }

    public function setTab(string $tab): void { $this->tab = $tab; }

    public function with(): array
    {
        // Achats par fournisseur
        $queryFournisseurs = DB::table('factures_fournisseurs as ff')
            ->join('fournisseurs as f', 'ff.fournisseur_id', '=', 'f.id')
            ->whereBetween('ff.date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('ff.deleted_at');

        if ($this->fournisseur_id !== '') {
            $queryFournisseurs->where('ff.fournisseur_id', $this->fournisseur_id);
        }

        $achatsParFournisseur = $queryFournisseurs
            ->select(
                'f.id',
                DB::raw("COALESCE(f.raison_sociale, f.nom) as nom_fournisseur"),
                'f.ville',
                DB::raw('COUNT(ff.id) as nb_factures'),
                DB::raw('SUM(ff.total_ht) as total_ht'),
                DB::raw('SUM(ff.total_tva) as total_tva'),
                DB::raw('SUM(ff.total_ttc) as total_ttc')
            )
            ->groupBy('f.id', 'f.raison_sociale', 'f.nom', 'f.ville')
            ->orderByDesc('total_ttc')
            ->limit(30)
            ->get();

        // Achats par article
        $achatsParArticle = DB::table('factures_fournisseurs_lignes as ffl')
            ->join('factures_fournisseurs as ff', 'ffl.facture_fournisseur_id', '=', 'ff.id')
            ->join('articles as a', 'ffl.article_id', '=', 'a.id')
            ->whereBetween('ff.date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('ff.deleted_at')
            ->select(
                'a.id',
                'a.reference',
                'a.designation',
                DB::raw('SUM(ffl.quantite) as quantite_totale'),
                DB::raw('SUM(ffl.quantite * ffl.prix_net_ht) as ca_ht'),
                DB::raw('SUM(ffl.montant_ttc) as ca_ttc'),
                DB::raw('COUNT(DISTINCT ff.id) as nb_factures')
            )
            ->groupBy('a.id', 'a.reference', 'a.designation')
            ->orderByDesc('ca_ht')
            ->limit(20)
            ->get();

        // Commandes par statut
        $commandesStatutsQuery = DB::table('commandes_fournisseurs')
            ->whereBetween('date_commande', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at');

        if ($this->fournisseur_id !== '') {
            $commandesStatutsQuery->where('fournisseur_id', $this->fournisseur_id);
        }

        $commandesStatuts = $commandesStatutsQuery
            ->select(
                'statut',
                DB::raw('COUNT(id) as nb'),
                DB::raw('SUM(total_ht) as total_ht'),
                DB::raw('SUM(total_ttc) as total_ttc')
            )
            ->groupBy('statut')
            ->orderBy('statut')
            ->get();

        // Totaux globaux
        $totauxQuery = DB::table('factures_fournisseurs')
            ->whereBetween('date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at');

        if ($this->fournisseur_id !== '') {
            $totauxQuery->where('fournisseur_id', $this->fournisseur_id);
        }

        $totaux = $totauxQuery->selectRaw('SUM(total_ht) as total_ht, SUM(total_ttc) as total_ttc, COUNT(id) as nb')->first();

        $nbCommandesQuery = DB::table('commandes_fournisseurs')
            ->whereBetween('date_commande', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at');

        if ($this->fournisseur_id !== '') {
            $nbCommandesQuery->where('fournisseur_id', $this->fournisseur_id);
        }

        $nbCommandes = $nbCommandesQuery->count();

        // Liste fournisseurs pour le filtre
        $fournisseursList = DB::table('fournisseurs')
            ->whereNull('deleted_at')
            ->where('actif', true)
            ->select('id', DB::raw("COALESCE(raison_sociale, nom) as nom_fournisseur"))
            ->orderBy('nom_fournisseur')
            ->get();

        return [
            'achatsParFournisseur' => $achatsParFournisseur,
            'achatsParArticle'     => $achatsParArticle,
            'commandesStatuts'     => $commandesStatuts,
            'totalAchatsHT'        => $totaux->total_ht ?? 0,
            'totalAchatsTTC'       => $totaux->total_ttc ?? 0,
            'nbFactures'           => $totaux->nb ?? 0,
            'nbCommandes'          => $nbCommandes,
            'fournisseursList'     => $fournisseursList,
        ];
    }
}; ?>

<x-layouts::app title="Rapport Achats">
    <div class="space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">📦 Rapport Achats</flux:heading>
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
                    <label class="text-sm font-medium text-gray-700">Fournisseur</label>
                    <select wire:model.live="fournisseur_id" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 min-w-[200px]">
                        <option value="">Tous les fournisseurs</option>
                        @foreach($fournisseursList as $f)
                            <option value="{{ $f->id }}">{{ $f->nom_fournisseur }}</option>
                        @endforeach
                    </select>
                </div>
                <flux:button wire:click="$set('fournisseur_id', '')" variant="ghost" size="sm">
                    Réinitialiser
                </flux:button>
            </div>
        </flux:card>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Total Achats HT</div>
                <div class="text-2xl font-bold text-gray-800">{{ number_format($totalAchatsHT, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Factures fournisseurs</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Total Achats TTC</div>
                <div class="text-2xl font-bold text-blue-600">{{ number_format($totalAchatsTTC, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Toutes taxes comprises</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Nb Factures</div>
                <div class="text-2xl font-bold text-gray-800">{{ $nbFactures }}</div>
                <div class="text-xs text-gray-400 mt-1">Sur la période</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Nb Commandes</div>
                <div class="text-2xl font-bold text-gray-800">{{ $nbCommandes }}</div>
                <div class="text-xs text-gray-400 mt-1">Commandes fournisseurs</div>
            </flux:card>
        </div>

        {{-- Onglets --}}
        <div class="flex gap-2 border-b border-gray-200">
            <button wire:click="setTab('fournisseurs')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'fournisseurs' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-500 hover:text-gray-700' }}">
                Fournisseurs ({{ count($achatsParFournisseur) }})
            </button>
            <button wire:click="setTab('articles')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'articles' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-500 hover:text-gray-700' }}">
                Articles ({{ count($achatsParArticle) }})
            </button>
            <button wire:click="setTab('commandes')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'commandes' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-500 hover:text-gray-700' }}">
                Statuts Commandes
            </button>
        </div>

        {{-- Tab: Achats par Fournisseur --}}
        @if($tab === 'fournisseurs')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Achats par Fournisseur</flux:heading>
                <p class="text-sm text-gray-500">Top 30 fournisseurs sur la période</p>
            </div>
            @if($achatsParFournisseur->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune donnée sur cette période.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">#</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Fournisseur</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Ville</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Factures</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">TVA</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">% Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($achatsParFournisseur as $index => $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->nom_fournisseur }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $row->ville ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_factures }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->total_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ number_format($row->total_tva, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold text-blue-700">{{ number_format($row->total_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-500">
                                @if($totalAchatsTTC > 0)
                                    {{ number_format(($row->total_ttc / $totalAchatsTTC) * 100, 1, ',', ' ') }} %
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-gray-700">Total affiché</td>
                            <td class="px-4 py-3 text-right">{{ number_format($achatsParFournisseur->sum('total_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ number_format($achatsParFournisseur->sum('total_tva'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-blue-700">{{ number_format($achatsParFournisseur->sum('total_ttc'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right">100 %</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: Achats par Article --}}
        @if($tab === 'articles')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Top 20 Articles Achetés</flux:heading>
                <p class="text-sm text-gray-500">Classement par montant HT sur la période</p>
            </div>
            @if($achatsParArticle->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune donnée sur cette période.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">#</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Référence</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Désignation</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Qté Totale</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Factures</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($achatsParArticle as $index => $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row->reference }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->designation }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->quantite_totale, 2, ',', ' ') }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ number_format($row->ca_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-blue-700">{{ number_format($row->ca_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ $row->nb_factures }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: Statuts Commandes --}}
        @if($tab === 'commandes')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Commandes Fournisseurs par Statut</flux:heading>
                <p class="text-sm text-gray-500">Répartition des commandes sur la période</p>
            </div>
            @if($commandesStatuts->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune commande sur cette période.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Statut</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Commandes</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total TTC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($commandesStatuts as $row)
                        @php
                            $colors = [
                                'brouillon' => 'bg-gray-100 text-gray-700',
                                'envoyee' => 'bg-blue-100 text-blue-700',
                                'partiellement_recue' => 'bg-yellow-100 text-yellow-700',
                                'recue' => 'bg-green-100 text-green-700',
                                'facturee' => 'bg-purple-100 text-purple-700',
                                'annulee' => 'bg-red-100 text-red-700',
                            ];
                            $color = $colors[$row->statut] ?? 'bg-gray-100 text-gray-700';
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded-full text-xs font-medium {{ $color }}">
                                    {{ ucfirst(str_replace('_', ' ', $row->statut)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">{{ $row->nb }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->total_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-blue-700 font-semibold">{{ number_format($row->total_ttc, 2, ',', ' ') }} €</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-4 py-3">Total</td>
                            <td class="px-4 py-3 text-right">{{ $commandesStatuts->sum('nb') }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($commandesStatuts->sum('total_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-blue-700">{{ number_format($commandesStatuts->sum('total_ttc'), 2, ',', ' ') }} €</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

    </div>
</x-layouts::app>
