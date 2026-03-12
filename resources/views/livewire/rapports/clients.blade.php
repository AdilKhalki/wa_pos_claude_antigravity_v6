<?php
use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $date_debut = '';
    public string $date_fin = '';
    public string $ville = '';
    public string $actif_filter = '';

    public function mount(): void
    {
        $this->date_debut = now()->startOfYear()->toDateString();
        $this->date_fin = now()->toDateString();
    }

    public function with(): array
    {
        $statutsValides = ['validee', 'partiellement_payee', 'payee'];

        // Clients avec CA
        $queryClients = DB::table('clients as c')
            ->leftJoin('factures_clients as fc', function ($join) use ($statutsValides) {
                $join->on('fc.client_id', '=', 'c.id')
                     ->whereIn('fc.statut', $statutsValides)
                     ->whereNull('fc.deleted_at');
            })
            ->whereNull('c.deleted_at');

        if ($this->ville !== '') {
            $queryClients->where('c.ville', $this->ville);
        }

        if ($this->actif_filter === '1') {
            $queryClients->where('c.actif', true);
        } elseif ($this->actif_filter === '0') {
            $queryClients->where('c.actif', false);
        }

        $clientsAvecCA = $queryClients
            ->select(
                'c.id',
                'c.code',
                'c.type',
                DB::raw("COALESCE(c.raison_sociale, CONCAT(COALESCE(c.prenom,''),' ',c.nom)) as nom_client"),
                'c.ville',
                'c.telephone',
                'c.email',
                'c.actif',
                DB::raw('COUNT(fc.id) as nb_factures'),
                DB::raw('COALESCE(SUM(fc.total_ht), 0) as ca_ht'),
                DB::raw('COALESCE(SUM(fc.total_ttc), 0) as ca_ttc'),
                DB::raw('COALESCE(SUM(fc.montant_restant), 0) as encours'),
                DB::raw('MAX(fc.date_facture) as derniere_facture')
            )
            ->groupBy('c.id', 'c.code', 'c.type', 'c.raison_sociale', 'c.prenom', 'c.nom', 'c.ville', 'c.telephone', 'c.email', 'c.actif')
            ->orderByDesc('ca_ttc')
            ->get();

        // Clients par ville
        $clientsParVilleQuery = DB::table('clients')->whereNull('deleted_at');

        if ($this->actif_filter === '1') {
            $clientsParVilleQuery->where('actif', true);
        } elseif ($this->actif_filter === '0') {
            $clientsParVilleQuery->where('actif', false);
        }

        $clientsParVille = $clientsParVilleQuery
            ->select('ville', DB::raw('COUNT(id) as nb'))
            ->whereNotNull('ville')
            ->where('ville', '!=', '')
            ->groupBy('ville')
            ->orderByDesc('nb')
            ->limit(20)
            ->get();

        // Liste des villes disponibles pour le filtre
        $villesDisponibles = DB::table('clients')
            ->whereNull('deleted_at')
            ->whereNotNull('ville')
            ->where('ville', '!=', '')
            ->select('ville')
            ->distinct()
            ->orderBy('ville')
            ->pluck('ville');

        // KPIs globaux
        $nbTotal = DB::table('clients')->whereNull('deleted_at')->count();
        $nbActifs = DB::table('clients')->whereNull('deleted_at')->where('actif', true)->count();
        $nbInactifs = $nbTotal - $nbActifs;

        // Clients sans achat sur la période
        $clientsSansAchat = DB::table('clients as c')
            ->leftJoin('factures_clients as fc', function ($join) use ($statutsValides) {
                $join->on('fc.client_id', '=', 'c.id')
                     ->whereIn('fc.statut', $statutsValides)
                     ->whereNull('fc.deleted_at');
            })
            ->whereNull('c.deleted_at')
            ->where('c.actif', true)
            ->havingRaw('COUNT(fc.id) = 0')
            ->select(
                'c.id',
                'c.code',
                DB::raw("COALESCE(c.raison_sociale, CONCAT(COALESCE(c.prenom,''),' ',c.nom)) as nom_client"),
                'c.ville',
                'c.telephone',
                'c.email'
            )
            ->groupBy('c.id', 'c.code', 'c.raison_sociale', 'c.prenom', 'c.nom', 'c.ville', 'c.telephone', 'c.email')
            ->orderBy('nom_client')
            ->limit(20)
            ->get();

        $totalCA = $clientsAvecCA->sum('ca_ttc');
        $totalEncours = $clientsAvecCA->sum('encours');

        return [
            'clientsAvecCA'      => $clientsAvecCA,
            'clientsParVille'    => $clientsParVille,
            'villesDisponibles'  => $villesDisponibles,
            'nbActifs'           => $nbActifs,
            'nbInactifs'         => $nbInactifs,
            'nbTotal'            => $nbTotal,
            'clientsSansAchat'   => $clientsSansAchat,
            'totalCA'            => $totalCA,
            'totalEncours'       => $totalEncours,
        ];
    }
}; ?>

