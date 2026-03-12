<?php

use App\Models\AvoirClient;
use App\Models\Client;
use App\Models\FactureClient;
use App\Services\DocumentNumerotationService;
use Livewire\Volt\Component;

new class extends Component {

    public ?int $avoirId = null;
    public string $numero = '';
    public string $date_avoir = '';
    public int $client_id = 0;
    public string $facture_id = '';
    public string $statut = 'brouillon';
    public string $motif = '';
    public string $notes = '';

    public float $total_ht = 0;
    public float $total_tva = 0;
    public float $total_ttc = 0;

    public array $lignes = [];

    public function mount(?int $id = null, ?int $facture = null): void
    {
        $this->date_avoir = now()->toDateString();

        if ($id) {
            $avoir = AvoirClient::with('lignes')->findOrFail($id);
            $this->avoirId = $avoir->id;
            $this->numero = $avoir->numero;
            $this->date_avoir = $avoir->date_avoir->toDateString();
            $this->client_id = $avoir->client_id;
            $this->facture_id = (string) ($avoir->facture_client_id ?? '');
            $this->statut = $avoir->statut;
            $this->motif = $avoir->motif ?? '';
            $this->notes = $avoir->notes ?? '';
            $this->total_ht = (float) $avoir->total_ht;
            $this->total_tva = (float) $avoir->total_tva;
            $this->total_ttc = (float) $avoir->total_ttc;

            $this->lignes = $avoir->lignes->map(fn ($l) => [
                'designation'      => $l->designation,
                'quantite'         => (float) $l->quantite,
                'prix_unitaire_ht' => (float) $l->prix_unitaire_ht,
                'taux_tva'         => (float) $l->taux_tva,
                'montant_ht'       => (float) ($l->prix_unitaire_ht * $l->quantite),
                'montant_ttc'      => (float) $l->montant_ttc,
            ])->toArray();
        } elseif ($facture) {
            $f = FactureClient::with('lignes')->findOrFail($facture);
            $this->client_id = $f->client_id;
            $this->facture_id = (string) $facture;
            $this->lignes = $f->lignes->map(fn ($l) => [
                'designation'      => $l->designation,
                'quantite'         => (float) $l->quantite,
                'prix_unitaire_ht' => (float) $l->prix_unitaire_ht,
                'taux_tva'         => (float) $l->taux_tva,
                'montant_ht'       => round((float) $l->prix_net_ht * (float) $l->quantite, 4),
                'montant_ttc'      => (float) $l->montant_ttc,
            ])->toArray();
            $this->calculerTotaux();
        } else {
            $this->lignes = [[
                'designation' => '', 'quantite' => 1,
                'prix_unitaire_ht' => 0, 'taux_tva' => 20,
                'montant_ht' => 0, 'montant_ttc' => 0,
            ]];
        }
    }

    public function addLigne(): void
    {
        $this->lignes[] = [
            'designation' => '', 'quantite' => 1,
            'prix_unitaire_ht' => 0, 'taux_tva' => 20,
            'montant_ht' => 0, 'montant_ttc' => 0,
        ];
    }

    public function removeLigne(int $index): void
    {
        array_splice($this->lignes, $index, 1);
        $this->calculerTotaux();
    }

    public function updatedLignes(mixed $value, string $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) === 2) {
            $i = (int) $parts[0];
            $l = &$this->lignes[$i];
            $l['montant_ht'] = round($l['prix_unitaire_ht'] * $l['quantite'], 4);
            $l['montant_ttc'] = round($l['montant_ht'] * (1 + $l['taux_tva'] / 100), 4);
            $this->calculerTotaux();
        }
    }

    private function calculerTotaux(): void
    {
        $this->total_ht = round(collect($this->lignes)->sum('montant_ht'), 2);
        $this->total_ttc = round(collect($this->lignes)->sum('montant_ttc'), 2);
        $this->total_tva = round($this->total_ttc - $this->total_ht, 2);
    }

    public function save(): void
    {
        $this->validate([
            'client_id'  => 'required|exists:clients,id',
            'date_avoir' => 'required|date',
            'motif'      => 'required|string|max:255',
        ]);

        $numerotation = app(DocumentNumerotationService::class);

        $data = [
            'client_id'         => $this->client_id,
            'facture_client_id' => $this->facture_id ?: null,
            'user_id'           => auth()->id(),
            'date_avoir'        => $this->date_avoir,
            'statut'            => $this->statut,
            'motif'             => $this->motif,
            'notes'             => $this->notes,
            'total_ht'          => $this->total_ht,
            'total_tva'         => $this->total_tva,
            'total_ttc'         => $this->total_ttc,
        ];

        if ($this->avoirId) {
            $avoir = AvoirClient::findOrFail($this->avoirId);
            $avoir->update($data);
            $avoir->lignes()->delete();
        } else {
            $data['numero'] = $numerotation->generer('avoir_client');
            $avoir = AvoirClient::create($data);
            $this->avoirId = $avoir->id;
            $this->numero = $avoir->numero;
        }

        foreach ($this->lignes as $ordre => $l) {
            $avoir->lignes()->create([
                'ordre'            => $ordre,
                'designation'      => $l['designation'],
                'quantite'         => $l['quantite'],
                'prix_unitaire_ht' => $l['prix_unitaire_ht'],
                'taux_tva'         => $l['taux_tva'],
                'montant_tva'      => round($l['montant_ht'] * $l['taux_tva'] / 100, 4),
                'montant_ttc'      => $l['montant_ttc'],
            ]);
        }

        session()->flash('success', "Avoir {$avoir->numero} enregistré.");
    }

    public function valider(): void
    {
        $this->save();
        AvoirClient::findOrFail($this->avoirId)->update(['statut' => 'valide']);
        $this->statut = 'valide';
        session()->flash('success', "Avoir {$this->numero} validé.");
    }

    public function with(): array
    {
        return [
            'clients'   => Client::where('actif', true)->orderBy('nom')->get(['id', 'nom', 'prenom', 'raison_sociale', 'type']),
            'factures'  => $this->client_id
                ? FactureClient::where('client_id', $this->client_id)->whereIn('statut', ['validee', 'partiellement_payee', 'payee'])->orderBy('date_facture', 'desc')->get(['id', 'numero'])
                : collect(),
            'isEditable' => in_array($this->statut, ['brouillon']),
            'title'      => $this->avoirId ? "Avoir {$this->numero}" : 'Nouvel avoir client',
        ];
    }
}; ?>

