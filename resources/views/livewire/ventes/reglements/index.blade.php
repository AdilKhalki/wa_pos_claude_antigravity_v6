<?php

use App\Models\ReglementClient;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $modeReglement = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedModeReglement(): void { $this->resetPage(); }

    public function with(): array
    {
        return [
            'reglements' => ReglementClient::with(['client', 'modeReglement', 'user'])
                ->when($this->search, fn ($q) => $q->where(function ($q) {
                    $q->where('numero', 'like', "%{$this->search}%")
                      ->orWhereHas('client', fn ($q) => $q
                          ->where('nom', 'like', "%{$this->search}%")
                          ->orWhere('prenom', 'like', "%{$this->search}%")
                          ->orWhere('raison_sociale', 'like', "%{$this->search}%")
                      );
                }))
                ->when($this->modeReglement, fn ($q) => $q->whereHas('modeReglement', fn ($q) => $q->where('code', $this->modeReglement)))
                ->latest('date_reglement')
                ->paginate(20),
            'modesReglement' => \App\Models\ModeReglement::where('actif', true)->orderBy('nom')->get(),
        ];
    }
}; ?>

<x-layouts::app title="Règlements clients">
    <div class="space-y-4">

        <div class="flex items-center justify-between">
            <flux:heading size="xl">Règlements clients</flux:heading>
            <flux:button icon="plus" :href="route('ventes.reglements.create')" wire:navigate variant="primary">
                Nouveau règlement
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
                <flux:select wire:model.live="modeReglement" class="w-48">
                    <option value="">Tous les modes</option>
                    @foreach($modesReglement as $mode)
                        <option value="{{ $mode->code }}">{{ $mode->nom }}</option>
                    @endforeach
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
                    <flux:table.column class="text-right">Montant</flux:table.column>
                    <flux:table.column class="text-right">Affecté</flux:table.column>
                    <flux:table.column class="text-right">Disponible</flux:table.column>
                    <flux:table.column>Mode règlement</flux:table.column>
                    <flux:table.column>Référence</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($reglements as $reglement)
                        <flux:table.row>
                            <flux:table.cell>
                                <a href="{{ route('ventes.reglements.form', $reglement->id) }}" wire:navigate
                                   class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $reglement->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $reglement->date_reglement->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="font-medium">{{ $reglement->client->nom_complet }}</div>
                                <div class="text-xs text-zinc-400">{{ $reglement->client->code }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-semibold">
                                {{ number_format($reglement->montant, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell class="text-right">
                                @if((float) $reglement->montant_affecte > 0)
                                    <span class="text-green-600 font-medium">
                                        {{ number_format($reglement->montant_affecte, 2, ',', ' ') }} €
                                    </span>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="text-right">
                                @if((float) $reglement->montant_disponible > 0)
                                    <span class="font-medium text-orange-600">
                                        {{ number_format($reglement->montant_disponible, 2, ',', ' ') }} €
                                    </span>
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $reglement->modeReglement?->nom ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell class="font-mono text-sm text-zinc-500">
                                {{ $reglement->reference ?: '—' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:button size="sm" icon="eye"
                                    :href="route('ventes.reglements.form', $reglement->id)"
                                    wire:navigate variant="ghost" />
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="9" class="py-8 text-center text-zinc-400">
                                Aucun règlement trouvé.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($reglements->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $reglements->links() }}
                </div>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
