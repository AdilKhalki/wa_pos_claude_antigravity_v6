<?php

use App\Models\CommandeClient;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statut = '';

    public bool $showDeleteModal = false;
    public ?int $deleteId = null;
    public string $deleteNumero = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatut(): void { $this->resetPage(); }

    public function confirmDelete(int $id, string $numero): void
    {
        $this->deleteId = $id;
        $this->deleteNumero = $numero;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        $commande = CommandeClient::findOrFail($this->deleteId);

        if (!in_array($commande->statut, ['brouillon', 'annulee'])) {
            session()->flash('error', 'Seules les commandes en brouillon ou annulées peuvent être supprimées.');
            $this->showDeleteModal = false;
            return;
        }

        $commande->delete();
        session()->flash('success', "Commande {$this->deleteNumero} supprimée.");
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

    public function with(): array
    {
        return [
            'commandes' => CommandeClient::with(['client', 'user'])
                ->when($this->search, fn ($q) => $q->where(function ($q) {
                    $q->where('numero', 'like', "%{$this->search}%")
                      ->orWhereHas('client', fn ($q) => $q
                          ->where('nom', 'like', "%{$this->search}%")
                          ->orWhere('prenom', 'like', "%{$this->search}%")
                          ->orWhere('raison_sociale', 'like', "%{$this->search}%")
                      );
                }))
                ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
                ->latest('date_commande')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Commandes clients">
    <div class="space-y-4">

        <div class="flex items-center justify-between">
            <flux:heading size="xl">Commandes clients</flux:heading>
            <flux:button icon="plus" :href="route('ventes.commandes.create')" wire:navigate variant="primary">
                Nouvelle commande
            </flux:button>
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

        {{-- Filtres --}}
        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Numéro, client..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="statut" class="w-52">
                    <option value="">Tous les statuts</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="confirmee">Confirmée</option>
                    <option value="en_preparation">En préparation</option>
                    <option value="partiellement_livree">Partiellement livrée</option>
                    <option value="livree">Livrée</option>
                    <option value="facturee">Facturée</option>
                    <option value="annulee">Annulée</option>
                </flux:select>
            </div>
        </flux:card>

        {{-- Table --}}
        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Numéro</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column class="text-right">Total TTC</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column>Commercial</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($commandes as $commande)
                        <flux:table.row>
                            <flux:table.cell>
                                <a href="{{ route('ventes.commandes.form', $commande->id) }}" wire:navigate
                                   class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $commande->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $commande->date_commande->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="font-medium">{{ $commande->client->nom_complet }}</div>
                                <div class="text-xs text-zinc-400">{{ $commande->client->code }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-semibold">
                                {{ number_format($commande->total_ttc, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($commande->statut) {
                                    'brouillon'            => 'zinc',
                                    'confirmee'            => 'blue',
                                    'en_preparation'       => 'orange',
                                    'partiellement_livree' => 'yellow',
                                    'livree'               => 'green',
                                    'facturee'             => 'purple',
                                    'annulee'              => 'red',
                                    default                => 'zinc'
                                }">
                                    {{ ucfirst(str_replace('_', ' ', $commande->statut)) }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-zinc-500 text-sm">{{ $commande->user?->name ?? '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-1">
                                    <flux:button size="sm" icon="pencil"
                                        :href="route('ventes.commandes.form', $commande->id)"
                                        wire:navigate variant="ghost" title="Modifier" />
                                    <flux:button size="sm" icon="arrow-down-tray"
                                        :href="route('ventes.commandes.pdf', $commande->id)"
                                        target="_blank" variant="ghost" title="PDF" />
                                    @if(in_array($commande->statut, ['brouillon', 'annulee']))
                                        <flux:button size="sm" icon="trash"
                                            wire:click="confirmDelete({{ $commande->id }}, '{{ $commande->numero }}')"
                                            variant="ghost" class="text-red-500 hover:text-red-700" />
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center text-zinc-400">
                                Aucune commande trouvée.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($commandes->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $commandes->links() }}
                </div>
            @endif
        </flux:card>
    </div>

    {{-- Modal suppression --}}
    <flux:modal wire:model="showDeleteModal" name="delete-commande">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer la commande</flux:heading>
            <p class="text-zinc-600 dark:text-zinc-400">
                Êtes-vous sûr de vouloir supprimer la commande <strong>{{ $deleteNumero }}</strong> ? Cette action est irréversible.
            </p>
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
