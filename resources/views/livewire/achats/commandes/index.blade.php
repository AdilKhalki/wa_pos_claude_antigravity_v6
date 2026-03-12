<?php

use App\Models\CommandeFournisseur;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statut = '';

    public function updatedSearch(): void { $this->resetPage(); }

    public function with(): array
    {
        return [
            'commandes' => CommandeFournisseur::with(['fournisseur', 'user'])
                ->when($this->search, fn ($q) => $q->where('numero', 'like', "%{$this->search}%")
                    ->orWhereHas('fournisseur', fn ($q) => $q->where('nom', 'like', "%{$this->search}%"))
                )
                ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
                ->latest('date_commande')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Commandes fournisseurs">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Commandes fournisseurs</flux:heading>
            <flux:button icon="plus" :href="route('achats.commandes.create')" wire:navigate variant="primary">
                Nouvelle commande
            </flux:button>
        </div>

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Numéro, fournisseur..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="statut" class="w-48">
                    <option value="">Tous les statuts</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="envoyee">Envoyée</option>
                    <option value="partiellement_recue">Partiellement reçue</option>
                    <option value="recue">Reçue</option>
                    <option value="facturee">Facturée</option>
                    <option value="annulee">Annulée</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Numéro</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Fournisseur</flux:table.column>
                    <flux:table.column>Livraison prévue</flux:table.column>
                    <flux:table.column class="text-right">Total TTC</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($commandes as $cmd)
                        @php
                            $enRetard = $cmd->date_livraison_prevue && $cmd->date_livraison_prevue->isPast()
                                && in_array($cmd->statut, ['envoyee', 'partiellement_recue']);
                        @endphp
                        <flux:table.row class="{{ $enRetard ? 'bg-orange-50 dark:bg-orange-950/20' : '' }}">
                            <flux:table.cell>
                                <a href="{{ route('achats.commandes.form', $cmd->id) }}" wire:navigate class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $cmd->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $cmd->date_commande->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell class="font-medium">{{ $cmd->fournisseur->nom }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="{{ $enRetard ? 'text-orange-600 font-semibold' : '' }}">
                                    {{ $cmd->date_livraison_prevue?->format('d/m/Y') ?? '—' }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-mono font-semibold">
                                {{ number_format($cmd->total_ttc, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($cmd->statut) {
                                    'brouillon'           => 'zinc',
                                    'envoyee'             => 'blue',
                                    'partiellement_recue' => 'orange',
                                    'recue'               => 'green',
                                    'facturee'            => 'purple',
                                    'annulee'             => 'red',
                                    default               => 'zinc'
                                }">{{ ucfirst(str_replace('_', ' ', $cmd->statut)) }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:button size="sm" icon="pencil" :href="route('achats.commandes.form', $cmd->id)" wire:navigate variant="ghost" />
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center text-zinc-400">Aucune commande.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            @if($commandes->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">{{ $commandes->links() }}</div>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
