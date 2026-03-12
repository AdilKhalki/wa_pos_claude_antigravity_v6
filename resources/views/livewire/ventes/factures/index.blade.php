<?php

use App\Models\FactureClient;
use App\Services\FactureClientService;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statut = '';
    public string $dateDebut = '';
    public string $dateFin = '';
    public bool $showDeleteModal = false;
    public ?int $deleteId = null;

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatut(): void { $this->resetPage(); }

    public function valider(int $id): void
    {
        $facture = FactureClient::findOrFail($id);
        $this->authorize('update', $facture);
        app(FactureClientService::class)->valider($facture);
        session()->flash('success', "Facture {$facture->numero} validée.");
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->showDeleteModal = true;
    }

    public function annuler(): void
    {
        $facture = FactureClient::findOrFail($this->deleteId);
        $this->authorize('update', $facture);
        app(FactureClientService::class)->annuler($facture);
        $this->showDeleteModal = false;
        session()->flash('success', "Facture {$facture->numero} annulée.");
    }

    public function with(): array
    {
        return [
            'factures' => FactureClient::with(['client', 'lignes'])
                ->when($this->search, fn ($q) => $q->where(function ($q) {
                    $q->where('numero', 'like', "%{$this->search}%")
                      ->orWhereHas('client', fn ($q) => $q->where('nom', 'like', "%{$this->search}%")
                          ->orWhere('raison_sociale', 'like', "%{$this->search}%"));
                }))
                ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
                ->when($this->dateDebut, fn ($q) => $q->where('date_facture', '>=', $this->dateDebut))
                ->when($this->dateFin, fn ($q) => $q->where('date_facture', '<=', $this->dateFin))
                ->latest('date_facture')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Factures clients">
    <div class="space-y-4">

        <div class="flex items-center justify-between">
            <flux:heading size="xl">Factures clients</flux:heading>
            <flux:button icon="plus" :href="route('ventes.factures.create')" wire:navigate>
                Nouvelle facture
            </flux:button>
        </div>

        {{-- Flash messages --}}
        @if (session('success'))
            <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
        @endif

        {{-- Filters --}}
        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="N° facture, client..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="statut" class="w-44">
                    <option value="">Tous statuts</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="validee">Validée</option>
                    <option value="partiellement_payee">Partiellement payée</option>
                    <option value="payee">Payée</option>
                    <option value="annulee">Annulée</option>
                </flux:select>
                <flux:input wire:model.live="dateDebut" type="date" label="Du" class="w-40" />
                <flux:input wire:model.live="dateFin" type="date" label="Au" class="w-40" />
            </div>
        </flux:card>

        {{-- Table --}}
        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>N° Facture</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Échéance</flux:table.column>
                    <flux:table.column class="text-right">Total TTC</flux:table.column>
                    <flux:table.column class="text-right">Restant</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($factures as $facture)
                        @php
                            $enRetard = $facture->estEnRetard();
                        @endphp
                        <flux:table.row class="{{ $enRetard ? 'bg-red-50 dark:bg-red-900/20' : '' }}">
                            <flux:table.cell>
                                <a href="{{ route('ventes.factures.show', $facture) }}" wire:navigate class="font-mono font-semibold text-blue-600 hover:underline">
                                    {{ $facture->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $facture->client->nom_complet }}</flux:table.cell>
                            <flux:table.cell>{{ $facture->date_facture->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="{{ $enRetard ? 'text-red-600 font-semibold' : '' }}">
                                    {{ $facture->date_echeance?->format('d/m/Y') ?? '—' }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-medium">
                                {{ number_format($facture->total_ttc, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell class="text-right">
                                @if($facture->montant_restant > 0)
                                    <span class="font-semibold text-orange-600">
                                        {{ number_format($facture->montant_restant, 2, ',', ' ') }} €
                                    </span>
                                @else
                                    <span class="text-green-600">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($facture->statut) {
                                    'brouillon' => 'zinc',
                                    'validee' => 'blue',
                                    'partiellement_payee' => 'orange',
                                    'payee' => 'green',
                                    'annulee' => 'red',
                                    default => 'zinc'
                                }">
                                    {{ ucfirst(str_replace('_', ' ', $facture->statut)) }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye"
                                        :href="route('ventes.factures.show', $facture)" wire:navigate />
                                    @if($facture->statut === 'brouillon')
                                        <flux:button size="sm" variant="ghost" icon="pencil"
                                            :href="route('ventes.factures.form', $facture)" wire:navigate />
                                        <flux:button size="sm" variant="ghost" icon="check-circle" class="text-green-600"
                                            wire:click="valider({{ $facture->id }})"
                                            wire:confirm="Valider cette facture ?" />
                                    @endif
                                    <flux:button size="sm" variant="ghost" icon="arrow-down-tray"
                                        :href="route('ventes.factures.pdf', $facture)" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-8 text-center text-zinc-400">
                                Aucune facture trouvée.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($factures->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $factures->links() }}
                </div>
            @endif
        </flux:card>

        {{-- Annulation modal --}}
        <flux:modal wire:model="showDeleteModal" name="annuler-facture">
            <flux:heading>Annuler la facture</flux:heading>
            <flux:text>Êtes-vous sûr de vouloir annuler cette facture ? Cette action est irréversible si des paiements ont été enregistrés.</flux:text>
            <div class="flex gap-2 justify-end mt-4">
                <flux:button variant="ghost" wire:click="$set('showDeleteModal', false)">Retour</flux:button>
                <flux:button variant="danger" wire:click="annuler">Annuler la facture</flux:button>
            </div>
        </flux:modal>
    </div>
</x-layouts::app>
