<?php

use App\Models\BonReception;
use App\Models\FactureFournisseur;
use App\Models\Fournisseur;
use App\Models\ModeReglement;
use App\Services\DocumentNumerotationService;
use Livewire\Volt\Component;

new class extends Component {

    public ?int $factureId = null;
    public string $numero = '';
    public string $date_facture = '';
    public string $date_echeance = '';
    public int $fournisseur_id = 0;
    public string $br_id = '';
    public string $mode_reglement_id = '';
    public string $numero_fournisseur = '';
    public string $statut = 'brouillon';
    public string $notes = '';

    public float $total_ht = 0;
    public float $total_tva = 0;
    public float $total_ttc = 0;
    public float $montant_paye = 0;
    public float $montant_restant = 0;

    public array $lignes = [];

    public function mount(?int $id = null, ?int $br = null): void
    {
        $this->date_facture = now()->toDateString();
        $this->date_echeance = now()->addDays(30)->toDateString();

        if ($id) {
            $f = FactureFournisseur::with('lignes')->findOrFail($id);
            $this->factureId = $f->id;
            $this->numero = $f->numero;
            $this->date_facture = $f->date_facture->toDateString();
            $this->date_echeance = $f->date_echeance?->toDateString() ?? '';
            $this->fournisseur_id = $f->fournisseur_id;
            $this->br_id = (string) ($f->bon_reception_id ?? '');
            $this->mode_reglement_id = (string) ($f->mode_reglement_id ?? '');
            $this->numero_fournisseur = $f->numero_fournisseur ?? '';
            $this->statut = $f->statut;
            $this->notes = $f->notes ?? '';
            $this->total_ht = (float) $f->total_ht;
            $this->total_tva = (float) $f->total_tva;
            $this->total_ttc = (float) $f->total_ttc;
            $this->montant_paye = (float) $f->montant_paye;
            $this->montant_restant = (float) $f->montant_restant;

            $this->lignes = $f->lignes->map(fn ($l) => [
                'designation'      => $l->designation,
                'reference'        => $l->article?->reference ?? '',
                'quantite'         => (float) $l->quantite,
                'prix_unitaire_ht' => (float) $l->prix_unitaire_ht,
                'remise_pct'       => (float) $l->remise_pct,
                'taux_tva'         => (float) $l->taux_tva,
                'montant_ht'       => (float) ($l->prix_net_ht * $l->quantite),
                'montant_ttc'      => (float) $l->montant_ttc,
            ])->toArray();
        } elseif ($br) {
            $bonReception = BonReception::with('lignes.article')->findOrFail($br);
            $this->fournisseur_id = $bonReception->fournisseur_id;
            $this->br_id = (string) $br;
            $this->lignes = $bonReception->lignes->map(fn ($l) => [
                'designation'      => $l->designation,
                'reference'        => $l->article?->reference ?? '',
                'quantite'         => (float) $l->quantite,
                'prix_unitaire_ht' => (float) $l->prix_unitaire_ht,
                'remise_pct'       => (float) $l->remise_pct,
                'taux_tva'         => (float) $l->taux_tva,
                'montant_ht'       => round((float) $l->prix_net_ht * (float) $l->quantite, 4),
                'montant_ttc'      => (float) $l->montant_ttc,
            ])->toArray();
            $this->calculerTotaux();
        } else {
            $this->lignes = [[
                'designation' => '', 'reference' => '', 'quantite' => 1,
                'prix_unitaire_ht' => 0, 'remise_pct' => 0, 'taux_tva' => 20,
                'montant_ht' => 0, 'montant_ttc' => 0,
            ]];
        }
    }

    private function calculerTotaux(): void
    {
        $this->total_ht = round(collect($this->lignes)->sum('montant_ht'), 2);
        $this->total_ttc = round(collect($this->lignes)->sum('montant_ttc'), 2);
        $this->total_tva = round($this->total_ttc - $this->total_ht, 2);
        $this->montant_restant = $this->total_ttc - $this->montant_paye;
    }

    public function save(): void
    {
        $this->validate([
            'fournisseur_id' => 'required|exists:fournisseurs,id',
            'date_facture'   => 'required|date',
        ]);

        $numerotation = app(DocumentNumerotationService::class);

        $data = [
            'fournisseur_id'    => $this->fournisseur_id,
            'bon_reception_id'  => $this->br_id ?: null,
            'mode_reglement_id' => $this->mode_reglement_id ?: null,
            'user_id'           => auth()->id(),
            'date_facture'      => $this->date_facture,
            'date_echeance'     => $this->date_echeance ?: null,
            'numero_fournisseur' => $this->numero_fournisseur ?: null,
            'statut'            => $this->statut,
            'notes'             => $this->notes,
            'total_ht'          => $this->total_ht,
            'total_tva'         => $this->total_tva,
            'total_ttc'         => $this->total_ttc,
            'montant_paye'      => $this->montant_paye,
            'montant_restant'   => $this->total_ttc - $this->montant_paye,
        ];

        if ($this->factureId) {
            $facture = FactureFournisseur::findOrFail($this->factureId);
            $facture->update($data);
            $facture->lignes()->delete();
        } else {
            $data['numero'] = $numerotation->generer('facture_fournisseur');
            $facture = FactureFournisseur::create($data);
            $this->factureId = $facture->id;
            $this->numero = $facture->numero;

            if ($this->br_id) {
                BonReception::find($this->br_id)?->update(['statut' => 'facture']);
            }
        }

        foreach ($this->lignes as $ordre => $l) {
            $prixNet = $l['prix_unitaire_ht'] * (1 - $l['remise_pct'] / 100);
            $facture->lignes()->create([
                'ordre'            => $ordre,
                'designation'      => $l['designation'],
                'quantite'         => $l['quantite'],
                'prix_unitaire_ht' => $l['prix_unitaire_ht'],
                'remise_pct'       => $l['remise_pct'],
                'prix_net_ht'      => round($prixNet, 4),
                'taux_tva'         => $l['taux_tva'],
                'montant_tva'      => round($l['montant_ht'] * $l['taux_tva'] / 100, 4),
                'montant_ttc'      => $l['montant_ttc'],
            ]);
        }

        session()->flash('success', "Facture {$facture->numero} enregistrée.");
    }

    public function valider(): void
    {
        $this->save();
        FactureFournisseur::findOrFail($this->factureId)->update([
            'statut'          => 'validee',
            'montant_restant' => $this->total_ttc,
        ]);
        $this->statut = 'validee';
        session()->flash('success', "Facture {$this->numero} validée.");
    }

    public function with(): array
    {
        return [
            'fournisseurs'   => Fournisseur::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'modesReglement' => ModeReglement::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'isEditable'     => in_array($this->statut, ['brouillon']),
            'title'          => $this->factureId ? "Facture {$this->numero}" : 'Nouvelle facture fournisseur',
        ];
    }
}; ?>

