<?php
use App\Models\FactureClient;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $date_debut = '';
    public string $date_fin = '';
    public string $statut_filter = '';

    public function mount(): void
    {
        $this->date_debut = now()->startOfYear()->toDateString();
        $this->date_fin = now()->toDateString();
    }

    public function with(): array
    {
        $statutsActifs = ['validee', 'partiellement_payee'];

        // Factures impayées (toutes dates)
        $queryImpayees = DB::table('factures_clients as fc')
            ->join('clients as c', 'fc.client_id', '=', 'c.id')
            ->whereIn('fc.statut', $statutsActifs)
            ->whereNull('fc.deleted_at');

        if ($this->statut_filter !== '') {
            $queryImpayees->where('fc.statut', $this->statut_filter);
        }

        $facturesImpayees = $queryImpayees
            ->select(
                'fc.id',
                'fc.numero',
                'fc.date_facture',
                'fc.date_echeance',
                'fc.statut',
                'fc.total_ttc',
                'fc.montant_paye',
                'fc.montant_restant',
                DB::raw("COALESCE(c.raison_sociale, CONCAT(COALESCE(c.prenom,''),' ',c.nom)) as nom_client"),
                'c.code as code_client'
            )
            ->orderBy('fc.date_echeance')
            ->limit(50)
            ->get();

        // Factures en retard (date_echeance dépassée)
        $facturesEnRetard = DB::table('factures_clients as fc')
            ->join('clients as c', 'fc.client_id', '=', 'c.id')
            ->whereIn('fc.statut', $statutsActifs)
            ->where('fc.date_echeance', '<', now()->toDateString())
            ->whereNull('fc.deleted_at')
            ->select(
                'fc.id',
                'fc.numero',
                'fc.date_facture',
                'fc.date_echeance',
                'fc.statut',
                'fc.total_ttc',
                'fc.montant_paye',
                'fc.montant_restant',
                DB::raw("COALESCE(c.raison_sociale, CONCAT(COALESCE(c.prenom,''),' ',c.nom)) as nom_client"),
                'c.code as code_client',
                'c.telephone'
            )
            ->orderBy('fc.date_echeance')
            ->get();

        // Balance âgée (toutes factures impayées)
        $balanceRows = DB::table('factures_clients as fc')
            ->join('clients as c', 'fc.client_id', '=', 'c.id')
            ->whereIn('fc.statut', $statutsActifs)
            ->whereNull('fc.deleted_at')
            ->where('fc.montant_restant', '>', 0)
            ->select('fc.date_echeance', 'fc.montant_restant', DB::raw("COALESCE(c.raison_sociale, CONCAT(COALESCE(c.prenom,''),' ',c.nom)) as nom_client"))
            ->get();

        $today = now();
        $balanceAgee = [
            'non_echu'  => ['label' => 'Non échu', 'nb' => 0, 'montant' => 0, 'color' => 'green'],
            'j0_30'     => ['label' => '0 – 30 j', 'nb' => 0, 'montant' => 0, 'color' => 'yellow'],
            'j31_60'    => ['label' => '31 – 60 j', 'nb' => 0, 'montant' => 0, 'color' => 'orange'],
            'j61_90'    => ['label' => '61 – 90 j', 'nb' => 0, 'montant' => 0, 'color' => 'red'],
            'sup_90'    => ['label' => '> 90 j', 'nb' => 0, 'montant' => 0, 'color' => 'darkred'],
        ];

        foreach ($balanceRows as $row) {
            $echeance = \Carbon\Carbon::parse($row->date_echeance);
            $retard = $today->diffInDays($echeance, false); // négatif si en retard

            if ($retard > 0) {
                $balanceAgee['non_echu']['nb']++;
                $balanceAgee['non_echu']['montant'] += $row->montant_restant;
            } elseif ($retard >= -30) {
                $balanceAgee['j0_30']['nb']++;
                $balanceAgee['j0_30']['montant'] += $row->montant_restant;
            } elseif ($retard >= -60) {
                $balanceAgee['j31_60']['nb']++;
                $balanceAgee['j31_60']['montant'] += $row->montant_restant;
            } elseif ($retard >= -90) {
                $balanceAgee['j61_90']['nb']++;
                $balanceAgee['j61_90']['montant'] += $row->montant_restant;
            } else {
                $balanceAgee['sup_90']['nb']++;
                $balanceAgee['sup_90']['montant'] += $row->montant_restant;
            }
        }

        // TVA collectée (factures clients)
        $tvaCollectee = DB::table('factures_clients')
            ->whereIn('statut', ['validee', 'partiellement_payee', 'payee'])
            ->whereBetween('date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at')
            ->sum('total_tva');

        // TVA déductible (factures fournisseurs)
        $tvaDeductible = DB::table('factures_fournisseurs')
            ->whereIn('statut', ['validee', 'partiellement_payee', 'payee'])
            ->whereBetween('date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at')
            ->sum('total_tva');

        // Par statut sur la période
        $parStatutQuery = DB::table('factures_clients')
            ->whereBetween('date_facture', [$this->date_debut, $this->date_fin])
            ->whereNull('deleted_at');

        if ($this->statut_filter !== '') {
            $parStatutQuery->where('statut', $this->statut_filter);
        }

        $parStatut = $parStatutQuery
            ->select('statut', DB::raw('COUNT(id) as nb'), DB::raw('SUM(total_ht) as total_ht'), DB::raw('SUM(total_ttc) as total_ttc'), DB::raw('SUM(montant_restant) as montant_restant'))
            ->groupBy('statut')
            ->orderBy('statut')
            ->get();

        return [
            'facturesImpayees'  => $facturesImpayees,
            'facturesEnRetard'  => $facturesEnRetard,
            'balanceAgee'       => $balanceAgee,
            'tvaCollectee'      => $tvaCollectee,
            'tvaDeductible'     => $tvaDeductible,
            'tvaNette'          => $tvaCollectee - $tvaDeductible,
            'parStatut'         => $parStatut,
            'nbImpayees'        => $facturesImpayees->count(),
            'nbEnRetard'        => $facturesEnRetard->count(),
            'montantImpaye'     => $facturesImpayees->sum('montant_restant'),
            'montantEnRetard'   => $facturesEnRetard->sum('montant_restant'),
        ];
    }
}; ?>

