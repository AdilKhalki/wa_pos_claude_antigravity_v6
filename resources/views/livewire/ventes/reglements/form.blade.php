<?php

use App\Models\Banque;
use App\Models\Caisse;
use App\Models\Client;
use App\Models\FactureClient;
use App\Models\ModeReglement;
use App\Models\ReglementClient;
use App\Services\ReglementClientService;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component {

    public ?int $reglementId = null;
    public bool $isView = false;

    // Champs du règlement
    public int $client_id = 0;
    public string $date_reglement = '';
    public float $montant = 0;
    public ?int $mode_reglement_id = null;
    public ?int $caisse_id = null;
    public ?int $banque_id = null;
    public string $reference = '';
    public string $notes = '';

    // Factures impayées du client sélectionné
    public array $facturesImpayees = [];

    // Affectations : [facture_client_id => montant_a_affecter]
    public array $affectations = [];

    // Totaux affectation
    public float $totalAffecte = 0;
    public float $montantRestantAAffecter = 0;

    public function mount(?int $id = null): void
    {
        $this->date_reglement = now()->toDateString();

        if ($id) {
            $reglement = ReglementClient::with(['affectations.factureClient.client', 'client', 'modeReglement'])
                ->findOrFail($id);

            $this->reglementId       = $reglement->id;
            $this->isView            = true;
            $this->client_id         = $reglement->client_id;
            $this->date_reglement    = $reglement->date_reglement->toDateString();
            $this->montant           = (float) $reglement->montant;
            $this->mode_reglement_id = $reglement->mode_reglement_id;
            $this->caisse_id         = $reglement->caisse_id;
            $this->banque_id         = $reglement->banque_id;
            $this->reference         = $reglement->reference ?? '';
            $this->notes             = $reglement->notes ?? '';

            // Charger les affectations existantes
            foreach ($reglement->affectations as $aff) {
                $this->affectations[$aff->facture_client_id] = (float) $aff->montant_affecte;
            }

            $this->chargerFacturesClient();
            $this->recalculerAffectations();
        }
    }

    public function updatedClientId(): void
    {
        $this->facturesImpayees = [];
        $this->affectations = [];
        $this->totalAffecte = 0;
        $this->montantRestantAAffecter = $this->montant;

        if ($this->client_id) {
            $this->chargerFacturesClient();
        }
    }

    public function updatedMontant(): void
    {
        $this->recalculerAffectations();
    }

    public function updatedAffectations(): void
    {
        $this->recalculerAffectations();
    }

    private function chargerFacturesClient(): void
    {
        if (!$this->client_id) return;

        $this->facturesImpayees = FactureClient::where('client_id', $this->client_id)
            ->whereIn('statut', ['validee', 'partiellement_payee'])
            ->where('montant_restant', '>', 0)
            ->orderBy('date_echeance')
            ->get(['id', 'numero', 'date_facture', 'date_echeance', 'total_ttc', 'montant_restant', 'statut'])
            ->toArray();

        // Initialiser les montants d'affectation à 0 pour les nouvelles factures
        foreach ($this->facturesImpayees as $facture) {
            if (!isset($this->affectations[$facture['id']])) {
                $this->affectations[$facture['id']] = 0;
            }
        }
    }

    private function recalculerAffectations(): void
    {
        $this->totalAffecte = collect($this->affectations)->sum();
        $this->montantRestantAAffecter = max(0, $this->montant - $this->totalAffecte);
    }

    public function affecterTout(): void
    {
        $restant = $this->montant;
        foreach ($this->facturesImpayees as $facture) {
            if ($restant <= 0) {
                $this->affectations[$facture['id']] = 0;
                continue;
            }
            $aAffecter = min((float) $facture['montant_restant'], $restant);
            $this->affectations[$facture['id']] = round($aAffecter, 2);
            $restant -= $aAffecter;
        }
        $this->recalculerAffectations();
    }

    public function reinitialiserAffectations(): void
    {
        foreach ($this->facturesImpayees as $facture) {
            $this->affectations[$facture['id']] = 0;
        }
        $this->recalculerAffectations();
    }

    public function save(): void
    {
        $this->validate([
            'client_id'         => 'required|exists:clients,id',
            'date_reglement'    => 'required|date',
            'montant'           => 'required|numeric|min:0.01',
            'mode_reglement_id' => 'required|exists:modes_reglement,id',
        ]);

        // Vérifier qu'une caisse ou banque est sélectionnée si nécessaire
        if (!$this->caisse_id && !$this->banque_id) {
            $this->addError('caisse_id', 'Veuillez sélectionner une caisse ou une banque.');
            return;
        }

        // Vérifier que le total affecté ne dépasse pas le montant
        if ($this->totalAffecte > $this->montant + 0.001) {
            $this->addError('montant', 'Le montant affecté ne peut pas dépasser le montant du règlement.');
            return;
        }

        $data = [
            'agence_id'         => Auth::user()->agence_id,
            'client_id'         => $this->client_id,
            'mode_reglement_id' => $this->mode_reglement_id,
            'caisse_id'         => $this->caisse_id,
            'banque_id'         => $this->banque_id,
            'date_reglement'    => $this->date_reglement,
            'montant'           => $this->montant,
            'reference'         => $this->reference ?: null,
            'notes'             => $this->notes ?: null,
        ];

        // Préparer les affectations (ne garder que celles > 0)
        $affectationsData = collect($this->affectations)
            ->filter(fn ($montant) => (float) $montant > 0)
            ->map(fn ($montant, $factureId) => [
                'facture_id' => (int) $factureId,
                'montant'    => (float) $montant,
            ])
            ->values()
            ->toArray();

        try {
            $reglement = app(ReglementClientService::class)->creer($data, $affectationsData);
            $this->reglementId = $reglement->id;
            $this->isView = true;

            session()->flash('success', "Règlement {$reglement->numero} enregistré avec succès.");
            $this->redirect(route('ventes.reglements.index'), navigate: true);
        } catch (\Exception $e) {
            session()->flash('error', "Erreur lors de l'enregistrement : " . $e->getMessage());
        }
    }

    public function with(): array
    {
        return [
            'clients'        => Client::where('actif', true)->orderBy('nom')->get(['id', 'nom', 'prenom', 'raison_sociale', 'type', 'code']),
            'modesReglement' => ModeReglement::where('actif', true)->orderBy('nom')->get(),
            'caisses'        => Caisse::where('actif', true)->orderBy('nom')->get(),
            'banques'        => Banque::where('actif', true)->orderBy('nom')->get(),
            'title'          => $this->reglementId ? 'Détail règlement' : 'Nouveau règlement',
        ];
    }
}; ?>

