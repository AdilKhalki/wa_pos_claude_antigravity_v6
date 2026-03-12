<?php
use App\Models\BonLivraison;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $date_debut = '';
    public string $date_fin = '';
    public string $statut = '';

    public function mount(): void
    {
        $this->date_debut = now()->startOfYear()->toDateString();
        $this->date_fin = now()->toDateString();
    }

    public function with(): array
    {
        $query = DB::table('bons_livraison as bl')
            ->join('clients as c', 'bl.client_id', '=', 'c.id')
            ->whereBetween('bl.date_bl', [$this->date_debut, $this->date_fin])
            ->whereNull('bl.deleted_at');

        if ($this->statut !== '') {
            $query->where('bl.statut', $this->statut);
        }

        // BL par client
        $blParClient = (clone $query)
            ->select(
                'c.id',
                DB::raw("COALESCE(c.raison_sociale, CONCAT(COALESCE(c.prenom,''),' ',c.nom)) as nom_client"),
                'c.code',
                'c.ville',
                DB::raw('COUNT(bl.id) as nb_bl'),
                DB::raw('SUM(bl.total_ht) as total_ht'),
                DB::raw('SUM(bl.total_ttc) as total_ttc'),
                DB::raw("SUM(CASE WHEN bl.statut = 'valide' THEN 1 ELSE 0 END) as nb_valides"),
                DB::raw("SUM(CASE WHEN bl.statut = 'facture' THEN 1 ELSE 0 END) as nb_factures_bl"),
                DB::raw("SUM(CASE WHEN bl.statut = 'annule' THEN 1 ELSE 0 END) as nb_annules")
            )
            ->groupBy('c.id', 'c.raison_sociale', 'c.prenom', 'c.nom', 'c.code', 'c.ville')
            ->orderByDesc('total_ttc')
            ->get();

        // BL par statut
        $blStatutsQuery = DB::table('bons_livraison')
            ->whereBetween('date_bl', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at');

        $blStatuts = $blStatutsQuery
            ->select(
                'statut',
                DB::raw('COUNT(id) as nb'),
                DB::raw('SUM(total_ht) as total_ht'),
                DB::raw('SUM(total_ttc) as total_ttc')
            )
            ->groupBy('statut')
            ->orderBy('statut')
            ->get();

        // BL non facturés (statut = 'valide')
        $blNonFactures = DB::table('bons_livraison as bl')
            ->join('clients as c', 'bl.client_id', '=', 'c.id')
            ->where('bl.statut', 'valide')
            ->whereNull('bl.deleted_at')
            ->select(
                'bl.id',
                'bl.numero',
                'bl.date_bl',
                'bl.total_ht',
                'bl.total_ttc',
                'bl.statut',
                DB::raw("COALESCE(c.raison_sociale, CONCAT(COALESCE(c.prenom,''),' ',c.nom)) as nom_client"),
                'c.code as code_client'
            )
            ->orderBy('bl.date_bl')
            ->limit(50)
            ->get();

        // KPIs
        $totalBLQuery = DB::table('bons_livraison')
            ->whereBetween('date_bl', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at');

        $totalBL = $totalBLQuery->count();
        $totalLivres = $totalBLQuery->clone()->whereIn('statut', ['valide', 'facture'])->count();
        $totalEnAttente = $totalBLQuery->clone()->where('statut', 'brouillon')->count();
        $nbNonFactures = DB::table('bons_livraison')->where('statut', 'valide')->whereNull('deleted_at')->count();

        $montantNonFacture = DB::table('bons_livraison')
            ->where('statut', 'valide')
            ->whereNull('deleted_at')
            ->sum('total_ttc');

        return [
            'blParClient'       => $blParClient,
            'blStatuts'         => $blStatuts,
            'blNonFactures'     => $blNonFactures,
            'totalBL'           => $totalBL,
            'totalLivres'       => $totalLivres,
            'totalEnAttente'    => $totalEnAttente,
            'nbNonFactures'     => $nbNonFactures,
            'montantNonFacture' => $montantNonFacture,
        ];
    }
}; ?>

<x-layouts::app title="Rapport Bons de Livraison">
    <div class="space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">🚚 Rapport Bons de Livraison</flux:heading>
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
                    <label class="text-sm font-medium text-gray-700">Statut</label>
                    <select wire:model.live="statut" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous les statuts</option>
                        <option value="brouillon">Brouillon</option>
                        <option value="valide">Validé</option>
                        <option value="facture">Facturé</option>
                        <option value="annule">Annulé</option>
                    </select>
                </div>
                <flux:button wire:click="$set('statut', '')" variant="ghost" size="sm">
                    Réinitialiser
                </flux:button>
            </div>
        </flux:card>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Total BL</div>
                <div class="text-2xl font-bold text-gray-800">{{ $totalBL }}</div>
                <div class="text-xs text-gray-400 mt-1">Sur la période</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">BL Livrés</div>
                <div class="text-2xl font-bold text-green-600">{{ $totalLivres }}</div>
                <div class="text-xs text-gray-400 mt-1">Validés + Facturés</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">En Attente</div>
                <div class="text-2xl font-bold text-yellow-600">{{ $totalEnAttente }}</div>
                <div class="text-xs text-gray-400 mt-1">Brouillons</div>
            </flux:card>
            <flux:card class="p-4 border-l-4 border-orange-400">
                <div class="text-sm text-orange-600 mb-1 font-medium">⚠ Non Facturés</div>
                <div class="text-2xl font-bold text-orange-600">{{ $nbNonFactures }}</div>
                <div class="text-xs text-orange-400 mt-1">{{ number_format($montantNonFacture, 2, ',', ' ') }} € TTC</div>
            </flux:card>
        </div>

        {{-- Statuts récapitulatifs --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach($blStatuts as $s)
            @php
                $colors = [
                    'brouillon' => 'bg-gray-100 text-gray-700 border-gray-300',
                    'valide' => 'bg-green-50 text-green-700 border-green-300',
                    'facture' => 'bg-blue-50 text-blue-700 border-blue-300',
                    'annule' => 'bg-red-50 text-red-700 border-red-300',
                ];
                $color = $colors[$s->statut] ?? 'bg-gray-50 text-gray-700 border-gray-300';
            @endphp
            <flux:card class="p-4 border {{ $color }}">
                <div class="text-sm font-medium mb-1">{{ ucfirst($s->statut) }}</div>
                <div class="text-xl font-bold">{{ $s->nb }} BL</div>
                <div class="text-xs mt-1">{{ number_format($s->total_ttc, 2, ',', ' ') }} € TTC</div>
            </flux:card>
            @endforeach
        </div>

        {{-- BL par Client --}}
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">BL par Client</flux:heading>
                <p class="text-sm text-gray-500">Répartition des bons de livraison par client sur la période</p>
            </div>
            @if($blParClient->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune donnée sur cette période.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Code</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Client</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Ville</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb BL</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Validés</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Facturés</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Annulés</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total TTC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($blParClient as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $row->code }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ trim($row->nom_client) }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $row->ville ?? '—' }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ $row->nb_bl }}</td>
                            <td class="px-4 py-3 text-right text-green-600">{{ $row->nb_valides }}</td>
                            <td class="px-4 py-3 text-right text-blue-600">{{ $row->nb_factures_bl }}</td>
                            <td class="px-4 py-3 text-right text-red-400">{{ $row->nb_annules }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($row->total_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold text-blue-700">{{ number_format($row->total_ttc, 2, ',', ' ') }} €</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-gray-700">Total</td>
                            <td class="px-4 py-3 text-right">{{ $blParClient->sum('nb_bl') }}</td>
                            <td class="px-4 py-3 text-right text-green-600">{{ $blParClient->sum('nb_valides') }}</td>
                            <td class="px-4 py-3 text-right text-blue-600">{{ $blParClient->sum('nb_factures_bl') }}</td>
                            <td class="px-4 py-3 text-right text-red-400">{{ $blParClient->sum('nb_annules') }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($blParClient->sum('total_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-blue-700">{{ number_format($blParClient->sum('total_ttc'), 2, ',', ' ') }} €</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>

        {{-- BL Non Facturés --}}
        <flux:card class="p-0 overflow-hidden border-l-4 border-orange-400">
            <div class="p-4 border-b border-orange-100 bg-orange-50">
                <div class="flex items-center gap-2">
                    <flux:heading size="lg" class="text-orange-700">⚠ BL Non Facturés</flux:heading>
                    <span class="px-2 py-0.5 text-xs font-semibold bg-orange-200 text-orange-800 rounded-full">{{ $nbNonFactures }} BL</span>
                </div>
                <p class="text-sm text-orange-600">Bons de livraison validés en attente de facturation — Montant total : <strong>{{ number_format($montantNonFacture, 2, ',', ' ') }} € TTC</strong></p>
            </div>
            @if($blNonFactures->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucun BL non facturé. ✅</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-orange-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Numéro</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Client</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Date BL</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Jours</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total TTC</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-600">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($blNonFactures as $bl)
                        @php
                            $nbJours = \Carbon\Carbon::parse($bl->date_bl)->diffInDays(now());
                            $urgence = $nbJours > 30 ? 'text-red-600 font-bold' : ($nbJours > 14 ? 'text-orange-600 font-semibold' : 'text-gray-500');
                        @endphp
                        <tr class="hover:bg-orange-50">
                            <td class="px-4 py-3 font-mono text-xs font-medium text-gray-700">{{ $bl->numero }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ trim($bl->nom_client) }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ \Carbon\Carbon::parse($bl->date_bl)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-right {{ $urgence }}">{{ $nbJours }}j</td>
                            <td class="px-4 py-3 text-right">{{ number_format($bl->total_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ number_format($bl->total_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">Validé</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-orange-50 font-semibold">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-gray-700">Total non facturé</td>
                            <td class="px-4 py-3 text-right">{{ number_format($blNonFactures->sum('total_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-orange-700">{{ number_format($blNonFactures->sum('total_ttc'), 2, ',', ' ') }} €</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>

    </div>
</x-layouts::app>
