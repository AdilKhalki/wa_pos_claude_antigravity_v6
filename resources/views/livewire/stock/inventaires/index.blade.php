<?php

use App\Models\Inventaire;
use App\Models\Depot;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $statut = '';
    public string $depotId = '';
    public string $search = '';

    public function updatedStatut(): void { $this->resetPage(); }
    public function updatedDepotId(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function with(): array
    {
        return [
            'inventaires' => Inventaire::with(['depot', 'user', 'lignes'])
                ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
                ->when($this->depotId, fn ($q) => $q->where('depot_id', $this->depotId))
                ->when($this->search, fn ($q) => $q->where('numero', 'like', "%{$this->search}%"))
                ->latest('date_inventaire')
                ->latest('id')
                ->paginate(20),
            'depots' => Depot::where('actif', true)->orderBy('nom')->get(),
        ];
    }
}; ?>

<x-layouts::app title="Inventaires">
    <div class="space-y-5">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Inventaires</flux:heading>
            <flux:button icon="plus" :href="route('stock.inventaires.create')" wire:navigate variant="primary">
                Nouvel inventaire
            </flux:button>
        </div>

        {{-- Filters --}}
        <flux:card class="p-4">
            <div class="flex flex-wrap items-end gap-3">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    placeholder="Numéro d'inventaire..."
                    icon="magnifying-glass"
                    class="w-56"
                />
                <flux:select wire:model.live="depotId" class="w-48">
                    <option value="">Tous les dépôts</option>
                    @foreach($depots as $depot)
                        <option value="{{ $depot->id }}">{{ $depot->nom }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="statut" class="w-40">
                    <option value="">Tous les statuts</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="valide">Validé</option>
                    <option value="annule">Annulé</option>
                </flux:select>
                @if($statut || $depotId || $search)
                    <flux:button
                        wire:click="$set('statut', ''); $set('depotId', ''); $set('search', '');"
                        variant="ghost"
                        icon="x-mark"
                        size="sm"
                    >
                        Réinitialiser
                    </flux:button>
                @endif
            </div>
        </flux:card>

        {{-- Table --}}
        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Numéro</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Date inventaire</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column class="text-right">Nb lignes</flux:table.column>
                    <flux:table.column class="text-right">Écart valeur</flux:table.column>
                    <flux:table.column>Créé par</flux:table.column>
                    <flux:table.column class="text-right">Actions</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($inventaires as $inventaire)
                        @php
                            $nbLignes = $inventaire->lignes->count();
                            $ecartValeur = $inventaire->lignes->sum(fn ($l) =>
                                ((float) $l->stock_reel - (float) $l->stock_theorique) * (float) $l->cout_unitaire
                            );
                        @endphp
                        <flux:table.row>
                            <flux:table.cell>
                                <span class="font-mono text-sm font-semibold text-blue-600">
                                    {{ $inventaire->numero }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>{{ $inventaire->depot?->nom ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                {{ $inventaire->date_inventaire?->format('d/m/Y') ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($inventaire->statut) {
                                    'brouillon' => 'yellow',
                                    'valide'    => 'green',
                                    'annule'    => 'red',
                                    default     => 'zinc'
                                }">
                                    {{ match($inventaire->statut) {
                                        'brouillon' => 'Brouillon',
                                        'valide'    => 'Validé',
                                        'annule'    => 'Annulé',
                                        default     => ucfirst($inventaire->statut)
                                    } }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-right">
                                <flux:badge color="zinc" size="sm">{{ $nbLignes }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-medium">
                                @if($nbLignes > 0)
                                    <span class="{{ $ecartValeur > 0 ? 'text-green-600' : ($ecartValeur < 0 ? 'text-red-600' : 'text-zinc-500') }}">
                                        {{ ($ecartValeur >= 0 ? '+' : '') }}{{ number_format($ecartValeur, 2, ',', ' ') }} €
                                    </span>
                                @else
                                    <span class="text-zinc-300">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="text-sm text-zinc-500">
                                {{ $inventaire->user?->name ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell class="text-right">
                                <div class="flex justify-end gap-2">
                                    @if($inventaire->statut === 'brouillon')
                                        <flux:button
                                            :href="route('stock.inventaires.form', $inventaire->id)"
                                            wire:navigate
                                            icon="pencil"
                                            size="sm"
                                            variant="ghost"
                                        >
                                            Éditer
                                        </flux:button>
                                    @else
                                        <flux:button
                                            :href="route('stock.inventaires.form', $inventaire->id)"
                                            wire:navigate
                                            icon="eye"
                                            size="sm"
                                            variant="ghost"
                                        >
                                            Voir
                                        </flux:button>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-12 text-center">
                                <div class="flex flex-col items-center gap-2 text-zinc-400">
                                    <flux:icon name="clipboard-document-list" class="size-10 opacity-30" />
                                    <div>Aucun inventaire trouvé.</div>
                                    @if(!$statut && !$depotId && !$search)
                                        <flux:button :href="route('stock.inventaires.create')" wire:navigate variant="primary" size="sm" icon="plus">
                                            Créer le premier inventaire
                                        </flux:button>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($inventaires->hasPages())
                <div class="border-t border-zinc-200 p-4 dark:border-zinc-700">
                    {{ $inventaires->links() }}
                </div>
            @endif
        </flux:card>

    </div>
</x-layouts::app>
