<?php
use App\Models\StockMouvement;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $date_debut = '';
    public string $date_fin = '';
    public string $categorie_id = '';
    public bool $alerte_only = false;
    public string $tab = 'etat';

    public function mount(): void
    {
        $this->date_debut = now()->subDays(30)->toDateString();
        $this->date_fin = now()->toDateString();
    }

    public function setTab(string $tab): void { $this->tab = $tab; }

    public function with(): array
    {
        // État du stock
        $etatStockQuery = DB::table('stocks as s')
            ->join('articles as a', 's.article_id', '=', 'a.id')
            ->join('depots as d', 's.depot_id', '=', 'd.id')
            ->leftJoin('categories as cat', 'a.categorie_id', '=', 'cat.id')
            ->where('a.actif', true);

        if ($this->alerte_only) {
            $etatStockQuery->whereRaw('s.quantite <= a.stock_alerte AND a.stock_alerte > 0');
        }

        if ($this->categorie_id !== '') {
            $etatStockQuery->where('a.categorie_id', $this->categorie_id);
        }

        $etatStock = $etatStockQuery
            ->select(
                'a.id',
                'a.reference',
                'a.designation',
                'a.stock_alerte',
                'a.gestion_stock',
                'cat.nom as categorie',
                'd.nom as depot',
                's.quantite',
                's.cout_moyen',
                DB::raw('s.quantite * s.cout_moyen as valeur_stock')
            )
            ->orderBy('a.designation')
            ->get();

        // Alertes stock
        $stockAlertes = DB::table('stocks as s')
            ->join('articles as a', 's.article_id', '=', 'a.id')
            ->join('depots as d', 's.depot_id', '=', 'd.id')
            ->leftJoin('categories as cat', 'a.categorie_id', '=', 'cat.id')
            ->where('a.actif', true)
            ->where('a.stock_alerte', '>', 0)
            ->whereRaw('s.quantite <= a.stock_alerte')
            ->select(
                'a.id',
                'a.reference',
                'a.designation',
                'a.stock_alerte',
                'cat.nom as categorie',
                'd.nom as depot',
                's.quantite',
                's.cout_moyen',
                DB::raw('(a.stock_alerte - s.quantite) as manquant')
            )
            ->orderByRaw('(a.stock_alerte - s.quantite) DESC')
            ->get();

        // Mouvements récents
        $mouvementsRecents = DB::table('stock_mouvements as sm')
            ->join('articles as a', 'sm.article_id', '=', 'a.id')
            ->join('depots as d', 'sm.depot_id', '=', 'd.id')
            ->join('users as u', 'sm.user_id', '=', 'u.id')
            ->whereBetween('sm.date_mouvement', [$this->date_debut, $this->date_fin])
            ->select(
                'sm.id',
                'sm.type',
                'sm.quantite',
                'sm.cout_unitaire',
                'sm.cout_total',
                'sm.document_numero',
                'sm.date_mouvement',
                'a.reference',
                'a.designation',
                'd.nom as depot',
                'u.name as user_name'
            )
            ->orderByDesc('sm.date_mouvement')
            ->limit(30)
            ->get();

        // Valorisation totale
        $valorisationTotal = DB::table('stocks as s')
            ->join('articles as a', 's.article_id', '=', 'a.id')
            ->where('a.actif', true)
            ->selectRaw('SUM(s.quantite * s.cout_moyen) as valeur_totale')
            ->value('valeur_totale') ?? 0;

        // Nombre d'articles actifs
        $articlesActifs = DB::table('articles')->where('actif', true)->count();

        // Articles dormants (gestion_stock=true, sans mouvement depuis 90 jours)
        $dateRef = now()->subDays(90)->toDateString();

        $articlesDormants = DB::table('articles as a')
            ->leftJoin('stock_mouvements as sm', function ($join) use ($dateRef) {
                $join->on('sm.article_id', '=', 'a.id')
                     ->where('sm.date_mouvement', '>=', $dateRef);
            })
            ->where('a.actif', true)
            ->where('a.gestion_stock', true)
            ->havingRaw('COUNT(sm.id) = 0')
            ->select(
                'a.id',
                'a.reference',
                'a.designation'
            )
            ->groupBy('a.id', 'a.reference', 'a.designation')
            ->orderBy('a.designation')
            ->limit(30)
            ->get();

        // Categories pour filtre
        $categoriesList = DB::table('categories')
            ->where('actif', true)
            ->orderBy('nom')
            ->select('id', 'nom')
            ->get();

        return [
            'etatStock'          => $etatStock,
            'stockAlertes'       => $stockAlertes,
            'mouvementsRecents'  => $mouvementsRecents,
            'valorisationTotal'  => $valorisationTotal,
            'articlesActifs'     => $articlesActifs,
            'articlesDormants'   => $articlesDormants,
            'nbAlertes'          => $stockAlertes->count(),
            'categoriesList'     => $categoriesList,
        ];
    }
}; ?>