<x-layouts::app :title="$title">
    <div class="mx-auto max-w-4xl space-y-4">

        <div class="flex items-center gap-3">
            <flux:button icon="arrow-left" :href="route('ventes.reglements.index')" wire:navigate variant="ghost" />
            <flux:heading size="xl">{{ $title }}</flux:heading>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.text>{{ session('success') }}</flux:callout.text>
            </flux:callout>
        @endif
        @if(session('error'))
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.text>{{ session('error') }}</flux:callout.text>
            </flux:callout>
        @endif

        @if(!$isView)
        <form wire:submit="save" class="space-y-4">
        @endif

            {{-- Informations du règlement --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">Informations du règlement</flux:heading>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <flux:select wire:model.live="client_id" label="Client *" :disabled="$isView">
                            <option value="">Sélectionner un client...</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}">
                                    {{ $client->type === 'entreprise' ? $client->raison_sociale : "{$client->prenom} {$client->nom}" }}
                                    ({{ $client->code }})
                                </option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input wire:model="date_reglement" type="date" label="Date règlement *" :disabled="$isView" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <flux:input wire:model.live="montant" type="number" step="0.01" min="0.01"
                        label="Montant *" :disabled="$isView"
                        placeholder="0,00" />
                    <flux:select wire:model="mode_reglement_id" label="Mode de règlement *" :disabled="$isView">
                        <option value="">-- Choisir --</option>
                        @foreach($modesReglement as $mode)
                            <option value="{{ $mode->id }}">{{ $mode->nom }}</option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="reference" label="Référence" placeholder="N° chèque, virement..." :disabled="$isView" />
                </div>

                {{-- Caisse ou Banque --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <flux:select wire:model.live="caisse_id" label="Caisse" :disabled="$isView || (bool)$banque_id">
                            <option value="">-- Aucune caisse --</option>
                            @foreach($caisses as $caisse)
                                <option value="{{ $caisse->id }}">
                                    {{ $caisse->nom }}
                                    ({{ number_format($caisse->solde_actuel, 2, ',', ' ') }} €)
                                </option>
                            @endforeach
                        </flux:select>
                        @if(!$isView && $banque_id)
                            <p class="mt-1 text-xs text-zinc-400">Désélectionnez la banque pour choisir une caisse.</p>
                        @endif
                    </div>
                    <div>
                        <flux:select wire:model.live="banque_id" label="Banque" :disabled="$isView || (bool)$caisse_id">
                            <option value="">-- Aucune banque --</option>
                            @foreach($banques as $banque)
                                <option value="{{ $banque->id }}">
                                    {{ $banque->nom }}
                                    @if($banque->nom_banque) ({{ $banque->nom_banque }}) @endif
                                </option>
                            @endforeach
                        </flux:select>
                        @if(!$isView && $caisse_id)
                            <p class="mt-1 text-xs text-zinc-400">Désélectionnez la caisse pour choisir une banque.</p>
                        @endif
                    </div>
                </div>
                @error('caisse_id')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                <flux:textarea wire:model="notes" label="Notes" rows="2" :disabled="$isView"
                    placeholder="Observations, motif du règlement..." />
            </flux:card>

            {{-- Affectation aux factures --}}
            @if($client_id)
                <flux:card class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <flux:heading size="sm">Affectation aux factures impayées</flux:heading>
                        @if(!$isView && count($facturesImpayees) > 0)
                            <div class="flex gap-2">
                                <flux:button type="button" size="sm" variant="ghost" wire:click="affecterTout">
                                    Affecter automatiquement
                                </flux:button>
                                <flux:button type="button" size="sm" variant="ghost" wire:click="reinitialiserAffectations" class="text-zinc-400">
                                    Réinitialiser
                                </flux:button>
                            </div>
                        @endif
                    </div>

                    {{-- Récapitulatif montants --}}
                    <div class="flex flex-wrap gap-4 p-3 bg-zinc-50 dark:bg-zinc-800 rounded-lg text-sm">
                        <div>
                            <span class="text-zinc-500">Montant règlement :</span>
                            <span class="ml-1 font-semibold">{{ number_format($montant, 2, ',', ' ') }} €</span>
                        </div>
                        <div>
                            <span class="text-zinc-500">Total affecté :</span>
                            <span class="ml-1 font-semibold text-green-600">{{ number_format($totalAffecte, 2, ',', ' ') }} €</span>
                        </div>
                        <div>
                            <span class="text-zinc-500">Reste disponible :</span>
                            <span class="ml-1 font-semibold {{ $montantRestantAAffecter > 0 ? 'text-orange-600' : 'text-zinc-500' }}">
                                {{ number_format($montantRestantAAffecter, 2, ',', ' ') }} €
                            </span>
                        </div>
                    </div>

                    @if(count($facturesImpayees) === 0)
                        <p class="py-4 text-center text-zinc-400 text-sm">
                            Aucune facture impayée pour ce client.
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-zinc-200 dark:border-zinc-700 text-zinc-500 text-xs">
                                        <th class="pb-2 text-left">N° Facture</th>
                                        <th class="pb-2 text-left">Date</th>
                                        <th class="pb-2 text-left">Échéance</th>
                                        <th class="pb-2 text-right">Total TTC</th>
                                        <th class="pb-2 text-right">Restant dû</th>
                                        <th class="pb-2 text-right">Statut</th>
                                        <th class="pb-2 text-right">Montant à affecter</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                    @foreach($facturesImpayees as $facture)
                                        @php
                                            $enRetard = $facture['date_echeance']
                                                && \Carbon\Carbon::parse($facture['date_echeance'])->isPast();
                                        @endphp
                                        <tr class="{{ $enRetard ? 'bg-red-50 dark:bg-red-900/10' : '' }}">
                                            <td class="py-2 font-mono font-semibold text-blue-600">
                                                {{ $facture['numero'] }}
                                            </td>
                                            <td class="py-2">
                                                {{ \Carbon\Carbon::parse($facture['date_facture'])->format('d/m/Y') }}
                                            </td>
                                            <td class="py-2 {{ $enRetard ? 'text-red-600 font-semibold' : '' }}">
                                                {{ $facture['date_echeance'] ? \Carbon\Carbon::parse($facture['date_echeance'])->format('d/m/Y') : '—' }}
                                            </td>
                                            <td class="py-2 text-right font-mono">
                                                {{ number_format($facture['total_ttc'], 2, ',', ' ') }} €
                                            </td>
                                            <td class="py-2 text-right font-mono font-semibold text-orange-600">
                                                {{ number_format($facture['montant_restant'], 2, ',', ' ') }} €
                                            </td>
                                            <td class="py-2 text-right">
                                                <flux:badge :color="match($facture['statut']) {
                                                    'validee' => 'blue',
                                                    'partiellement_payee' => 'orange',
                                                    default => 'zinc'
                                                }" size="sm">
                                                    {{ ucfirst(str_replace('_', ' ', $facture['statut'])) }}
                                                </flux:badge>
                                            </td>
                                            <td class="py-2 text-right">
                                                @if(!$isView)
                                                    <flux:input
                                                        wire:model.live="affectations.{{ $facture['id'] }}"
                                                        type="number" step="0.01" min="0"
                                                        :max="$facture['montant_restant']"
                                                        class="w-28 text-right text-sm"
                                                    />
                                                @else
                                                    <span class="font-mono font-medium text-green-600">
                                                        {{ number_format($affectations[$facture['id']] ?? 0, 2, ',', ' ') }} €
                                                    </span>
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

            {{-- Actions --}}
            @if(!$isView)
                <div class="flex justify-end gap-3">
                    <flux:button type="button" :href="route('ventes.reglements.index')" wire:navigate variant="ghost">
                        Annuler
                    </flux:button>
                    <flux:button type="submit" variant="primary" icon="check">
                        Enregistrer le règlement
                    </flux:button>
                </div>
            @else
                <div class="flex justify-end">
                    <flux:button :href="route('ventes.reglements.index')" wire:navigate variant="ghost">
                        Retour à la liste
                    </flux:button>
                </div>
            @endif

        @if(!$isView)
        </form>
        @endif
    </div>
</x-layouts::app>