<x-layouts::app title="Rapport Clients">
    <div class="space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">👥 Rapport Clients</flux:heading>
            <div class="text-sm text-gray-500">
                Période CA : {{ \Carbon\Carbon::parse($date_debut)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($date_fin)->format('d/m/Y') }}
            </div>
        </div>

        {{-- Filtres --}}
        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3 items-end">
                <flux:input wire:model.live="date_debut" type="date" label="Du" />
                <flux:input wire:model.live="date_fin" type="date" label="Au" />
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">Ville</label>
                    <select wire:model.live="ville" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 min-w-[160px]">
                        <option value="">Toutes les villes</option>
                        @foreach($villesDisponibles as $v)
                            <option value="{{ $v }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">Statut Client</label>
                    <select wire:model.live="actif_filter" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous</option>
                        <option value="1">Actifs uniquement</option>
                        <option value="0">Inactifs uniquement</option>
                    </select>
                </div>
                <flux:button wire:click="$set('ville', ''); $set('actif_filter', '')" variant="ghost" size="sm">
                    Réinitialiser
                </flux:button>
            </div>
        </flux:card>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Total Clients</div>
                <div class="text-2xl font-bold text-gray-800">{{ $nbTotal }}</div>
                <div class="text-xs text-gray-400 mt-1">Dans la base</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Clients Actifs</div>
                <div class="text-2xl font-bold text-green-600">{{ $nbActifs }}</div>
                <div class="text-xs text-gray-400 mt-1">{{ $nbTotal > 0 ? number_format(($nbActifs / $nbTotal) * 100, 1, ',', ' ') : '0' }} % du total</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Clients Inactifs</div>
                <div class="text-2xl font-bold text-red-400">{{ $nbInactifs }}</div>
                <div class="text-xs text-gray-400 mt-1">{{ $nbTotal > 0 ? number_format(($nbInactifs / $nbTotal) * 100, 1, ',', ' ') : '0' }} % du total</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Encours Total</div>
                <div class="text-2xl font-bold {{ $totalEncours > 0 ? 'text-red-600' : 'text-gray-800' }}">{{ number_format($totalEncours, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Montant restant dû</div>
            </flux:card>
        </div>

        {{-- CA total affiché --}}
        <flux:card class="p-4 bg-green-50 border border-green-200">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-sm text-green-700 font-medium">CA Total (période)</div>
                    <div class="text-3xl font-bold text-green-700">{{ number_format($totalCA, 2, ',', ' ') }} €</div>
                    <div class="text-xs text-green-500 mt-1">CA TTC cumulé sur la sélection</div>
                </div>
                <div class="text-green-300 text-6xl font-bold opacity-40">€</div>
            </div>
        </flux:card>

        {{-- Table: Clients avec CA --}}
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Clients — CA sur la période</flux:heading>
                <p class="text-sm text-gray-500">{{ count($clientsAvecCA) }} clients correspondant aux filtres, triés par CA décroissant</p>
            </div>
            @if($clientsAvecCA->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucun client trouvé.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Code</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Client</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Type</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Ville</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-600">Statut</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Fact.</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">CA TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Encours</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Dernière Fact.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($clientsAvecCA as $row)
                        <tr class="hover:bg-gray-50 {{ !$row->actif ? 'opacity-60' : '' }}">
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $row->code }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ trim($row->nom_client) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-1.5 py-0.5 text-xs rounded {{ $row->type === 'professionnel' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $row->type ?? 'N/A' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-500">{{ $row->ville ?? '—' }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($row->actif)
                                    <span class="px-2 py-0.5 text-xs bg-green-100 text-green-700 rounded-full">Actif</span>
                                @else
                                    <span class="px-2 py-0.5 text-xs bg-gray-100 text-gray-500 rounded-full">Inactif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_factures ?: '—' }}</td>
                            <td class="px-4 py-3 text-right {{ $row->ca_ht > 0 ? '' : 'text-gray-300' }}">{{ number_format($row->ca_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $row->ca_ttc > 0 ? 'text-green-700' : 'text-gray-300' }}">{{ number_format($row->ca_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right {{ $row->encours > 0 ? 'text-red-600 font-semibold' : 'text-gray-300' }}">{{ number_format($row->encours, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-xs text-gray-400">
                                {{ $row->derniere_facture ? \Carbon\Carbon::parse($row->derniere_facture)->format('d/m/Y') : '—' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-gray-700">Total affiché</td>
                            <td class="px-4 py-3 text-right">{{ number_format($clientsAvecCA->sum('ca_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-green-700">{{ number_format($clientsAvecCA->sum('ca_ttc'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-red-600">{{ number_format($clientsAvecCA->sum('encours'), 2, ',', ' ') }} €</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>

        {{-- Répartition par ville + Clients sans achat --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

            {{-- Clients par Ville --}}
            <flux:card class="p-0 overflow-hidden">
                <div class="p-4 border-b border-gray-100">
                    <flux:heading size="lg">Répartition par Ville</flux:heading>
                    <p class="text-sm text-gray-500">Top 20 villes</p>
                </div>
                @if($clientsParVille->isEmpty())
                    <div class="p-6 text-center text-gray-400">Aucune ville renseignée.</div>
                @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Ville</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Clients</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Barre</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @php $maxVille = $clientsParVille->max('nb'); @endphp
                            @foreach($clientsParVille as $row)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-gray-700">{{ $row->ville }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-blue-700">{{ $row->nb }}</td>
                                <td class="px-4 py-3">
                                    <div class="h-2 bg-blue-400 rounded" style="width: {{ $maxVille > 0 ? ($row->nb / $maxVille) * 120 : 0 }}px;"></div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </flux:card>

            {{-- Clients sans achat --}}
            <flux:card class="p-0 overflow-hidden border-l-4 border-yellow-400">
                <div class="p-4 border-b border-yellow-100 bg-yellow-50">
                    <flux:heading size="lg">Clients Actifs Sans Achat</flux:heading>
                    <p class="text-sm text-yellow-700">{{ count($clientsSansAchat) }} clients actifs sans facture validée</p>
                </div>
                @if($clientsSansAchat->isEmpty())
                    <div class="p-6 text-center text-green-500">Tous les clients actifs ont commandé !</div>
                @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-yellow-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Code</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Client</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Ville</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Téléphone</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($clientsSansAchat as $row)
                            <tr class="hover:bg-yellow-50">
                                <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $row->code }}</td>
                                <td class="px-4 py-3 font-medium text-gray-800">{{ trim($row->nom_client) }}</td>
                                <td class="px-4 py-3 text-gray-500">{{ $row->ville ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-500 text-xs">{{ $row->telephone ?? '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </flux:card>
        </div>

    </div>
</x-layouts::app>