<x-layouts::app title="Rapport Stock">
    <div class="space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">📦 Rapport Stock</flux:heading>
            <div class="text-sm text-gray-500">
                Mouvements : {{ \Carbon\Carbon::parse($date_debut)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($date_fin)->format('d/m/Y') }}
            </div>
        </div>

        {{-- Filtres --}}
        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3 items-end">
                <flux:input wire:model.live="date_debut" type="date" label="Mouvements du" />
                <flux:input wire:model.live="date_fin" type="date" label="Au" />
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">Catégorie</label>
                    <select wire:model.live="categorie_id" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 min-w-[160px]">
                        <option value="">Toutes les catégories</option>
                        @foreach($categoriesList as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">Alertes</label>
                    <label class="flex items-center gap-2 px-3 py-2 border border-gray-300 rounded-md cursor-pointer">
                        <input type="checkbox" wire:model.live="alerte_only" class="rounded text-red-500">
                        <span class="text-sm text-gray-700">Articles en alerte seulement</span>
                    </label>
                </div>
                <flux:button wire:click="$set('categorie_id', ''); $set('alerte_only', false)" variant="ghost" size="sm">
                    Réinitialiser
                </flux:button>
            </div>
        </flux:card>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Articles Actifs</div>
                <div class="text-2xl font-bold text-gray-800">{{ $articlesActifs }}</div>
                <div class="text-xs text-gray-400 mt-1">Dans le catalogue</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Valorisation Stock</div>
                <div class="text-2xl font-bold text-blue-700">{{ number_format($valorisationTotal, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Au coût moyen pondéré</div>
            </flux:card>
            <flux:card class="p-4 {{ $nbAlertes > 0 ? 'border-l-4 border-red-500' : '' }}">
                <div class="text-sm {{ $nbAlertes > 0 ? 'text-red-600 font-medium' : 'text-gray-500' }} mb-1">
                    {{ $nbAlertes > 0 ? '⚠ Alertes Stock' : 'Alertes Stock' }}
                </div>
                <div class="text-2xl font-bold {{ $nbAlertes > 0 ? 'text-red-600' : 'text-green-600' }}">{{ $nbAlertes }}</div>
                <div class="text-xs text-gray-400 mt-1">{{ $nbAlertes > 0 ? 'Réapprovisionnement requis' : 'Aucune alerte' }}</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Articles Dormants</div>
                <div class="text-2xl font-bold text-yellow-600">{{ count($articlesDormants) }}</div>
                <div class="text-xs text-gray-400 mt-1">Sans mouvement depuis 90j</div>
            </flux:card>
        </div>

        {{-- Onglets --}}
        <div class="flex gap-2 border-b border-gray-200">
            <button wire:click="setTab('etat')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'etat' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-500 hover:text-gray-700' }}">
                État Stock ({{ count($etatStock) }})
            </button>
            <button wire:click="setTab('alertes')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'alertes' ? 'border-b-2 border-red-600 text-red-600' : 'text-gray-500 hover:text-gray-700' }} {{ $nbAlertes > 0 ? 'text-red-600' : '' }}">
                Alertes ({{ $nbAlertes }})
            </button>
            <button wire:click="setTab('mouvements')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'mouvements' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-500 hover:text-gray-700' }}">
                Mouvements ({{ count($mouvementsRecents) }})
            </button>
            <button wire:click="setTab('dormants')"
                class="px-4 py-2 text-sm font-medium {{ $tab === 'dormants' ? 'border-b-2 border-yellow-600 text-yellow-600' : 'text-gray-500 hover:text-gray-700' }}">
                Articles Dormants ({{ count($articlesDormants) }})
            </button>
        </div>

        {{-- Tab: État du Stock --}}
        @if($tab === 'etat')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">État du Stock</flux:heading>
                <p class="text-sm text-gray-500">{{ count($etatStock) }} lignes — Valorisation totale filtrée : {{ number_format($etatStock->sum('valeur_stock'), 2, ',', ' ') }} €</p>
            </div>
            @if($etatStock->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucun article en stock selon les filtres.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Référence</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Désignation</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Catégorie</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Dépôt</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Qté</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Alerte</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CMUP</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Valeur Stock</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($etatStock as $row)
                        @php
                            $enAlerte = $row->stock_alerte > 0 && $row->quantite <= $row->stock_alerte;
                            $rowClass = $enAlerte ? 'bg-red-50' : 'hover:bg-gray-50';
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row->reference }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">
                                {{ $row->designation }}
                                @if($enAlerte)
                                    <span class="ml-1 text-xs text-red-500">⚠</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ $row->categorie ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ $row->depot }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $enAlerte ? 'text-red-600' : ($row->quantite > 0 ? 'text-gray-800' : 'text-gray-400') }}">
                                {{ number_format($row->quantite, 2, ',', ' ') }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-400 text-xs">
                                {{ $row->stock_alerte > 0 ? number_format($row->stock_alerte, 2, ',', ' ') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ number_format($row->cout_moyen, 4, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold text-blue-700">{{ number_format($row->valeur_stock, 2, ',', ' ') }} €</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="7" class="px-4 py-3 text-gray-700">Valorisation totale</td>
                            <td class="px-4 py-3 text-right text-blue-700">{{ number_format($etatStock->sum('valeur_stock'), 2, ',', ' ') }} €</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: Alertes Stock --}}
        @if($tab === 'alertes')
        <flux:card class="p-0 overflow-hidden {{ $nbAlertes > 0 ? 'border-l-4 border-red-500' : '' }}">
            <div class="p-4 border-b {{ $nbAlertes > 0 ? 'border-red-100 bg-red-50' : 'border-gray-100' }}">
                <flux:heading size="lg" class="{{ $nbAlertes > 0 ? 'text-red-700' : '' }}">
                    {{ $nbAlertes > 0 ? '⚠ Articles en Alerte de Stock' : 'Alertes de Stock' }}
                </flux:heading>
                <p class="text-sm {{ $nbAlertes > 0 ? 'text-red-600' : 'text-gray-500' }}">
                    {{ $nbAlertes > 0 ? "$nbAlertes article(s) nécessitent un réapprovisionnement" : 'Tous les stocks sont suffisants ✅' }}
                </p>
            </div>
            @if($stockAlertes->isEmpty())
                <div class="p-8 text-center text-green-500 font-medium">✅ Aucune alerte de stock actuellement.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-red-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Référence</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Désignation</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Catégorie</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Dépôt</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Qté Actuelle</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Seuil Alerte</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Manquant</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($stockAlertes as $row)
                        <tr class="bg-red-50 hover:bg-red-100">
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row->reference }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->designation }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ $row->categorie ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ $row->depot }}</td>
                            <td class="px-4 py-3 text-right font-bold text-red-600">{{ number_format($row->quantite, 2, ',', ' ') }}</td>
                            <td class="px-4 py-3 text-right text-gray-600">{{ number_format($row->stock_alerte, 2, ',', ' ') }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $row->manquant > 0 ? 'text-red-700' : 'text-orange-600' }}">
                                {{ number_format(max($row->manquant, 0), 2, ',', ' ') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: Mouvements Récents --}}
        @if($tab === 'mouvements')
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Mouvements de Stock Récents</flux:heading>
                <p class="text-sm text-gray-500">30 derniers mouvements sur la période sélectionnée</p>
            </div>
            @if($mouvementsRecents->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucun mouvement sur cette période.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Date</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Type</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Référence</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Désignation</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Dépôt</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Quantité</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Coût Unit.</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Coût Total</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Document</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Utilisateur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($mouvementsRecents as $row)
                        @php
                            $typeColors = [
                                'entree' => 'bg-green-100 text-green-700',
                                'sortie' => 'bg-red-100 text-red-700',
                                'transfert' => 'bg-blue-100 text-blue-700',
                                'ajustement' => 'bg-yellow-100 text-yellow-700',
                            ];
                            $tc = $typeColors[$row->type] ?? 'bg-gray-100 text-gray-700';
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-xs text-gray-500">{{ \Carbon\Carbon::parse($row->date_mouvement)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-xs font-medium rounded-full {{ $tc }}">{{ ucfirst($row->type) }}</span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row->reference }}</td>
                            <td class="px-4 py-3 text-gray-800">{{ $row->designation }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ $row->depot }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ in_array($row->type, ['entree', 'transfert']) ? 'text-green-600' : 'text-red-600' }}">
                                {{ in_array($row->type, ['entree']) ? '+' : (in_array($row->type, ['sortie']) ? '-' : '') }}{{ number_format($row->quantite, 2, ',', ' ') }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-500">{{ number_format($row->cout_unitaire, 4, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-medium">{{ number_format($row->cout_total, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-xs font-mono text-gray-500">{{ $row->document_numero ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $row->user_name }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

        {{-- Tab: Articles Dormants --}}
        @if($tab === 'dormants')
        <flux:card class="p-0 overflow-hidden border-l-4 border-yellow-400">
            <div class="p-4 border-b border-yellow-100 bg-yellow-50">
                <flux:heading size="lg" class="text-yellow-700">Articles Dormants (sans mouvement depuis 90 jours)</flux:heading>
                <p class="text-sm text-yellow-600">{{ count($articlesDormants) }} article(s) actif(s) avec gestion stock, sans mouvement depuis 90 jours</p>
            </div>
            @if($articlesDormants->isEmpty())
                <div class="p-8 text-center text-green-500">Tous les articles ont eu des mouvements récents ✅</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-yellow-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Référence</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Désignation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($articlesDormants as $row)
                        <tr class="hover:bg-yellow-50">
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row->reference }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->designation }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </flux:card>
        @endif

    </div>
</x-layouts::app>
