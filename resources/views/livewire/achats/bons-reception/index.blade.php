<?php

use App\Models\BonReception;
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
            'bons' => BonReception::with(['fournisseur', 'commandeFournisseur', 'depot'])
                ->when($this->search, fn ($q) => $q->where('numero', 'like', "%{$this->search}%")
                    ->orWhereHas('fournisseur', fn ($q) => $q->where('nom', 'like', "%{$this->search}%"))
                )
                ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
                ->latest('date_br')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Bons de réception">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Bons de réception</flux:heading>
            <flux:button icon="plus" :href="route('achats.bons-reception.create')" wire:navigate variant="primary">
                Nouveau BR
            </flux:button>
        </div>

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Numéro, fournisseur..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="statut" class="w-40">
                    <option value="">Tous</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="valide">Validé</option>
                    <option value="facture">Facturé</option>
                    <option value="annule">Annulé</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Numéro</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Fournisseur</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column>Commande</flux:table.column>
                    <flux:table.column class="text-right">Total TTC</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($bons as $br)
                        <flux:table.row>
                            <flux:table.cell>
                                <a href="{{ route('achats.bons-reception.form', $br->id) }}" wire:navigate class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $br->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $br->date_br->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell class="font-medium">{{ $br->fournisseur->nom }}</flux:table.cell>
                            <flux:table.cell class="text-zinc-500 text-sm">{{ $br->depot->nom }}</flux:table.cell>
                            <flux:table.cell class="font-mono text-xs text-zinc-400">{{ $br->commandeFournisseur?->numero ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="text-right font-mono font-semibold">
                                {{ number_format($br->total_ttc, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($br->statut) {
                                    'brouillon' => 'zinc',
                                    'valide'    => 'green',
                                    'facture'   => 'purple',
                                    'annule'    => 'red',
                                    default     => 'zinc'
                                }">{{ ucfirst($br->statut) }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:button size="sm" icon="pencil" :href="route('achats.bons-reception.form', $br->id)" wire:navigate variant="ghost" />
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-8 text-center text-zinc-400">Aucun bon de réception.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            @if($bons->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">{{ $bons->links() }}</div>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