<x-layouts::app :title="$title">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('ventes.avoirs.index')" wire:navigate variant="ghost" />
                <flux:heading size="xl">{{ $title }}</flux:heading>
                @if($avoirId)
                    <flux:badge :color="match($statut) {
                        'brouillon'=>'zinc','valide'=>'blue','utilise'=>'green','annule'=>'red',default=>'zinc'
                    }">{{ ucfirst($statut) }}</flux:badge>
                @endif
            </div>
            <div class="flex gap-2">
                @if($avoirId)
                    <flux:button icon="arrow-down-tray" :href="route('ventes.avoirs.pdf', $avoirId)" target="_blank" variant="ghost">PDF</flux:button>
                @endif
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
                        <flux:select wire:model.live="client_id" label="Client *" :disabled="!$isEditable">
                            <option value="">Sélectionner...</option>
                            @foreach($clients as $c)
                                <option value="{{ $c->id }}">{{ $c->type === 'entreprise' ? ($c->raison_sociale ?: $c->nom) : "{$c->nom} {$c->prenom}" }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input wire:model="date_avoir" type="date" label="Date avoir *" :disabled="!$isEditable" />
                    <flux:select wire:model="facture_id" label="Facture d'origine" :disabled="!$isEditable">
                        <option value="">Aucune</option>
                        @foreach($factures as $f)
                            <option value="{{ $f->id }}">{{ $f->numero }}</option>
                        @endforeach
                    </flux:select>
                    <div class="col-span-2">
                        <flux:input wire:model="motif" label="Motif *" placeholder="Retour marchandises, erreur de facturation..." :disabled="!$isEditable" />
                    </div>
                </div>
            </flux:card>

            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Totaux</flux:heading>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-zinc-500">Total HT</span>
                        <span class="font-mono text-red-600">-{{ number_format($total_ht, 2, ',', ' ') }} €</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-zinc-500">TVA</span>
                        <span class="font-mono text-red-600">-{{ number_format($total_tva, 2, ',', ' ') }} €</span>
                    </div>
                    <div class="border-t pt-2 flex justify-between font-semibold text-base">
                        <span>Total TTC</span>
                        <span class="font-mono text-red-600">-{{ number_format($total_ttc, 2, ',', ' ') }} €</span>
                    </div>
                </div>
            </flux:card>
        </div>

        <flux:card class="p-4">
            <div class="flex items-center justify-between mb-3">
                <flux:heading size="sm">Lignes</flux:heading>
                @if($isEditable)
                    <flux:button wire:click="addLigne" size="sm" icon="plus" variant="ghost">Ajouter</flux:button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700 text-zinc-500">
                            <th class="pb-2 text-left">#</th>
                            <th class="pb-2 text-left">Désignation</th>
                            <th class="pb-2 text-right w-24">Qté</th>
                            <th class="pb-2 text-right w-28">PU HT</th>
                            <th class="pb-2 text-right w-20">TVA%</th>
                            <th class="pb-2 text-right w-28">Montant HT</th>
                            @if($isEditable)<th class="pb-2 w-8"></th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach($lignes as $i => $ligne)
                            <tr>
                                <td class="py-1 pr-2 text-zinc-400">{{ $i + 1 }}</td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $i }}.designation" placeholder="Désignation" class="text-sm" />
                                    @else
                                        {{ $ligne['designation'] }}
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $i }}.quantite" type="number" step="0.001" class="w-24 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ number_format($ligne['quantite'], 3, ',', ' ') }}</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $i }}.prix_unitaire_ht" type="number" step="0.0001" class="w-28 text-right text-sm" />
                                    @else
                                        <div class="text-right font-mono">{{ number_format($ligne['prix_unitaire_ht'], 4, ',', ' ') }}</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $i }}.taux_tva" type="number" step="0.01" class="w-20 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ $ligne['taux_tva'] }}%</div>
                                    @endif
                                </td>
                                <td class="py-1 text-right font-mono font-medium text-red-600">-{{ number_format($ligne['montant_ht'], 2, ',', ' ') }} €</td>
                                @if($isEditable)
                                    <td class="py-1 pl-2">
                                        @if(count($lignes) > 1)
                                            <flux:button size="sm" icon="trash" wire:click="removeLigne({{ $i }})" variant="ghost" class="text-red-400" />
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </flux:card>

        @if($isEditable)
            <div class="flex justify-end gap-3">
                <flux:button wire:click="save" variant="ghost">Enregistrer brouillon</flux:button>
                <flux:button wire:click="valider" variant="primary" icon="check-circle">Valider l'avoir</flux:button>
            </div>
        @endif
    </div>
</x-layouts::app>
