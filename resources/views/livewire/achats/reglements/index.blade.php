<?php

use App\Models\ReglementFournisseur;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void { $this->resetPage(); }

    public function with(): array
    {
        return [
            'reglements' => ReglementFournisseur::with(['fournisseur', 'modeReglement'])
                ->when($this->search, fn ($q) => $q->where('numero', 'like', "%{$this->search}%")
                    ->orWhereHas('fournisseur', fn ($q) => $q->where('nom', 'like', "%{$this->search}%"))
                )
                ->latest('date_reglement')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Règlements fournisseurs">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Règlements fournisseurs</flux:heading>
            <flux:button icon="plus" :href="route('achats.reglements.create')" wire:navigate variant="primary">
                Nouveau règlement
            </flux:button>
        </div>

        <flux:card class="p-4">
            <flux:input wire:model.live.debounce.300ms="search" placeholder="Numéro, fournisseur..." icon="magnifying-glass" class="w-64" />
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Numéro</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Fournisseur</flux:table.column>
                    <flux:table.column>Mode</flux:table.column>
                    <flux:table.column>Référence</flux:table.column>
                    <flux:table.column class="text-right">Montant</flux:table.column>
                    <flux:table.column class="text-right">Affecté</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($reglements as $r)
                        <flux:table.row>
                            <flux:table.cell>
                                <a href="{{ route('achats.reglements.form', $r->id) }}" wire:navigate class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $r->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $r->date_reglement->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell class="font-medium">{{ $r->fournisseur->nom }}</flux:table.cell>
                            <flux:table.cell class="text-zinc-500 text-sm">{{ $r->modeReglement?->nom ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="font-mono text-xs text-zinc-400">{{ $r->reference ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="text-right font-mono font-semibold">{{ number_format($r->montant, 2, ',', ' ') }} €</flux:table.cell>
                            <flux:table.cell class="text-right font-mono text-zinc-500">{{ number_format($r->montant_affecte, 2, ',', ' ') }} €</flux:table.cell>
                            <flux:table.cell>
                                <flux:button size="sm" icon="eye" :href="route('achats.reglements.form', $r->id)" wire:navigate variant="ghost" />
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-8 text-center text-zinc-400">Aucun règlement.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            @if($reglements->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">{{ $reglements->links() }}</div>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