<x-layouts::app :title="$title">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('achats.factures.index')" wire:navigate variant="ghost" />
                <flux:heading size="xl">{{ $title }}</flux:heading>
                @if($factureId)
                    <flux:badge :color="match($statut) {
                        'brouillon'=>'zinc','validee'=>'blue','partiellement_payee'=>'orange',
                        'payee'=>'green','annulee'=>'red',default=>'zinc'
                    }">{{ ucfirst(str_replace('_',' ',$statut)) }}</flux:badge>
                @endif
            </div>
            <div class="flex gap-2">
                @if($isEditable)
                    <flux:button wire:click="save" variant="ghost">Enregistrer</flux:button>
                    <flux:button wire:click="valider" variant="primary" icon="check-circle">Valider</flux:button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <flux:card class="p-4 lg:col-span-2">
                <flux:heading size="sm" class="mb-3">En-tête</flux:heading>
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <flux:select wire:model="fournisseur_id" label="Fournisseur *" :disabled="!$isEditable">
                            <option value="">Sélectionner...</option>
                            @foreach($fournisseurs as $f)
                                <option value="{{ $f->id }}">{{ $f->nom }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input wire:model="date_facture" type="date" label="Date facture *" :disabled="!$isEditable" />
                    <flux:input wire:model="date_echeance" type="date" label="Échéance" :disabled="!$isEditable" />
                    <flux:input wire:model="numero_fournisseur" label="N° facture fournisseur" placeholder="Numéro sur la facture reçue" :disabled="!$isEditable" />
                    <flux:select wire:model="mode_reglement_id" label="Mode de règlement" :disabled="!$isEditable">
                        <option value="">Non défini</option>
                        @foreach($modesReglement as $mr)
                            <option value="{{ $mr->id }}">{{ $mr->nom }}</option>
                        @endforeach
                    </flux:select>
                </div>
            </flux:card>

            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Totaux</flux:heading>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-zinc-500">Total HT</span>
                        <span class="font-mono">{{ number_format($total_ht, 2, ',', ' ') }} €</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-zinc-500">TVA</span>
                        <span class="font-mono">{{ number_format($total_tva, 2, ',', ' ') }} €</span>
                    </div>
                    <div class="border-t pt-2 flex justify-between font-semibold text-base">
                        <span>Total TTC</span>
                        <span class="font-mono text-blue-700">{{ number_format($total_ttc, 2, ',', ' ') }} €</span>
                    </div>
                    @if($montant_paye > 0)
                        <div class="flex justify-between text-green-700">
                            <span>Payé</span>
                            <span class="font-mono">{{ number_format($montant_paye, 2, ',', ' ') }} €</span>
                        </div>
                        <div class="flex justify-between font-semibold {{ $montant_restant > 0 ? 'text-red-600' : 'text-green-700' }}">
                            <span>Restant dû</span>
                            <span class="font-mono">{{ number_format($montant_restant, 2, ',', ' ') }} €</span>
                        </div>
                    @endif
                </div>
                @if($br_id)
                    <div class="mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                        <div class="text-xs text-zinc-400">Généré depuis BR</div>
                        <div class="font-mono text-sm text-blue-600">
                            {{ \App\Models\BonReception::find($br_id)?->numero ?? '—' }}
                        </div>
                    </div>
                @endif
            </flux:card>
        </div>

        <flux:card class="p-4">
            <flux:heading size="sm" class="mb-3">Lignes</flux:heading>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700 text-zinc-500">
                            <th class="pb-2 text-left w-8">#</th>
                            <th class="pb-2 text-left">Désignation</th>
                            <th class="pb-2 text-right w-24">Qté</th>
                            <th class="pb-2 text-right w-28">PU HT</th>
                            <th class="pb-2 text-right w-20">Rem%</th>
                            <th class="pb-2 text-right w-20">TVA%</th>
                            <th class="pb-2 text-right w-28">Montant HT</th>
                            <th class="pb-2 text-right w-28">Montant TTC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach($lignes as $i => $ligne)
                            <tr>
                                <td class="py-2 pr-2 text-zinc-400">{{ $i + 1 }}</td>
                                <td class="py-2 pr-2">
                                    <div>{{ $ligne['designation'] }}</div>
                                    @if($ligne['reference'])<div class="font-mono text-xs text-blue-500">{{ $ligne['reference'] }}</div>@endif
                                </td>
                                <td class="py-2 pr-2 text-right">{{ number_format($ligne['quantite'], 3, ',', ' ') }}</td>
                                <td class="py-2 pr-2 text-right font-mono">{{ number_format($ligne['prix_unitaire_ht'], 4, ',', ' ') }}</td>
                                <td class="py-2 pr-2 text-right">{{ $ligne['remise_pct'] }}%</td>
                                <td class="py-2 pr-2 text-right">{{ $ligne['taux_tva'] }}%</td>
                                <td class="py-2 pr-2 text-right font-mono">{{ number_format($ligne['montant_ht'], 2, ',', ' ') }} €</td>
                                <td class="py-2 text-right font-mono font-semibold">{{ number_format($ligne['montant_ttc'], 2, ',', ' ') }} €</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </flux:card>

        @if($notes || $isEditable)
            <flux:card class="p-4">
                <flux:textarea wire:model="notes" label="Notes" rows="3" :disabled="!$isEditable" />
            </flux:card>
        @endif

        @if($factureId && !in_array($statut, ['payee', 'annulee']))
            <flux:card class="p-4">
                <div class="flex items-center justify-between">
                    <flux:heading size="sm">Règlements fournisseur</flux:heading>
                    <flux:button size="sm" :href="route('achats.reglements.create', ['fournisseur' => $fournisseur_id])" wire:navigate variant="primary" icon="plus">
                        Enregistrer un règlement
                    </flux:button>
                </div>
            </flux:card>
        @endif
    </div>
</x-layouts::app>