<x-layouts::app title="Rapport Factures">
    <div class="space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">🧾 Rapport Factures</flux:heading>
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
                    <select wire:model.live="statut_filter" class="border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Tous les statuts</option>
                        <option value="brouillon">Brouillon</option>
                        <option value="validee">Validée</option>
                        <option value="partiellement_payee">Part. payée</option>
                        <option value="payee">Payée</option>
                        <option value="annulee">Annulée</option>
                    </select>
                </div>
                <flux:button wire:click="$set('statut_filter', '')" variant="ghost" size="sm">
                    Réinitialiser
                </flux:button>
            </div>
        </flux:card>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <flux:card class="p-4 border-l-4 border-yellow-400">
                <div class="text-sm text-yellow-700 mb-1 font-medium">Factures Impayées</div>
                <div class="text-2xl font-bold text-yellow-700">{{ $nbImpayees }}</div>
                <div class="text-sm font-semibold text-yellow-600 mt-1">{{ number_format($montantImpaye, 2, ',', ' ') }} €</div>
            </flux:card>
            <flux:card class="p-4 border-l-4 border-red-500">
                <div class="text-sm text-red-700 mb-1 font-medium">⚠ En Retard</div>
                <div class="text-2xl font-bold text-red-600">{{ $nbEnRetard }}</div>
                <div class="text-sm font-semibold text-red-500 mt-1">{{ number_format($montantEnRetard, 2, ',', ' ') }} €</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">TVA Collectée</div>
                <div class="text-2xl font-bold text-blue-700">{{ number_format($tvaCollectee, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">Factures clients validées</div>
            </flux:card>
            <flux:card class="p-4">
                <div class="text-sm text-gray-500 mb-1">TVA Déductible</div>
                <div class="text-2xl font-bold text-green-700">{{ number_format($tvaDeductible, 2, ',', ' ') }} €</div>
                <div class="text-xs text-gray-400 mt-1">
                    TVA nette à payer :
                    <span class="{{ $tvaNette >= 0 ? 'text-blue-600' : 'text-green-600' }} font-semibold">
                        {{ number_format($tvaNette, 2, ',', ' ') }} €
                    </span>
                </div>
            </flux:card>
        </div>

        {{-- Répartition par statut --}}
        @if($parStatut->isNotEmpty())
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
            @foreach($parStatut as $s)
            @php
                $colors = [
                    'brouillon' => 'bg-gray-100 text-gray-700',
                    'validee' => 'bg-blue-100 text-blue-700',
                    'partiellement_payee' => 'bg-yellow-100 text-yellow-700',
                    'payee' => 'bg-green-100 text-green-700',
                    'annulee' => 'bg-red-100 text-red-700',
                ];
                $color = $colors[$s->statut] ?? 'bg-gray-100 text-gray-700';
            @endphp
            <flux:card class="p-3 {{ $color }}">
                <div class="text-xs font-medium mb-1">{{ ucfirst(str_replace('_', ' ', $s->statut)) }}</div>
                <div class="text-xl font-bold">{{ $s->nb }}</div>
                <div class="text-xs mt-0.5">{{ number_format($s->total_ttc, 0, ',', ' ') }} €</div>
            </flux:card>
            @endforeach
        </div>
        @endif

        {{-- Balance Âgée --}}
        <flux:card class="p-0 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <flux:heading size="lg">Balance Âgée</flux:heading>
                <p class="text-sm text-gray-500">Répartition des impayés par ancienneté d'échéance</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Tranche</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Nb Factures</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Montant Restant</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">% du Total</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Barre</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $totalBalance = collect($balanceAgee)->sum('montant'); @endphp
                        @foreach($balanceAgee as $key => $tranche)
                        @php
                            $bgColors = [
                                'green' => 'bg-green-100',
                                'yellow' => 'bg-yellow-100',
                                'orange' => 'bg-orange-100',
                                'red' => 'bg-red-100',
                                'darkred' => 'bg-red-200',
                            ];
                            $barColors = [
                                'green' => 'bg-green-400',
                                'yellow' => 'bg-yellow-400',
                                'orange' => 'bg-orange-400',
                                'red' => 'bg-red-400',
                                'darkred' => 'bg-red-600',
                            ];
                            $textColors = [
                                'green' => 'text-green-700',
                                'yellow' => 'text-yellow-700',
                                'orange' => 'text-orange-700',
                                'red' => 'text-red-700',
                                'darkred' => 'text-red-800',
                            ];
                            $bg = $bgColors[$tranche['color']] ?? 'bg-gray-50';
                            $bar = $barColors[$tranche['color']] ?? 'bg-gray-400';
                            $txt = $textColors[$tranche['color']] ?? 'text-gray-700';
                            $pct = $totalBalance > 0 ? ($tranche['montant'] / $totalBalance) * 100 : 0;
                        @endphp
                        <tr class="{{ $tranche['montant'] > 0 ? $bg : '' }} hover:opacity-90">
                            <td class="px-4 py-3 font-semibold {{ $txt }}">{{ $tranche['label'] }}</td>
                            <td class="px-4 py-3 text-right {{ $txt }}">{{ $tranche['nb'] }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $txt }}">{{ number_format($tranche['montant'], 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right {{ $txt }}">{{ number_format($pct, 1, ',', ' ') }} %</td>
                            <td class="px-4 py-3">
                                @if($tranche['montant'] > 0)
                                <div class="h-3 {{ $bar }} rounded" style="width: {{ min($pct * 1.4, 140) }}px;"></div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-4 py-3 text-gray-700">Total impayé</td>
                            <td class="px-4 py-3 text-right">{{ collect($balanceAgee)->sum('nb') }}</td>
                            <td class="px-4 py-3 text-right text-red-600">{{ number_format($totalBalance, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right">100 %</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </flux:card>

        {{-- Factures en retard --}}
        <flux:card class="p-0 overflow-hidden border-l-4 border-red-500">
            <div class="p-4 border-b border-red-100 bg-red-50">
                <div class="flex items-center gap-2">
                    <flux:heading size="lg" class="text-red-700">⚠ Factures en Retard de Paiement</flux:heading>
                    <span class="px-2 py-0.5 text-xs font-semibold bg-red-200 text-red-800 rounded-full">{{ $nbEnRetard }}</span>
                </div>
                <p class="text-sm text-red-600">Montant total en retard : <strong>{{ number_format($montantEnRetard, 2, ',', ' ') }} €</strong></p>
            </div>
            @if($facturesEnRetard->isEmpty())
                <div class="p-8 text-center text-gray-400">Aucune facture en retard. ✅</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-red-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">N° Facture</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Client</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Date Fact.</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Échéance</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Retard</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Total TTC</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Payé</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Restant</th>
                            <th class="px-4 py-3 text-center font-medium text-gray-600">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($facturesEnRetard as $facture)
                        @php
                            $retardJours = \Carbon\Carbon::parse($facture->date_echeance)->diffInDays(now());
                            $retardClass = $retardJours > 90 ? 'text-red-800 font-bold' : ($retardJours > 60 ? 'text-red-600 font-bold' : ($retardJours > 30 ? 'text-orange-600 font-semibold' : 'text-yellow-600'));
                        @endphp
                        <tr class="hover:bg-red-50">
                            <td class="px-4 py-3 font-mono text-xs font-medium text-gray-700">{{ $facture->numero }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ trim($facture->nom_client) }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ \Carbon\Carbon::parse($facture->date_facture)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-red-600 font-semibold text-xs">{{ \Carbon\Carbon::parse($facture->date_echeance)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-right {{ $retardClass }}">{{ $retardJours }}j</td>
                            <td class="px-4 py-3 text-right">{{ number_format($facture->total_ttc, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-green-600">{{ number_format($facture->montant_paye, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right font-bold text-red-600">{{ number_format($facture->montant_restant, 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-center">
                                @php
                                    $stColors = ['validee' => 'bg-blue-100 text-blue-700', 'partiellement_payee' => 'bg-yellow-100 text-yellow-700'];
                                    $stC = $stColors[$facture->statut] ?? 'bg-gray-100 text-gray-600';
                                @endphp
                                <span class="px-2 py-0.5 text-xs rounded-full {{ $stC }}">
                                    {{ str_replace('_', ' ', $facture->statut) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-red-50 font-semibold">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-gray-700">Total en retard</td>
                            <td class="px-4 py-3 text-right">{{ number_format($facturesEnRetard->sum('total_ttc'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-green-600">{{ number_format($facturesEnRetard->sum('montant_paye'), 2, ',', ' ') }} €</td>
                            <td class="px-4 py-3 text-right text-red-700">{{ number_format($facturesEnRetard->sum('montant_restant'), 2, ',', ' ') }} €</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </flux:card>

    </div>
</x-layouts::app>
