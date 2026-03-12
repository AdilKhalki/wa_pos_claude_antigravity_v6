<?php
use App\Models\Fournisseur;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $date_debut = '';
    public string $date_fin = '';
    public string $actif_filter = '';

    public function mount(): void
    {
        $this->date_debut = now()->startOfYear()->toDateString();
        $this->date_fin = now()->toDateString();
    }

    public function with(): array
    {
        // Fournisseurs avec achats
        $query = DB::table('fournisseurs as f')
            ->leftJoin('factures_fournisseurs as ff', function ($join) {
                $join->on('ff.fournisseur_id', '=', 'f.id')
                     ->whereNull('ff.deleted_at');
            })
            ->whereNull('f.deleted_at');

        // Filtrer les factures par période dans le select agrégé
        $fournisseursAvecAchats = DB::table('fournisseurs as f')
            ->leftJoin('factures_fournisseurs as ff', function ($join) {
                $join->on('ff.fournisseur_id', '=', 'f.id')
                     ->whereNull('ff.deleted_at');
            })
            ->leftJoin('commandes_fournisseurs as cf', function ($join) {
                $join->on('cf.fournisseur_id', '=', 'f.id')
                     ->whereNull('cf.deleted_at');
            })
            ->whereNull('f.deleted_at');

        if ($this->actif_filter === '1') {
            $fournisseursAvecAchats->where('f.actif', true);
        } elseif ($this->actif_filter === '0') {
            $fournisseursAvecAchats->where('f.actif', false);
        }

        $fournisseursAvecAchats = $fournisseursAvecAchats
            ->select(
                'f.id',
                'f.code',
                DB::raw("COALESCE(f.raison_sociale, f.nom) as nom_fournisseur"),
                'f.ville',
                'f.pays',
                'f.telephone',
                'f.email',
                'f.actif',
                'f.delai_livraison',
                DB::raw("COUNT(DISTINCT CASE WHEN ff.date_facture BETWEEN '{$this->date_debut}' AND '{$this->date_fin}' THEN ff.id END) as nb_factures"),
                DB::raw("COALESCE(SUM(CASE WHEN ff.date_facture BETWEEN '{$this->date_debut}' AND '{$this->date_fin}' THEN ff.total_ht ELSE 0 END), 0) as total_ht"),
                DB::raw("COALESCE(SUM(CASE WHEN ff.date_facture BETWEEN '{$this->date_debut}' AND '{$this->date_fin}' THEN ff.total_tva ELSE 0 END), 0) as total_tva"),
                DB::raw("COALESCE(SUM(CASE WHEN ff.date_facture BETWEEN '{$this->date_debut}' AND '{$this->date_fin}' THEN ff.total_ttc ELSE 0 END), 0) as total_ttc"),
                DB::raw("COUNT(DISTINCT CASE WHEN cf.date_commande BETWEEN '{$this->date_debut}' AND '{$this->date_fin}' THEN cf.id END) as nb_commandes")
            )
            ->groupBy('f.id', 'f.code', 'f.raison_sociale', 'f.nom', 'f.ville', 'f.pays', 'f.telephone', 'f.email', 'f.actif', 'f.delai_livraison')
            ->orderByDesc('total_ttc')
            ->get();

        // KPIs
        $totalAchats = $fournisseursAvecAchats->sum('total_ttc');
        $nbFournisseurs = DB::table('fournisseurs')->whereNull('deleted_at')->count();
        $nbActifs = DB::table('fournisseurs')->whereNull('deleted_at')->where('actif', true)->count();
        $nbInactifs = $nbFournisseurs - $nbActifs;

        // Fournisseurs sans achat sur la période
        $fournisseursSansAchat = $fournisseursAvecAchats->filter(fn($f) => $f->nb_factures == 0 && $f->actif)->count();

        // Répartition par pays
        $fournisseursParPays = DB::table('fournisseurs')
            ->whereNull('deleted_at')
            ->whereNotNull('pays')
            ->where('pays', '!=', '')
            ->select('pays', DB::raw('COUNT(id) as nb'))
            ->groupBy('pays')
            ->orderByDesc('nb')
            ->limit(10)
            ->get();

        return [
            'fournisseursAvecAchats' => $fournisseursAvecAchats,
            'totalAchats'            => $totalAchats,
            'nbFournisseurs'         => $nbFournisseurs,
            'nbActifs'               => $nbActifs,
            'nbInactifs'             => $nbInactifs,
            'fournisseursSansAchat'  => $fournisseursSansAchat,
            'fournisseursParPays'    => $fournisseursParPays,
        ];
    }
}; ?>

<x-layouts::app title="Rapport Fournisseurs">
    <div class="space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">🏭 Rapport Fournisseurs</flux:heading>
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
                    <label class="text-sm font-medium text-gray-700">Statut Fournisseur</label>
                    <select wire:model.live="actif_filter" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous</option>
                        <option value="1">Actifs uniquement</option>
                        <option value="0">Inactifs uniquement</option>
                    </select>
                </div>
                <flux:button wire:click="$set('actif_filter', '')" variant="ghost" size="sm">
                    Réinitialiser
                </flux:button>
            </div>
        </flux:card>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Total Fournisseurs</div>
                <div class="text-2xl font-bold text-gray-800">{{ $nbFournisseurs }}</div>
                <div class="text-xs text-gray-400 mt-1">Dans la base</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Fournisseurs Actifs</div>
                <div class="text-2xl font-bold text-green-600">{{ $nbActifs }}</div>
                <div class="text-xs text-gray-400 mt-1">{{ $nbFournisseurs > 0 ? number_format(($nbActifs / $nbFournisseurs) * 100, 1, ',', ' ') : '0' }} % du total</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Total Achats TTC</div>
                <div class="text-2xl font-bold text-blue-600">{{ number_format($totalAchats, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Sur la période</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">Sans Achat (période)</div>
                <div class="text-2xl font-bold text-yellow-600">{{ $fournisseursSansAchat }}</div>
                <div class="text-xs text-gray-400 mt-1">Fournisseurs actifs sans facture</div>
            </flux:card>
        </div>

        {{-- Table principale --}}
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Fournisseurs — Achats sur la période</flux:heading>
                <p class="text-sm text-gray-500">{{ count($fournisseursAvecAchats) }} fournisseurs, triés par montant d'achat TTC décroissant</p>
            </div>
            @if($fournisseursAvecAchats->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucun fournisseur trouvé.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">#</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Code</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Fournisseur</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Ville / Pays</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-600">Statut</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Délai Livr.</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Factures</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Commandes</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total Achats HT</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">TVA</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total Achats TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">% Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($fournisseursAvecAchats as $index => $row)
                        <tr class="hover:bg-gray-50 {{ !$row->actif ? 'opacity-60' : '' }}">
                            <td class="px-4 py-3 text-gray-400">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $row->code }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->nom_fournisseur }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs">
                                {{ $row->ville ?? '—' }}
                                @if($row->pays) <span class="text-gray-400">({{ $row->pays }})</span> @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($row->actif)
                                    <span class="px-2 py-0.5 text-xs bg-green-100 text-green-700 rounded-full">Actif</span>
                                @else
                                    <span class="px-2 py-0.5 text-xs bg-gray-100 text-gray-500 rounded-full">Inactif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right text-gray-500">
                                {{ $row->delai_livraison ? $row->delai_livraison . 'j' : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_factures ?: '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ $row->nb_commandes ?: '—' }}</td>
                            <td class="px-4 py-3 text-right {{ $row->total_ht > 0 ? '' : 'text-gray-300' }}">{{ number_format($row->total_ht, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-400 text-xs">{{ number_format($row->total_tva, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $row->total_ttc > 0 ? 'text-blue-700' : 'text-gray-300' }}">{{ number_format($row->total_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-400 text-xs">
                                @if($totalAchats > 0 && $row->total_ttc > 0)
                                    {{ number_format(($row->total_ttc / $totalAchats) * 100, 1, ',', ' ') }} %
                                @else —
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="8" class="px-4 py-3 text-gray-700">Total affiché</td>
                            <td class="px-4 py-3 text-right">{{ number_format($fournisseursAvecAchats->sum('total_ht'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-gray-400">{{ number_format($fournisseursAvecAchats->sum('total_tva'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-blue-700">{{ number_format($fournisseursAvecAchats->sum('total_ttc'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right">100 %</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>

        {{-- Répartition par pays --}}
        @if($fournisseursParPays->isNotEmpty())
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Répartition par Pays</flux:heading>
                <p class="text-sm text-gray-500">Origine géographique des fournisseurs</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Pays</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Fournisseurs</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Proportion</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $totalParPays = $fournisseursParPays->sum('nb'); @endphp
                        @foreach($fournisseursParPays as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-700">{{ $row->pays }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-blue-700">{{ $row->nb }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 bg-blue-400 rounded" style="width: {{ $totalParPays > 0 ? ($row->nb / $totalParPays) * 120 : 0 }}px;"></div>
                                    <span class="text-xs text-gray-400">{{ $totalParPays > 0 ? number_format(($row->nb / $totalParPays) * 100, 1, ',', ' ') : 0 }} %</span>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </flux:card>
        @endif

    </div>
</x-layouts::app>
